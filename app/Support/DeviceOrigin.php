<?php

namespace App\Support;

/**
 * Identitas komputer asal transaksi.
 *
 * Kode perangkat (ABSEN-01/ABSEN-02/LAYANAN-01) disimpan sekali di browser
 * komputer operasional lewat parameter ?perangkat=LAYANAN-01, lalu terbaca
 * dari cookie pada setiap transaksi. Tanpa kode, asal dicatat dari IP saja.
 */
class DeviceOrigin
{
    public const CODES = ['ABSEN-01', 'ABSEN-02', 'LAYANAN-01'];

    public static function code(): ?string
    {
        $code = strtoupper((string) request()->cookie('portal_device_code', ''));

        return in_array($code, self::CODES, true) ? $code : null;
    }

    public static function ip(): ?string
    {
        return request()->ip();
    }
}
