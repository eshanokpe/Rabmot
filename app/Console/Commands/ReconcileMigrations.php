<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Repairs a `migrations` table that has lost track of migrations whose changes
 * are already in the database (e.g. after the database was imported from a dump).
 *
 * For every pending migration it checks whether that migration's change is
 * already present and reports one of:
 *   APPLIED  the change is in the database: --mark records it as run (it is NOT run)
 *   RUN      the change is missing and the migration is safe to run
 *   REVIEW   can't be decided automatically, or running it would be harmful
 *
 * Without --mark it only reports and changes nothing.
 */
class ReconcileMigrations extends Command
{
    protected $signature = 'migrations:reconcile
                            {--mark : Record the APPLIED migrations in the migrations table}
                            {--all : Also check migrations that are already recorded (for testing the checks)}';

    protected $description = 'Find pending migrations whose changes are already in the database, and optionally record them as run';

    public function handle()
    {
        $migrationsTable = config('database.migrations');
        $recorded = DB::table($migrationsTable)->pluck('migration')->all();
        // The app's own migrations plus those registered by packages (e.g. Sanctum).
        $paths = array_merge([database_path('migrations')], app('migrator')->paths());
        $files = collect($paths)
            ->flatMap(fn ($dir) => glob(rtrim($dir, '/') . '/*.php') ?: [])
            ->map(fn ($path) => basename($path, '.php'))
            ->unique()->sort()->values();

        $checks = $this->checks();
        $rows = [];
        $toMark = [];

        foreach ($files as $name) {
            if (in_array($name, $recorded, true) && !$this->option('all')) {
                continue;
            }

            if (!isset($checks[$name])) {
                $rows[] = [$name, 'REVIEW', 'No check defined for this migration'];
                continue;
            }

            try {
                [$state, $detail] = $checks[$name]();
            } catch (\Throwable $e) {
                $state = 'REVIEW';
                $detail = 'Check failed: ' . $e->getMessage();
            }

            $rows[] = [$name, $state, $detail];
            if ($state === 'APPLIED' && !in_array($name, $recorded, true)) {
                $toMark[] = $name;
            }
        }

        if (!$rows) {
            $this->info('No pending migrations.');
            return self::SUCCESS;
        }

        $this->table(['Migration', 'Result', 'Detail'], $rows);

        $counts = collect($rows)->countBy(fn ($r) => $r[1]);
        $this->line(sprintf(
            'APPLIED: %d   RUN: %d   REVIEW: %d',
            $counts['APPLIED'] ?? 0, $counts['RUN'] ?? 0, $counts['REVIEW'] ?? 0
        ));

        if (!$this->option('mark')) {
            $this->comment('Nothing was changed. Re-run with --mark to record the APPLIED migrations as run.');
            return self::SUCCESS;
        }

        if (!$toMark) {
            $this->info('Nothing to record.');
            return self::SUCCESS;
        }

        $batch = (int) DB::table($migrationsTable)->max('batch') + 1;
        foreach ($toMark as $name) {
            DB::table($migrationsTable)->insert(['migration' => $name, 'batch' => $batch]);
        }
        $this->info(count($toMark) . " migration(s) recorded as run in batch {$batch}. None of them were executed.");

        return self::SUCCESS;
    }

