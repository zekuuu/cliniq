<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ADR-099: the daily backup time and the sign-out backup switch become settings both roles can
 * change; GFS retention (BackupRetention) replaces "keep the latest 60 files".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_settings')->insert([
            ['setting_key' => 'backup_time', 'setting_value' => '16:00', 'value_type' => 'string', 'description' => 'Daily automatic backup time, HH:MM in Asia/Manila; a missed one is caught up (ADR-098, ADR-099)'],
            ['setting_key' => 'sign_out_backup', 'setting_value' => 'true', 'value_type' => 'bool', 'description' => 'Back up at every sign-out (ADR-037, ADR-099)'],
        ]);
        DB::table('system_settings')->where('setting_key', 'backup_keep_last')->delete();
    }

    public function down(): void
    {
        DB::table('system_settings')->whereIn('setting_key', ['backup_time', 'sign_out_backup'])->delete();
        DB::table('system_settings')->insert(['setting_key' => 'backup_keep_last', 'setting_value' => '60', 'value_type' => 'int', 'description' => 'Backups kept per location (ADR-052)']);
    }
};
