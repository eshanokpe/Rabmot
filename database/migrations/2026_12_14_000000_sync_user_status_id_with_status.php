<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The admin user page used to set users.status = 'disable' without touching
 * users.status_id, which is what login actually checks, so "disabled" users
 * could still log in. Bring status_id in line with status.
 */
return new class extends Migration
{
    public function up()
    {
        DB::table('users')->where('status', 'disable')->update(['status_id' => 0]);
    }

    public function down()
    {
        // Not reversible: the previous status_id values were simply out of sync.
    }
};
