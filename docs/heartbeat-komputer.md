# Heartbeat Komputer Operasional

Tiga komputer operasional mengirim sinyal aktif tiap 1 menit ke Portal S7B:

| Kode | Komputer |
|---|---|
| `ABSEN-01` | Komputer Absensi 1 |
| `ABSEN-02` | Komputer Absensi 2 |
| `LAYANAN-01` | Komputer Layanan Peminjaman/Permintaan |

Status tampil di menu **Sirkulasi > Status Komputer** (`/status-perangkat`, wajib login admin/petugas):
hijau bila sinyal < 3 menit, kuning 3–10 menit, merah > 10 menit atau belum pernah.

## Persiapan server (sekali)

1. Buat token acak panjang, isi di `.env` server dan Mac:
   `DEVICE_HEARTBEAT_TOKEN=<token-acak-panjang>`
2. Jalankan migrasi: `php artisan migrate`
3. Restart container aplikasi agar `.env` terbaca.

## Pemasangan di tiap komputer Windows

1. Salin `scripts/heartbeat.ps1` ke komputer, misalnya `C:\PortalS7B\heartbeat.ps1`.
2. Uji manual dari PowerShell:
   `powershell -ExecutionPolicy Bypass -File C:\PortalS7B\heartbeat.ps1 -Code ABSEN-01 -Token "<token>"`
   Ganti `ABSEN-01` sesuai komputernya. Buka halaman Status Komputer, indikatornya harus hijau.
3. Buat tugas otomatis: buka **Task Scheduler > Create Task**, beri nama `PortalS7B Heartbeat`,
   trigger **At log on** (atau At startup), action **Start a program**:
   - Program: `powershell.exe`
   - Arguments: `-ExecutionPolicy Bypass -WindowStyle Hidden -File "C:\PortalS7B\heartbeat.ps1" -Code ABSEN-01 -Token "<token>"`
4. Di tab Settings centang **If the task fails, restart every: 1 minute**.

Token yang sama dipakai ketiga komputer; jangan commit token ke Git.
