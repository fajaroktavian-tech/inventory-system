<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_heartbeats', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('role');
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip')->nullable();
            $table->string('hostname')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('device_heartbeats')->insert([
            ['code' => 'ABSEN-01', 'name' => 'Komputer Absensi 1', 'role' => 'absensi', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ABSEN-02', 'name' => 'Komputer Absensi 2', 'role' => 'absensi', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'LAYANAN-01', 'name' => 'Komputer Layanan Peminjaman', 'role' => 'layanan', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('device_heartbeats');
    }
};
