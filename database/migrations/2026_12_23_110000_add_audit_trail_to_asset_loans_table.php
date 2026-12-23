<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_loans', function (Blueprint $table) {
            $table->dateTime('loaned_at')->nullable()->after('loan_date');
            $table->dateTime('returned_at')->nullable()->after('return_date');
            $table->foreignId('created_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->string('origin_device', 32)->nullable();
            $table->string('origin_ip', 45)->nullable();
            $table->string('return_device', 32)->nullable();
            $table->string('return_ip', 45)->nullable();
        });

        // Data lama: jam pinjam diisi dari waktu record dibuat (perkiraan terbaik yang ada).
        DB::table('asset_loans')->whereNull('loaned_at')->update([
            'loaned_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('asset_loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('returned_by');
            $table->dropColumn(['loaned_at', 'returned_at', 'origin_device', 'origin_ip', 'return_device', 'return_ip']);
        });
    }
};
