<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payments move from Seerbit to Paystack. Records which gateway took each payment, who paid
 * (customer, guest or agent, so a webhook can complete the order without the browser session),
 * and what Paystack reported. Existing rows are marked as Seerbit payments.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('payment_models', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_models', 'gateway')) {
                $table->string('gateway', 20)->nullable()->after('paymentReference');
            }
            if (! Schema::hasColumn('payment_models', 'payer_type')) {
                $table->string('payer_type', 20)->nullable()->after('gateway');
            }
            if (! Schema::hasColumn('payment_models', 'payer_id')) {
                $table->unsignedBigInteger('payer_id')->nullable()->after('payer_type');
            }
            if (! Schema::hasColumn('payment_models', 'currency')) {
                $table->string('currency', 3)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('payment_models', 'channel')) {
                $table->string('channel', 30)->nullable()->after('trans_id');
            }
            if (! Schema::hasColumn('payment_models', 'gateway_response')) {
                $table->string('gateway_response')->nullable()->after('channel');
            }
            if (! Schema::hasColumn('payment_models', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('status');
            }
        });

        DB::table('payment_models')->whereNull('gateway')->update(['gateway' => 'seerbit']);

        // Look-ups by reference happen on every callback and webhook. Unique where the data allows it.
        $hasDuplicates = DB::table('payment_models')
            ->whereNotNull('paymentReference')
            ->select('paymentReference')
            ->groupBy('paymentReference')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        Schema::table('payment_models', function (Blueprint $table) use ($hasDuplicates) {
            if ($hasDuplicates) {
                $table->index('paymentReference', 'payment_models_reference_index');
            } else {
                $table->unique('paymentReference', 'payment_models_reference_unique');
            }
        });
    }

    public function down()
    {
        Schema::table('payment_models', function (Blueprint $table) {
            $indexes = collect(DB::select('SHOW INDEX FROM payment_models'))->pluck('Key_name')->unique();
            foreach (['payment_models_reference_unique', 'payment_models_reference_index'] as $index) {
                if ($indexes->contains($index)) {
                    $table->dropIndex($index);
                }
            }
            $table->dropColumn(['gateway', 'payer_type', 'payer_id', 'currency', 'channel', 'gateway_response', 'paid_at']);
        });
    }
};
