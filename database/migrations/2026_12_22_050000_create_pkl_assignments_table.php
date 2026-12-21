<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pkl_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('place')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
            $table->index(['user_id', 'start_date', 'end_date']);
        });

        // Tambahkan status 'pkl' ke enum absensi (MySQL produksi).
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE attendances MODIFY status ENUM('hadir','terlambat','izin','sakit','alpa','dispen','pkl') NOT NULL DEFAULT 'alpa'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pkl_assignments');

        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE attendances SET status = 'dispen' WHERE status = 'pkl'");
            DB::statement("ALTER TABLE attendances MODIFY status ENUM('hadir','terlambat','izin','sakit','alpa','dispen') NOT NULL DEFAULT 'alpa'");
        }
    }
};
