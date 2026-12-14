<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * payment_status on the service tables was saved as a mix of 'pending',
 * 'unpaid', '0', '0.00' and 'paid', and the payment callbacks mostly never set
 * it to 'paid'. This makes every value either 'paid' or 'pending', marks a
 * request paid when there's proof of payment (a successful gateway payment,
 * a process history or a paid order), and turns driver_license_renewals'
 * decimal column into text so it can hold 'paid'.
 */
return new class extends Migration
{
    private const TABLES = [
        'vehicle_paper_renewals',
        'vehicle_registrations',
        'change_of_ownerships',
        'new_driver_licenses',
        'driver_license_renewals',
        'dealer_plate_numbers',
    ];

    public function up(): void
    {
        DB::statement("ALTER TABLE `driver_license_renewals` MODIFY `payment_status` VARCHAR(30) NULL DEFAULT 'pending'");
        foreach (['vehicle_registrations', 'change_of_ownerships', 'dealer_plate_numbers'] as $table) {
            DB::statement("ALTER TABLE `{$table}` ALTER `payment_status` SET DEFAULT 'pending'");
        }

        $paymentsTable = (new \App\Models\PaymentModel)->getTable();
        $paidIds = DB::table($paymentsTable)->where('status', 'Successful')->whereNotNull('process_id')->pluck('process_id')
            ->merge(DB::table('process_histories')->whereNotNull('process_id')->pluck('process_id'))
            ->merge(DB::table('orders')->where('status', 'paid')->whereNotNull('process_id')->pluck('process_id'))
            ->filter()->unique()->values();

        foreach (self::TABLES as $table) {
            DB::table($table)
                ->where(fn ($q) => $q->whereNull('payment_status')->orWhereRaw('LOWER(payment_status) <> ?', ['paid']))
                ->update(['payment_status' => 'pending']);
            DB::table($table)->where('payment_status', 'paid')->update(['payment_status' => 'paid']); // normalise case

            foreach ($paidIds->chunk(500) as $chunk) {
                DB::table($table)->whereIn('process_id', $chunk->all())->update(['payment_status' => 'paid']);
            }
        }

        // Orders that were paid through the gateway or have entered processing.
        $paidOrderNumbers = DB::table($paymentsTable)->where('status', 'Successful')->whereNotNull('orderNo')->pluck('orderNo')->unique();
        foreach ($paidOrderNumbers->chunk(500) as $chunk) {
            DB::table('orders')->whereIn('order_number', $chunk->all())->update(['status' => 'paid']);
        }
        foreach ($paidIds->chunk(500) as $chunk) {
            DB::table('orders')->whereIn('process_id', $chunk->all())->update(['status' => 'paid']);
        }
    }

    public function down(): void
    {
        // Data clean-up only; the old mixed values can't be restored. The
        // driver_license_renewals column stays text because it now holds 'paid'.
    }
};
