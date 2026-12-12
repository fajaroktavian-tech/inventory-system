<?php

namespace Database\Seeders;

use App\Models\ViolationCategory;
use App\Models\ViolationThreshold;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;

class ViolationMasterSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kategori Pelanggaran
        $ringan = ViolationCategory::updateOrCreate(
            ['code' => 'RINGAN'],
            [
                'name' => 'Pelanggaran Ringan',
                'description' => 'Pelanggaran tata tertib tingkat awal dan pembinaan dasar.',
                'sort_order' => 1,
            ]
        );

        $sedang = ViolationCategory::updateOrCreate(
            ['code' => 'SEDANG'],
            [
                'name' => 'Pelanggaran Sedang',
                'description' => 'Pelanggaran berulang atau berdampak pada ketertiban kelas/sekolah.',
                'sort_order' => 2,
            ]
        );

        $berat = ViolationCategory::updateOrCreate(
            ['code' => 'BERAT'],
            [
                'name' => 'Pelanggaran Berat',
                'description' => 'Pelanggaran serius yang memerlukan tindak lanjut khusus kesiswaan.',
                'sort_order' => 3,
            ]
        );

        // 2. Master Jenis Pelanggaran & Bobot Poin Default
        $types = [
            [
                'code' => 'PLG-01',
                'violation_category_id' => $ringan->id,
                'name' => 'Terlambat hadir ke sekolah',
                'default_points' => 5,
                'description' => 'Datang melewati jam masuk yang ditentukan.',
                'is_active' => true,
            ],
            [
                'code' => 'PLG-02',
                'violation_category_id' => $ringan->id,
                'name' => 'Atribut seragam tidak lengkap',
                'default_points' => 5,
                'description' => 'Tidak memakai atribut wajib sesuai jadwal hari.',
                'is_active' => true,
            ],
            [
                'code' => 'PLG-03',
                'violation_category_id' => $sedang->id,
                'name' => 'Tidak masuk tanpa keterangan (Alfa)',
                'default_points' => 15,
                'description' => 'Absen tanpa surat izin atau konfirmasi wali murid.',
                'is_active' => true,
            ],
            [
                'code' => 'PLG-04',
                'violation_category_id' => $sedang->id,
                'name' => 'Menggunakan HP saat KBM tanpa izin',
                'default_points' => 10,
                'description' => 'Menggunakan gawai di luar instruksi pembelajaran.',
                'is_active' => true,
            ],
            [
                'code' => 'PLG-05',
                'violation_category_id' => $berat->id,
                'name' => 'Merusak fasilitas sekolah',
                'default_points' => 50,
                'description' => 'Sengaja atau lalai merusak sarana/prasarana sekolah.',
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            ViolationType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }

        // 3. Ambang Batas Poin Akumulatif (Threshold)
        $thresholds = [
            [
                'min_points' => 1,
                'max_points' => 24,
                'level_label' => 'Pembinaan Wali Kelas',
                'recommended_action' => 'Teguran lisan dan pencatatan pembinaan oleh wali kelas.',
                'is_active' => true,
            ],
            [
                'min_points' => 25,
                'max_points' => 49,
                'level_label' => 'Panggilan Orang Tua / Wali',
                'recommended_action' => 'Koordinasi wali kelas dan kesiswaan serta pemanggilan orang tua.',
                'is_active' => true,
            ],
            [
                'min_points' => 50,
                'max_points' => null,
                'level_label' => 'Tindak Lanjut Kesiswaan',
                'recommended_action' => 'Sidang/penanganan khusus bersama pihak kesiswaan dan orang tua.',
                'is_active' => true,
            ],
        ];

        foreach ($thresholds as $threshold) {
            ViolationThreshold::updateOrCreate(
                [
                    'min_points' => $threshold['min_points'],
                    'max_points' => $threshold['max_points'],
                ],
                $threshold
            );
        }
    }
}