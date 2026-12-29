<?php

namespace App\Services\Payments;

use App\Mail\PendingMode;
use App\Mail\ReferralCommissionEarnedMessage;
use App\Mail\WelcomeWithCredentialsMail;
use App\Models\Agent;
use App\Models\ChangeOfOwnership;
use App\Models\DealerPlateNumber;
use App\Models\InternationalDriverLicense;
use App\Models\NewDriverLicense;
use App\Models\Notifications;
use App\Models\Order;
use App\Models\PaymentModel;
use App\Models\ProcessHistory;
use App\Models\User;
use App\Models\VehiclePaperRenewal;
use App\Models\VehicleRegistration;
use App\Models\WalletPayment;
use App\Notifications\WalletCreditNotification;
use App\Services\AgentReferralCommissionService;
use App\Support\ApplicantProfile;
use App\Support\ProcessTypeRecords;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Records a payment the gateway has confirmed: marks the order and its applications paid, adds
 * them to the admin order queue (process history), takes any wallet credit the customer used, and
 * for agents credits the self-rebate and the referrer's commission. Runs once per payment, however many times it is called (row lock).
 * Everything comes from the database, not the browser session, so the webhook can run it too.
 * Emails and bell notifications go out after the records are saved; if one fails, the payment stands.
 */
class OrderFulfilment
{
    /** The agent's own rebate on each paid order item. */
    public const AGENT_SELF_REBATE_RATE = 0.07;

    /** @var array<int, callable> sent after the transaction commits */
    private array $mail = [];

    public function __construct(
        private AgentReferralCommissionService $commissions,
        private CustomerWallet $wallet,
    ) {}

    /**
     * True if this call recorded the payment, false if it had already been recorded (or, for an
     * order paid entirely from the wallet, if the credit is gone or the order is already paid).
     */
    public function fulfil(PaymentModel $payment, array $transaction): bool
    {
        $this->mail = [];

        $recorded = DB::transaction(function () use ($payment, $transaction) {
            $locked = PaymentModel::whereKey($payment->getKey())->lockForUpdate()->first();
            if (! $locked || $locked->isSuccessful()) {
                return false;
            }
            if ($locked->gateway === PaymentModel::GATEWAY_WALLET && ! $this->wallet->canPayInFull($locked)) {
                return false;
            }

            $locked->forceFill([
                'status' => PaymentModel::STATUS_SUCCESSFUL,
                'trans_id' => isset($transaction['id']) ? (string) $transaction['id'] : $locked->trans_id,
                'channel' => $transaction['channel'] ?? null,
                'currency' => strtoupper((string) ($transaction['currency'] ?? config('paystack.currency', 'NGN'))),
                'gateway_response' => isset($transaction['gateway_response']) ? mb_substr($transaction['gateway_response'], 0, 255) : null,
                'paid_at' => isset($transaction['paid_at']) ? Carbon::parse($transaction['paid_at']) : now(),
            ])->save();

            if ($locked->payer_type === PaymentModel::PAYER_AGENT) {
                $this->fulfilAgentOrder($locked);
            } else {
                $this->wallet->debit($locked);
                $this->fulfilCustomerOrder($locked);
            }

            // First in line, so slow email never delays the notice on the site.
            array_unshift($this->mail, fn () => $this->notifyInApp($locked));

            return true;
        });

        if ($recorded) {
            $this->sendMail();
        }

        return $recorded;
    }

