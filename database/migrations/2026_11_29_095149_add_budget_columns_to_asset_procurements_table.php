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
            $table->decimal('approved_price', 15, 2)->nullable()->after('estimated_price')->comment('Nominal yang disetujui Sarpras');
            $table->string('budget_source')->nullable()->after('approved_price')->comment('Sumber dana (misal: BOS, Komite)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asset_procurements', function (Blueprint $table) {
            $table->dropColumn(['approved_price', 'budget_source']);
        });
    }
};
