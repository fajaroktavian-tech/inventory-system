<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violation_thresholds', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('min_points');
            $table->unsignedInteger('max_points')->nullable();
            $table->string('level_label');
            $table->text('recommended_action')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('violation_thresholds');
    }
};