    /** Customer and guest payments (dashboard cart or homepage application). */
    private function fulfilCustomerOrder(PaymentModel $payment): void
    {
        Order::where('order_number', $payment->orderNo)->update(['status' => 'paid']);
        $this->markServiceRecordPaid($payment);

        $owner = User::where('email', $payment->email)->first();

        $history = ProcessHistory::create([
            'user_id' => $owner?->id,
            'owner_id' => null,
            'userType' => $owner ? 'user' : 'guest',
            'user_email' => $payment->email,
            'process_number' => $payment->orderNo,
            'process_id' => $payment->process_id,
            'process_type' => $payment->process_type,
            // The order's full value, including any part paid with wallet credit.
            'totalamount' => round((float) $payment->amount + (float) $payment->wallet_amount, 2),
            'location' => $payment->location,
            'lagos_address' => $payment->lagos_address,
            'address' => $payment->address,
            'delivery_option' => $payment->delivery_option,
            'scan_email' => $payment->scan_email,
            // 0 = Pending: a new paid order waits in the admin Order Queue until staff start it.
            'status' => 0,
        ]);

        // First-time payers without an account get one, and an email with their sign-in details.
        if (! $owner) {
            $password = Str::random(10);
            $owner = User::create([
                'fullname' => $payment->full_name,
                'email' => $payment->email,
                'phone' => $this->applicantPhone($payment),
                'password' => bcrypt($password),
                'email_token' => Str::random(60),
                'created_by_system' => true,
            ]);
            $token = $owner->email_token;
            $this->mail[] = fn () => Mail::to($payment->email)->send(new WelcomeWithCredentialsMail(
                $payment->full_name, $payment->email, $password, $payment->process_type,
                $payment->process_id, $payment->amount, $token
            ));
        }

        // Copy phone/address/gender from the application into the profile where it's still blank.
        try {
            ApplicantProfile::fillBlanks($owner);
        } catch (\Throwable $e) {
            Log::warning('Applicant profile fill failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
        }

        $mailUser = (object) ['fullname' => $payment->full_name, 'email' => $payment->email];
        $this->mail[] = fn () => Mail::to($payment->email)->send(new PendingMode($mailUser, [$history]));
    }

    /** Agent cart payments: one queue entry, rebate and referral commission per order item. */
    private function fulfilAgentOrder(PaymentModel $payment): void
    {
        $agent = Agent::find($payment->payer_id);
        $items = Order::where('order_number', $payment->orderNo)
            ->where('userType', 'agent')
            ->where('user_id', $payment->payer_id)
            ->get();

        if (! $agent || $items->isEmpty()) {
            Log::critical('Paid agent order could not be recorded: agent or order items missing', [
                'payment_id' => $payment->id, 'order' => $payment->orderNo, 'agent_id' => $payment->payer_id,
            ]);

            return;
        }

        Order::whereKey($items->modelKeys())->update(['status' => 'paid']);

        $referrer = $agent->referred_by ? Agent::find($agent->referred_by) : null;
        $commissionRate = $referrer ? $this->commissions->resolveRateValueForAgent($referrer) : null;
        $commissionTotal = 0;
        $placed = collect();

        foreach ($items as $item) {
            $model = ProcessTypeRecords::findByProcessId($item->process_id);
            $processType = $model->process_type ?? $item->product_name;
            $itemTotal = (float) $item->total;

            ProcessTypeRecords::markPaid($item->process_id);

            $placed->push(ProcessHistory::create([
                'user_id' => $agent->id,
                'owner_id' => $item->owner_id ?? $model->owner_id ?? null,
                'userType' => 'agent',
                'user_email' => $agent->email,
                'process_number' => $payment->orderNo,
                'process_id' => $item->process_id,
                'process_type' => $processType,
                'process_DLR_lengthofyears' => $model->lengthofyears ?? null,
                'process_NDL_lengthofyear' => $model->lengthofyear ?? null,
                'process_CO_vc' => $model->vehicle_category ?? null,
                'process_CO_vl' => $model->vehiclelicenseexpiry_date ?? null,
                'process_VR_name' => $model?->categoryInfo?->name,
                'process_VR_vehicleregistrationType' => $model?->vehicleregistrationType?->name,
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
                'totalamount' => $itemTotal,
                'location' => $payment->location,
                'lagos_address' => $payment->lagos_address,
                'address' => $payment->address,
                'delivery_option' => $payment->delivery_option,
                'scan_email' => $payment->scan_email,
                'status' => 0,
            ]));

            $rebate = WalletPayment::create([
                'user_id' => $agent->id,
                'user_email' => $agent->email,
                'userType' => 'agent',
                'amount' => round($itemTotal * self::AGENT_SELF_REBATE_RATE, 2),
                'process_id' => $item->process_id,
                'process_number' => $payment->orderNo,
                'process_type' => $processType,
            ]);
            $this->mail[] = fn () => Notification::route('mail', $agent->email)->notify(new WalletCreditNotification($rebate));

            $commission = $this->commissions->creditForOrderItem(
                $agent, $itemTotal, $item->process_id, $payment->orderNo, $processType, $commissionRate
            );
            if ($commission) {
                $commissionTotal += $commission->amount;
            }
        }

        // One email per order to the agent who referred this one, with the total commission earned.
        if ($referrer && $commissionTotal > 0) {
            $this->mail[] = fn () => Mail::to($referrer->email)->send(new ReferralCommissionEarnedMessage(
                $referrer->fullname, $agent->fullname, $payment->orderNo, $commissionTotal, $commissionRate
            ));
        }

        $this->mail[] = fn () => Mail::to($agent->email)->send(new PendingMode($agent, $placed));
    }

    /** Bell notifications: one for the payer and one for the admin team. */
    private function notifyInApp(PaymentModel $payment): void
    {
        $naira = fn ($amount) => '₦'.number_format((float) $amount, 2);
        $isAgent = $payment->payer_type === PaymentModel::PAYER_AGENT;
        $payer = match ($payment->payer_type) {
            PaymentModel::PAYER_AGENT => Agent::find($payment->payer_id),
            PaymentModel::PAYER_USER => User::find($payment->payer_id),
            default => User::where('email', $payment->email)->first(),
        };

        $credit = (float) $payment->wallet_amount - (float) $payment->wallet_shortfall;
        $paid = collect([
            $payment->amount > 0 ? $naira($payment->amount) : null,
            $credit > 0 ? $naira($credit).' wallet credit' : null,
        ])->filter()->implode(' and ');

        Notifications::create([
            'userType' => 'admin',
            'user_email' => $payment->email,
            'fullname' => $payment->full_name,
            'type' => Notifications::TYPE_PAYMENT_RECEIVED,
            'title' => 'Payment received',
            'message' => ($isAgent ? 'Agent ' : '').($payment->full_name ?: $payment->email)." paid {$paid} for order {$payment->orderNo}. It is waiting in the Order Queue."
                .($payment->wallet_shortfall > 0 ? ' Wallet credit was '.$naira($payment->wallet_shortfall).' short; please review.' : ''),
        ]);

        if ($payer) {
            Notifications::create([
                'user_id' => $payer->id,
                'user_email' => $payer->email,
                'fullname' => $payer->fullname,
                'userType' => $isAgent ? 'agent' : 'user',
                'type' => Notifications::TYPE_PAYMENT,
                'title' => 'Payment received',
                'message' => "We received your payment of {$paid} for order {$payment->orderNo}. Your application is now being processed.",
            ]);
        }
    }

    /** Homepage applications name their service; dashboard carts use other names, so also mark by process ID. */
    private function markServiceRecordPaid(PaymentModel $payment): void
    {
        $paidAndProcessing = ['payment_status' => 'paid', 'status' => 'processing'];
        match ($payment->process_type) {
            'New Driver License' => NewDriverLicense::where('process_id', $payment->process_id)->update($paidAndProcessing),
            'New Vehicle Registration (Lagos)' => VehicleRegistration::where('process_id', $payment->process_id)->update($paidAndProcessing),
            'Change of Ownership & Re-Registration' => ChangeOfOwnership::where('process_id', $payment->process_id)->update($paidAndProcessing),
            "Dealer's Plate Number" => DealerPlateNumber::where('process_id', $payment->process_id)->update(['payment_status' => 'paid']),
            'Vehicle Papers Renewal' => VehiclePaperRenewal::where('process_id', $payment->process_id)->update(['payment_status' => 'paid']),
            // International Driver's Licence has no payment columns; tracked through Order and ProcessHistory.
            default => null,
        };

        ProcessTypeRecords::markPaid($payment->process_id);
    }

    /** International Driver's Licence and Dealer's Plate Number applications carry a phone number. */
    private function applicantPhone(PaymentModel $payment): ?string
    {
        return match ($payment->process_type) {
            "International Driver's License" => InternationalDriverLicense::where('process_id', $payment->process_id)->value('phonenumber'),
            "Dealer's Plate Number" => DealerPlateNumber::where('process_id', $payment->process_id)->value('phonenumber'),
            default => null,
        };
    }

    private function sendMail(): void
    {
        foreach ($this->mail as $send) {
            try {
                $send();
            } catch (\Throwable $e) {
                Log::error('Payment email or notification failed', ['error' => $e->getMessage()]);
            }
        }
        $this->mail = [];
    }
}
