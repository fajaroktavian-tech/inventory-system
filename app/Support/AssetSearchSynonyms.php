<?php

namespace App\Support;

/**
 * Alias kata pencarian aset.
 *
 * Nama barang di katalog sering memakai istilah Inggris (Camera, CCTV,
 * Infocus), sedangkan petugas mencarinya dengan istilah Indonesia
 * (kamera, proyektor). Peta ini memperluas kata pencarian menjadi
 * beberapa istilah yang setara, dua arah.
 */
class AssetSearchSynonyms
{
    /** Kelompok kata yang dianggap setara. */
    private const GROUPS = [
        ['kamera', 'camera', 'cctv', 'webcam'],
        ['infocus', 'proyektor', 'projector'],
        ['komputer', 'computer', 'laptop'],
        ['pengeras suara', 'speaker', 'loudspeaker'],
        ['mikrofon', 'microphone'],
        ['layar', 'monitor', 'display'],
        ['pencetak', 'printer'],
        ['pendingin ruangan', 'air conditioner'],
        ['kabel', 'cable'],
        ['kursi', 'chair'],
        ['meja', 'desk', 'table'],
        ['lemari', 'cabinet', 'wardrobe'],
    ];

    /**
     * Perluas kata pencarian menjadi daftar istilah setara.
     * Kata asli selalu disertakan; bila tidak ada alias, hasilnya
     * hanya kata asli itu sendiri.
     *
     * @return string[]
     */
    public static function terms(string $search): array
    {
        $needle = mb_strtolower(trim($search));

        if ($needle === '') {
            return [];
        }

        $terms = [$search];

        foreach (self::GROUPS as $group) {
            foreach ($group as $word) {
                if (str_contains($needle, $word) || str_contains($word, $needle)) {
                    $terms = array_merge($terms, $group);
                    break;
                }
            }
        }

        return array_values(array_unique($terms));
    }
}
