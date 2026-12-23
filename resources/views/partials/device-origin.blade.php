{{-- Identitas komputer operasional: buka sekali dengan ?perangkat=LAYANAN-01
     (atau ABSEN-01/ABSEN-02) di komputer itu, kodenya tersimpan dan ikut
     tercatat sebagai komputer asal pada transaksi peminjaman. --}}
<script>
    (function () {
        var codes = ['ABSEN-01', 'ABSEN-02', 'LAYANAN-01'];
        var param = new URLSearchParams(window.location.search).get('perangkat');
        if (param && codes.indexOf(param.toUpperCase()) !== -1) {
            localStorage.setItem('portal_device_code', param.toUpperCase());
        }
        var code = localStorage.getItem('portal_device_code');
        if (code && codes.indexOf(code) !== -1) {
            document.cookie = 'portal_device_code=' + code + '; path=/; max-age=' + (60 * 60 * 24 * 365) + '; SameSite=Lax';
        }
    })();
</script>
