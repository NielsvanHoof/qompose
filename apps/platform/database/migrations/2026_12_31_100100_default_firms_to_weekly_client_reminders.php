<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New firms start with a weekly rhythm; give firms that never chose one the same.
 *
 * Only new dossiers read this value, so no existing dossier starts mailing.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenant_settings')
            ->whereNull('default_reminder_interval_days')
            ->update(['default_reminder_interval_days' => 7]);
    }

    public function down(): void
    {
        // Irreversible: a filled-in seven is indistinguishable from a chosen one.
    }
};
