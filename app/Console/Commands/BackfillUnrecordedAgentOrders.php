<?php

namespace App\Console\Commands;

use App\Models\Agent;
use App\Models\ProcessHistory;
use App\Models\WalletPayment;
use App\Services\AgentReferralCommissionService;
use App\Support\ProcessTypeRecords;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Records agent orders whose payment succeeded but whose payment callback failed before
 * saving the order (the old users foreign key on process_histories / wallet_payments). For each
 * such order item it creates what the callback would have created:
 *   - the process_histories row (status 0, Pending), so the order shows in the admin order queue
 *   - the agent's 7% self-rebate wallet credit
 *   - the referral commission for the agent who referred them (if any, at the referrer's current rate)
 * and marks the service record paid. No emails are sent.
 *
 * Dry run by default. Verify the payments in the gateway's dashboard (Paystack; Seerbit for
 * payments before the switch), then run with --apply,
 * ideally limited with --order to the orders you checked.
 */
class BackfillUnrecordedAgentOrders extends Command
{
    protected $signature = 'agents:backfill-unrecorded-orders
                            {--order=* : Only these order numbers (repeatable)}
                            {--apply : Write the records (otherwise only report what would be done)}';

    protected $description = 'Record paid agent orders whose payment callback failed to save them';

    /** Same rate the agent payment uses for the self-rebate. */
    private const SELF_REBATE_RATE = \App\Services\Payments\OrderFulfilment::AGENT_SELF_REBATE_RATE;

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $rows = $this->findUnrecorded($this->option('order'));

        if ($rows->isEmpty()) {
            $this->info('No unrecorded paid agent orders found.');
            return self::SUCCESS;
        }

        // Without a successful payment record we cannot be sure the money arrived.
        [$ready, $review] = $rows->partition(fn ($r) => $r->payment_id !== null);

        if ($review->isNotEmpty()) {
            $this->warn('Skipped: marked paid but no successful payment on record. Check these by hand:');
            $this->table(['Order', 'Agent', 'Process ID', 'Product', 'Item total'], $review->map(fn ($r) => [
                $r->order_number, "{$r->agent_id} {$r->agent_name}", $r->process_id, $r->product_name, number_format($r->total, 2),
            ]));
        }

        if ($ready->isEmpty()) {
            $this->info('Nothing to record.');
            return self::SUCCESS;
        }

        $this->line($apply ? 'Recording:' : 'Would record (dry run, nothing is written):');
        $this->table(
            ['Order', 'Agent', 'Process ID', 'Product', 'Item total', 'Gateway / ref', 'Paid at'],
            $ready->map(fn ($r) => [
                $r->order_number, "{$r->agent_id} {$r->agent_name}", $r->process_id, $r->product_name,
                number_format($r->total, 2), trim(($r->gateway ?? '') . ' ' . $r->payment_reference), $r->paid_at,
            ])
        );

        if (!$apply) {
            $this->line('Verify these payments with the gateway, then re-run with --apply (and --order=... to limit it).');
            return self::SUCCESS;
        }

        $commissionService = new AgentReferralCommissionService();
        $done = 0;
        foreach ($ready as $row) {
            $result = DB::transaction(fn () => $this->record($row, $commissionService));
            $this->line("  {$row->order_number} / {$row->process_id}: {$result}");
            if (str_starts_with($result, 'recorded')) {
                $done++;
            }
        }

