<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Agents who registered before this change were saved as status 'active' even though
 * their application was still awaiting approval. Widen the status enum and bring status in line with approval_status.
 */
return new class extends Migration
{
    public function up(): void
    {
        // status was enum('active','disable','delete'): allow the two new states.
        DB::statement("ALTER TABLE agents MODIFY status ENUM('active','disable','delete','pending','rejected') NOT NULL DEFAULT 'pending'");

        DB::table('agents')->where('approval_status', 'pending')->where('status', 'active')->update(['status' => 'pending']);
        DB::table('agents')->where('approval_status', 'rejected')->where('status', 'active')->update(['status' => 'rejected']);
    }

    public function down(): void
    {
        DB::table('agents')->whereIn('status', ['pending', 'rejected'])->update(['status' => 'active']);
        DB::statement("ALTER TABLE agents MODIFY status ENUM('active','disable','delete') NOT NULL DEFAULT 'active'");
    }
};
