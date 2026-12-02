<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $table = config('database.connections.mysql.prefix') . 'asset_procurements';

        DB::statement("ALTER TABLE `$table` MODIFY COLUMN `status` ENUM(
            'pending',
            'approved',
            'approved_partially', 
            'rejected',
            'completed',
            'cancelled'
        ) NOT NULL DEFAULT 'pending' COLLATE 'utf8mb4_unicode_ci'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $table = config('database.connections.mysql.prefix') . 'asset_procurements';

        DB::statement("ALTER TABLE `$table` MODIFY COLUMN `status` ENUM(
            'pending',
            'approved',
            'rejected',
            'completed',
            'cancelled'
        ) NOT NULL DEFAULT 'pending' COLLATE 'utf8mb4_unicode_ci'");
    }
};
