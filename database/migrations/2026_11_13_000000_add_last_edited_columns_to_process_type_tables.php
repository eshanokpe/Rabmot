<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tables behind the admin Process Type pages, which super admins can now edit
    private const TABLES = [
        'vehicle_paper_renewals',
        'vehicle_registrations',
        'change_of_ownerships',
        'new_driver_licenses',
        'driver_license_renewals',
        'international_driver_licenses',
        'dealer_plate_numbers',
        'other_permits',
    ];

    public function up()
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table) || Schema::hasColumn($table, 'last_edited_by')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('last_edited_by')->nullable();
                $t->timestamp('last_edited_at')->nullable();
            });
        }
    }

    public function down()
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'last_edited_by')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn(['last_edited_by', 'last_edited_at']);
                });
            }
        }
    }
};