        $this->info("Done: {$done} order item(s) recorded.");
        return self::SUCCESS;
    }

    /** Paid agent order items with no process history; one row per process ID. */
    private function findUnrecorded(array $orderNumbers): Collection
    {
        $rows = DB::table('orders as o')
            ->leftJoin('agents as a', 'a.id', '=', 'o.user_id')
            ->leftJoin('payment_models as p', function ($join) {
                $join->on('p.orderNo', '=', 'o.order_number')->where('p.status', 'Successful');
            })
            ->where('o.userType', 'agent')
            ->where('o.status', 'paid')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('process_histories as h')
                    ->whereColumn('h.process_id', 'o.process_id')
                    ->where('h.userType', 'agent');
            })
            ->when($orderNumbers, fn ($q) => $q->whereIn('o.order_number', $orderNumbers))
            ->orderBy('o.created_at')
            ->get([
                'o.id as order_id', 'o.order_number', 'o.user_id as agent_id', 'o.user_email', 'o.owner_id',
                'o.process_id', 'o.product_name', 'o.total', 'o.created_at as ordered_at',
                'a.fullname as agent_name', 'a.email as agent_email',
                'p.id as payment_id', 'p.paymentReference as payment_reference', 'p.gateway', 'p.updated_at as paid_at',
                'p.location', 'p.lagos_address', 'p.address', 'p.delivery_option', 'p.scan_email',
            ]);

        // A vehicle can sit in more than one order (e.g. a retried checkout). Keep one row per
        // process ID, preferring the one with a successful payment.
        return $rows->sortBy(fn ($r) => $r->payment_id === null ? 1 : 0)
            ->unique('process_id')
            ->sortBy('ordered_at')
            ->values();
    }

    private function record(object $row, AgentReferralCommissionService $commissionService): string
    {
        // Re-check inside the transaction so a second run never duplicates anything.
        $exists = ProcessHistory::where('process_id', $row->process_id)->where('userType', 'agent')->lockForUpdate()->exists();
        if ($exists) {
            return 'skipped, already recorded';
        }

        $agent = Agent::find($row->agent_id);
        if (!$agent) {
            return 'skipped, agent no longer exists';
        }

        $model = ProcessTypeRecords::findByProcessId($row->process_id);
        $email = $row->agent_email ?: $row->user_email;
        $when = $row->paid_at ?: $row->ordered_at;

        // Same fields the agent payment writes (App\Services\Payments\OrderFulfilment).
        $history = new ProcessHistory([
            'user_id' => $agent->id,
            'owner_id' => $model->owner_id ?? $row->owner_id,
            'userType' => 'agent',
            'user_email' => $email,
            'process_number' => $row->order_number,
            'process_id' => $row->process_id,
            'process_type' => $model->process_type ?? $row->product_name,
            'process_DLR_lengthofyears' => $model->lengthofyears ?? null,
            'process_NDL_lengthofyear' => $model->lengthofyear ?? null,
            'process_CO_vc' => $model->vehicle_category ?? null,
            'process_CO_vl' => $model->vehiclelicenseexpiry_date ?? null,
            'process_VR_name' => $model?->categoryInfo?->name ?? null,
            'process_VR_vehicleregistrationType' => $model?->vehicleregistrationType?->name ?? null,
            'process_VR_numberplate' => $model->numberplate ?? null,
            'process_VR_preferrednumber' => $model->preferrednumber ?? null,
            'process_VPR_vehicleType' => $model->category ?? null,
            'process_VPR_vehicleLicense' => $model->vehicleLicense ?? null,
            'process_VPR_roadWorthiness' => $model->roadWorthiness ?? null,
            'process_VPR_thirdPartyInsurance' => $model->thirdPartyInsurance ?? null,
            'process_VPR_vehicleInspectionPickanddrop' => $model->vehicleInspectionPickanddrop ?? null,
            'process_VPR_hackneyPermit' => $model->hackneyPermit ?? null,
            'process_DPN_processtype' => $model->process_type ?? null,
            'process_DPN_fullname' => $model->fullname ?? null,
            'totalamount' => $row->total,
            'location' => $row->location,
            'lagos_address' => $row->lagos_address,
            'address' => $row->address,
            'delivery_option' => $row->delivery_option,
            'scan_email' => $row->scan_email,
            'status' => 0,
        ]);
        // Date it when it was paid, so it sits in the right place in the order queue.
        $history->created_at = $when;
        $history->updated_at = now();
        $history->save();

        ProcessTypeRecords::markPaid($row->process_id);

        $notes = [];

        $hasRebate = WalletPayment::where('user_id', $agent->id)->where('process_id', $row->process_id)
            ->where('type', 'self_rebate')->exists();
        if (!$hasRebate) {
            $rebate = new WalletPayment([
                'user_id' => $agent->id,
                'user_email' => $email,
                'userType' => 'agent',
                'amount' => $row->total * self::SELF_REBATE_RATE,
                'process_id' => $row->process_id,
                'process_number' => $row->order_number,
                'process_type' => $model->process_type ?? $row->product_name,
            ]);
            $rebate->created_at = $when;
            $rebate->save();
            $notes[] = 'rebate ' . number_format($rebate->amount, 2);
        }

        $hasCommission = WalletPayment::where('type', 'referral_commission')->where('process_id', $row->process_id)->exists();
        if (!$hasCommission) {
            $commission = $commissionService->creditForOrderItem(
                $agent, (float) $row->total, $row->process_id, $row->order_number, $model->process_type ?? $row->product_name
            );
            if ($commission) {
                $notes[] = "referral commission " . number_format($commission->amount, 2) . " to agent {$commission->user_id}";
            }
        }

        return 'recorded' . ($notes ? ' (' . implode(', ', $notes) . ')' : '');
    }
}
