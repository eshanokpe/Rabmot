<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Optional uploads on the customer Add Vehicle Renewal form.
    public function up()
    {
        if (!Schema::hasTable('addvehiclerenewals')) {
            return;
        }

        Schema::table('addvehiclerenewals', function (Blueprint $table) {
            if (!Schema::hasColumn('addvehiclerenewals', 'proofofownership')) {
                $table->string('proofofownership')->nullable()->after('localgovernmentpermit');
            }
            if (!Schema::hasColumn('addvehiclerenewals', 'policecrm')) {
                $table->string('policecrm')->nullable()->after('proofofownership');
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('addvehiclerenewals')) {
            return;
        }

        Schema::table('addvehiclerenewals', function (Blueprint $table) {
            foreach (['policecrm', 'proofofownership'] as $column) {
                if (Schema::hasColumn('addvehiclerenewals', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
