<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('backup_logs', function (Blueprint $table): void {
            $table->boolean('encrypted')->default(false);
            $table->string('key_fingerprint', 32)->nullable();
        });
        DB::statement('ALTER TABLE backup_logs ALTER COLUMN encrypted SET DEFAULT 1');
    }

    public function down(): void
    {
        Schema::table('backup_logs', function (Blueprint $table): void {
            $table->dropColumn(['encrypted', 'key_fingerprint']);
        });
    }
};
