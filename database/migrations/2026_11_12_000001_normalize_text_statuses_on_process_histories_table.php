<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Order Management used to save statuses as words ("processing", ...)
    // instead of the 0-4 numbers the rest of the app uses; such orders showed
    // as "Unknown" and dropped out of the status filters. Map them back.
    private const MAP = [
        'pending' => '0',
        'submitted' => '0',
        'agent_assigned' => '1',
        'processing' => '1',
        'ready' => '2',
        'delivered' => '4',
    ];

    public function up()
    {
        if (!Schema::hasTable('process_histories')) {
            return;
        }

        foreach (self::MAP as $word => $number) {
            DB::table('process_histories')->where('status', $word)->update(['status' => $number]);
        }
    }

    public function down()
    {
        // The original words can't be told apart once mapped; nothing to undo.
    }
};
