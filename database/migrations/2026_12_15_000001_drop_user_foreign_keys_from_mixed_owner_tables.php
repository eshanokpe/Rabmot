<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * In these tables user_id holds a customer id (users) OR an agent/admin id, depending on the
 * row's userType. Their foreign keys to users made agent rows fail to save whenever the agent's
 * id had no matching customer (paid agent orders, wallet credits, withdrawal requests, vehicle
 * registrations), and cascaded deletes of an unrelated customer onto agent rows.
 * Drop the constraints; the indexes on user_id stay for lookups.
 */
return new class extends Migration
{
    private const TABLES = ['process_histories', 'wallet_payments', 'wallets', 'add_vehicle_registrations'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if ($this->foreignKeyExists($table)) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropForeign("{$table}_user_id_foreign");
                });
            }
        }
    }

    public function down(): void
    {
        // Only possible while every user_id matches a users row; agent rows usually won't.
        foreach (self::TABLES as $table) {
            if (! $this->foreignKeyExists($table)) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->foreign('user_id', "{$table}_user_id_foreign")->references('id')->on('users')->onDelete('cascade');
                });
            }
        }
    }

    private function foreignKeyExists(string $table): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', "{$table}_user_id_foreign")
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }
};
