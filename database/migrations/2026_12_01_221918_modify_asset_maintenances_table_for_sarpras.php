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
        Schema::table('asset_maintenances', function (Blueprint $table) {
            $table->dropColumn('photo');
            $table->text('damage_description')->nullable()->change();
            $table->json('photos')->nullable()->after('damage_description')->comment('Array of photo paths');
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete()->after('asset_id');
            $table->timestamp('completion_date')->nullable()->after('status');
            $table->integer('rating')->nullable()->comment('Rating 1-5')->after('repair_note');
            $table->text('feedback')->nullable()->comment('Umpan balik pelapor')->after('rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asset_maintenances', function (Blueprint $table) {
            $table->string('photo')->nullable();
            $table->text('damage_description')->nullable(false)->change();
            $table->dropColumn(['photos', 'technician_id', 'completion_date', 'rating', 'feedback']);
        });
    }
};
