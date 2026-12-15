<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agent set/reset-password links now expire, work once, and are stored hashed
 * (see AgentPasswordModel::issue / findValid). Existing links never expired and
 * were stored in plain text, so they are removed; agents can request a new one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_password_models', function (Blueprint $table) {
            if (! Schema::hasColumn('agent_password_models', 'purpose')) {
                $table->string('purpose', 20)->default('reset')->after('token'); // welcome | reset
            }
            if (! Schema::hasColumn('agent_password_models', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('purpose');
            }
        });

        DB::table('agent_password_models')->whereNull('expires_at')->delete();
    }

    public function down(): void
    {
        Schema::table('agent_password_models', function (Blueprint $table) {
            $table->dropColumn(['purpose', 'expires_at']);
        });
    }
};
