<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Flags accounts that Rabmot created on the customer's behalf (guest checkout),
 * so they can log in with the emailed temporary password before verifying.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('users', 'created_by_system')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('created_by_system')->default(false)->after('verified');
            });
        }

        // Backfill: unverified accounts that never got a 6-digit sign-up code and whose
        // email has a successful payment recorded within 30 minutes of the account being
        // created were made by guest checkout.
        DB::statement("
            UPDATE users u
            SET u.created_by_system = 1
            WHERE u.verified = 0
              AND u.email_verification_code IS NULL
              AND EXISTS (
                  SELECT 1 FROM payment_models p
                  WHERE p.email = u.email
                    AND p.status = 'Successful'
                    AND ABS(TIMESTAMPDIFF(MINUTE, p.created_at, u.created_at)) <= 30
              )
        ");
    }

    public function down()
    {
        if (Schema::hasColumn('users', 'created_by_system')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('created_by_system');
            });
        }
    }
};