    /** Migration name => closure returning [state, detail]. */
    private function checks(): array
    {
        $applied = fn (string $detail) => ['APPLIED', $detail];
        $run = fn (string $detail) => ['RUN', $detail];
        $review = fn (string $detail) => ['REVIEW', $detail];

        // Present => APPLIED, missing => RUN.
        $table = fn (string $t) => fn () => Schema::hasTable($t)
            ? $applied("table {$t} exists") : $run("table {$t} missing");
        $column = fn (string $t, string $c) => fn () => Schema::hasColumn($t, $c)
            ? $applied("{$t}.{$c} exists") : $run("{$t}.{$c} missing");

        // A column-type change: APPLIED if the column already looks right, otherwise REVIEW.
        $columnIs = function (string $t, string $c, callable $ok, string $want) use ($applied, $review) {
            return function () use ($t, $c, $ok, $want, $applied, $review) {
                $info = $this->columnInfo($t, $c);
                if (!$info) {
                    return $review("{$t}.{$c} not found");
                }
                $desc = "{$t}.{$c} is {$info->COLUMN_TYPE}" . ($info->IS_NULLABLE === 'YES' ? ' NULL' : ' NOT NULL');
                return $ok($info) ? $applied($desc) : $review("{$desc}, expected {$want}");
            };
        };
        $isVarchar = fn ($i) => str_starts_with(strtolower($i->COLUMN_TYPE), 'varchar');
        $isNullable = fn ($i) => $i->IS_NULLABLE === 'YES';

        $reminders = fn () => Schema::hasTable('document_reminders') ? 'document_reminders'
            : (Schema::hasTable('whatsapp_reminders') ? 'whatsapp_reminders' : null);

        return [
            '2019_12_14_000001_create_personal_access_tokens_table' => $table('personal_access_tokens'),
            '2024_09_23_011737_create_wallet_payments_table' => $table('wallet_payments'),
            '2024_09_23_015258_create_process_histories_table' => $table('process_histories'),
            '2024_09_23_040922_create_payment_models_table' => $table('payment_models'),
            '2026_04_19_074855_add_vehicle_expiry_columns_to_notifications_table' => $column('notifications', 'vehicle_id'),
            '2026_06_28_194117_modify_user_id_in_orders_table' => $column('orders', 'status'),
            '2026_06_29_034545_add_status_to_orders_table' => $column('orders', 'status'),
            '2026_06_29_034732_add_status_to_orders_and_driver_licenses_tables' => fn () =>
                Schema::hasColumn('orders', 'status') && Schema::hasColumn('new_driver_licenses', 'status')
                    ? $applied('orders.status and new_driver_licenses.status exist')
                    : $run('orders.status or new_driver_licenses.status missing'),
            '2026_06_29_105628_add_form_fields_to_vehicle_registrations_table' => fn () =>
                !Schema::hasTable('vehicle_registrations') ? $run('table vehicle_registrations missing')
                    : (Schema::hasColumn('vehicle_registrations', 'doc_address_proof')
                        ? $applied('vehicle_registrations has the form fields')
                        : $review('vehicle_registrations exists but lacks the form fields')),
            // The payment_status defaults these set were later replaced by 2026_12_09_000000.
            '2026_06_29_110943_modify_payment_status_column_in_vehicle_registrations_table' =>
                $columnIs('vehicle_registrations', 'payment_status', $isVarchar, 'varchar'),
            '2026_06_29_111243_modify_orderno_column_in_payment_models_table' =>
                $columnIs('payment_models', 'orderNo', fn ($i) => strtolower($i->COLUMN_TYPE) === 'varchar(50)', 'varchar(50)'),
            '2026_06_29_113019_add_coo_flow_fields_to_change_of_ownerships_table' =>
                $columnIs('change_of_ownerships', 'totalamount', fn ($i) => strtolower($i->COLUMN_TYPE) === 'decimal(12,2)', 'decimal(12,2)'),
            '2026_06_30_153152_make_user_id_nullable_on_idl_and_vpr_tables' => fn () =>
                $isNullable($this->columnInfo('international_driver_licenses', 'user_id'))
                && $isNullable($this->columnInfo('vehicle_paper_renewals', 'user_id'))
                    ? $applied('user_id already nullable on both tables')
                    : $run('user_id not nullable yet'),
            '2026_07_04_000000_make_user_id_nullable_on_orders_table' => fn () =>
                $isNullable($this->columnInfo('orders', 'user_id'))
                    ? $applied('orders.user_id already nullable') : $run('orders.user_id not nullable yet'),
            '2026_07_04_010000_fix_payment_status_column_on_dealer_plate_numbers' =>
                $columnIs('dealer_plate_numbers', 'payment_status', $isVarchar, 'varchar'),
            '2026_07_07_080347_add_fields_to_new_driver_licenses_table' => $column('new_driver_licenses', 'facialmark'),
            '2026_07_07_131743_fix_new_driver_licenses_status_columns' =>
                $columnIs('new_driver_licenses', 'payment_status', $isVarchar, 'varchar'),
            '2026_07_11_200143_add_role_to_admins_table' => $column('admins', 'role'),
            // Idempotent (adds only missing indexes): safe to run either way.
            '2026_07_12_092758_add_performance_indexes' => fn () =>
                $this->hasIndexOn('process_histories', 'status')
                    ? $applied('index on process_histories.status exists')
                    : $run('indexes missing; the migration only adds missing ones'),
            '2026_07_12_101838_add_order_management_fields_to_process_histories' => $column('process_histories', 'status_history'),
            '2026_07_12_103334_add_status_to_admins_table' => $column('admins', 'status'),
            '2026_07_20_000000_add_approval_fields_to_agents_table' => $column('agents', 'approval_status'),
            '2026_07_21_000000_add_referral_fields_to_agents_table' => $column('agents', 'referral_code'),
            '2026_07_21_000001_add_type_and_source_to_wallet_payments_table' => $column('wallet_payments', 'type'),
            '2026_07_21_000002_create_agent_commission_settings_table' => $table('agent_commission_settings'),
            '2026_07_21_000003_add_commission_override_rate_to_agents_table' => $column('agents', 'commission_override_rate'),
            '2026_07_21_000004_create_agent_commission_tiers_table' => $table('agent_commission_tiers'),
            '2026_07_21_000005_create_agent_commission_audit_logs_table' => $table('agent_commission_audit_logs'),
            '2026_07_21_112446_create_broadcasts_table' => $table('broadcasts'),
            '2026_07_22_000000_add_review_fields_to_wallets_table' => $column('wallets', 'transaction_reference'),
            '2026_07_22_000001_normalize_agent_wallet_status_values' => function () use ($applied, $run) {
                $left = DB::table('wallets')->where('userType', 'agent')->whereIn('status', ['0', '1', '2'])->count();
                return $left === 0 ? $applied('no agent wallets with numeric status')
                    : $run("{$left} agent wallet(s) still have a numeric status");
            },
            '2026_07_22_000002_create_services_table' => $table('services'),
            // Never run this one on a live database: it sets EVERY admin to super_admin.
            '2026_07_22_000003_add_role_status_mfa_fields_to_admins_table' => fn () =>
                Schema::hasColumn('admins', 'mfa_enabled')
                    ? $applied('admins.mfa_enabled exists')
                    : $review('admins.mfa_enabled missing; do NOT run as-is, it makes every admin a super_admin'),
            '2026_07_23_000000_create_settings_table' => $table('settings'),
            '2026_07_24_000000_reconcile_admins_role_status_columns' => function () use ($applied, $review, $isVarchar) {
                $role = $this->columnInfo('admins', 'role');
                $status = $this->columnInfo('admins', 'status');
                $legacy = DB::table('admins')->whereIn('status', ['0', '1'])->orWhere('role', 'admin')->count();
                return $role && $status && $isVarchar($role) && $isVarchar($status) && $legacy === 0
                    ? $applied('admins.role/status are text with no legacy values')
                    : $review("admins.role is {$role?->COLUMN_TYPE}, status is {$status?->COLUMN_TYPE}, {$legacy} legacy row(s)");
            },
            '2026_08_10_000000_create_broadcast_deliveries_table' => $table('broadcast_deliveries'),
            '2026_08_10_000001_add_delivery_status_scheduled_at_index_to_broadcasts_table' => fn () =>
                $this->hasIndexOn('broadcasts', 'delivery_status')
                    ? $applied('index on broadcasts.delivery_status exists') : $run('index missing'),
            '2026_10_14_000000_add_recipient_phone_to_broadcast_deliveries_table' => $column('broadcast_deliveries', 'recipient_phone'),
            '2026_10_14_000001_add_whatsapp_sender_id_to_settings_table' => $column('settings', 'whatsapp_sender_id'),
            '2026_10_28_000000_create_whatsapp_reminders_table' => fn () =>
                $reminders() ? $applied("table {$reminders()} exists") : $run('reminders table missing'),
            '2026_10_28_000001_add_sent_by_admin_to_broadcast_deliveries_table' => $column('broadcast_deliveries', 'sent_by_admin_id'),
            '2026_10_29_000000_add_source_to_whatsapp_reminders_table' => fn () =>
                ($t = $reminders()) && Schema::hasColumn($t, 'source')
                    ? $applied("{$t}.source exists") : $run('reminders source column missing'),
            '2026_10_29_000001_add_commission_tier_id_to_agents_table' => $column('agents', 'commission_tier_id'),
            '2026_10_29_000001_rename_whatsapp_reminders_to_document_reminders' => $table('document_reminders'),
            '2026_10_29_000002_add_email_verification_code_to_users_table' => $column('users', 'email_verification_code'),
            '2026_10_29_000002_add_reminder_point_to_document_reminders_table' => fn () =>
                Schema::hasTable('document_reminders') && Schema::hasColumn('document_reminders', 'reminder_point')
                    ? $applied('document_reminders.reminder_point exists') : $run('document_reminders.reminder_point missing'),
            '2026_10_29_000003_add_personal_application_fields_to_new_driver_licenses_table' => $column('new_driver_licenses', 'occupation'),
            '2026_11_12_000000_add_proof_of_ownership_and_police_crm_to_addvehiclerenewals_table' => $column('addvehiclerenewals', 'policecrm'),
            '2026_11_12_000001_normalize_text_statuses_on_process_histories_table' => function () use ($applied, $run) {
                $left = DB::table('process_histories')
                    ->whereIn('status', ['pending', 'submitted', 'agent_assigned', 'processing', 'ready', 'delivered'])->count();
                return $left === 0 ? $applied('no text statuses left') : $run("{$left} process history row(s) still have text statuses");
            },
            '2026_11_13_000000_add_last_edited_columns_to_process_type_tables' => $column('vehicle_paper_renewals', 'last_edited_by'),
            // Idempotent data clean-up: safe to run again.
            '2026_12_09_000000_normalize_payment_status_on_service_tables' => function () use ($applied, $run, $isVarchar) {
                $dlr = $this->columnInfo('driver_license_renewals', 'payment_status');
                $bad = 0;
                foreach (['vehicle_paper_renewals', 'vehicle_registrations', 'change_of_ownerships',
                          'new_driver_licenses', 'driver_license_renewals', 'dealer_plate_numbers'] as $t) {
                    $bad += DB::table($t)->where(fn ($q) => $q->whereNull('payment_status')
                        ->orWhereNotIn('payment_status', ['paid', 'pending']))->count();
                }
                return $dlr && $isVarchar($dlr) && $bad === 0
                    ? $applied("payment_status already normalised")
                    : $run("{$bad} row(s) with a payment_status other than paid/pending");
            },
            '2026_12_09_000001_add_created_by_system_to_users_table' => $column('users', 'created_by_system'),
            '2026_12_14_000000_sync_user_status_id_with_status' => function () use ($applied, $run) {
                $left = DB::table('users')->where('status', 'disable')->where('status_id', '!=', 0)->count();
                return $left === 0 ? $applied('disabled users already have status_id 0') : $run("{$left} disabled user(s) out of sync");
            },
            '2026_12_29_000001_add_wallet_credit_to_payments' => $column('wallets', 'payment_id'),
            '2026_12_15_000002_add_expiry_to_agent_password_models' => $column('agent_password_models', 'expires_at'),
            '2026_12_15_000001_drop_user_foreign_keys_from_mixed_owner_tables' => function () use ($applied, $run) {
                $left = DB::table('information_schema.TABLE_CONSTRAINTS')
                    ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                    ->whereIn('CONSTRAINT_NAME', [
                        'process_histories_user_id_foreign', 'wallet_payments_user_id_foreign',
                        'wallets_user_id_foreign', 'add_vehicle_registrations_user_id_foreign',
                    ])
                    ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                    ->pluck('TABLE_NAME');
                return $left->isEmpty()
                    ? $applied('no users foreign key on mixed-owner user_id columns')
                    : $run('users foreign key still on: ' . $left->implode(', '));
            },
            '2026_12_15_000000_set_pending_status_for_unapproved_agents' => function () use ($applied, $run) {
                $type = DB::selectOne("SHOW COLUMNS FROM agents LIKE 'status'")->Type ?? '';
                if (! str_contains($type, "'pending'")) {
                    return $run('agents.status enum has no pending value');
                }
                $left = DB::table('agents')->whereIn('approval_status', ['pending', 'rejected'])->where('status', 'active')->count();
                return $left === 0 ? $applied('no unapproved agent is marked active') : $run("{$left} unapproved agent(s) marked active");
            },
        ];
    }

    private function columnInfo(string $table, string $column): ?object
    {
        return DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );
    }

    private function hasIndexOn(string $table, string $column): bool
    {
        return (bool) DB::selectOne(
            'SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            [$table, $column]
        );
    }
}
