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
        Schema::table('asset_procurements', function (Blueprint $table) {
            $table->integer('approved_qty')->nullable()->after('qty')->comment('Jumlah barang yang disetujui Sarpras');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asset_procurements', function (Blueprint $table) {
            $table->dropColumn('approved_qty');
        });
    }
};
