<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer wallet credit spent on orders. A payment records how much credit it uses and any part
 * that was no longer in the wallet when it was confirmed. Each debit is its own (negative) wallets
 * row tied to its payment; the unique key means a payment can never be debited twice.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('payment_models', function (Blueprint $table) {
            $table->decimal('wallet_amount', 12, 2)->default(0)->after('amount');
            $table->decimal('wallet_shortfall', 12, 2)->default(0)->after('wallet_amount');
        });

        Schema::table('wallets', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_id')->nullable()->after('amount');
            $table->string('order_number', 50)->nullable()->after('payment_id');
            $table->unique('payment_id', 'wallets_payment_id_unique');
        });
    }

    public function down()
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropUnique('wallets_payment_id_unique');
            $table->dropColumn(['payment_id', 'order_number']);
        });

        Schema::table('payment_models', function (Blueprint $table) {
            $table->dropColumn(['wallet_amount', 'wallet_shortfall']);
        });
    }
};
