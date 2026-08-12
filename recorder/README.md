# Perekaman Otomatis 24 Jam — Panduan Instalasi

Fitur ini membuat setiap kamera **terus merekam sendiri, 24 jam nonstop, setiap hari**,
dipecah menjadi segmen (default 1 jam) yang otomatis muncul di halaman **Playback**
lengkap dengan linimasa per tanggal & jam. Ini berjalan **di luar** proses PHP-Apache
biasa (harus ada proses yang hidup terus di server/komputer, bukan cuma saat ada
orang membuka browser) — karena itu perlu langkah instalasi tambahan berikut.

## 0. Prasyarat: kamera harus punya sumber video asli

Recorder **hanya** merekam kamera yang kolom `rtsp_url`-nya diisi alamat RTSP
kamera/DVR asli (`rtsp://...`), atau `stream_url`-nya berupa link HLS (`....m3u8`).
Kamera contoh/demo yang `stream_url`-nya gambar placeholder (SVG) **dilewati otomatis**
karena memang tidak ada video sungguhan untuk direkam — isi dulu RTSP/HLS kameranya
lewat menu **Kelola Kamera**.

## 1. Pasang FFmpeg

- **Windows**: unduh build dari https://www.gyan.dev/ffmpeg/builds/ (pilih `ffmpeg-release-essentials`),
  ekstrak, lalu tambahkan folder `bin` (berisi `ffmpeg.exe` & `ffprobe.exe`) ke PATH
  Windows, atau isi path lengkapnya di menu **Pengaturan** nanti (field `ffmpeg_path`
  bisa diisi manual lewat database jika perlu, defaultnya cukup `ffmpeg`/`ffprobe`
  kalau sudah ada di PATH).
- **Linux (Debian/Ubuntu)**: `sudo apt install ffmpeg`
- Cek instalasi: `ffmpeg -version` dan `ffprobe -version` di terminal/command prompt.

## 2. Import upgrade database

Buka **phpMyAdmin** → pilih database `monitoring_cctv` → tab **SQL** → jalankan isi
file `database/upgrade_recording.sql`. Ini menambahkan pengaturan baru & kolom
`source` pada tabel `recordings` (aman dijalankan berkali-kali).

## 3. Jalankan mesin perekam 24/7

Semua logika ada di satu skrip: `recorder/run_all.php`. Skrip ini **harus terus
berjalan** (seperti service), bukan diakses lewat browser.

### Windows (XAMPP/Laragon) — pakai Task Scheduler

1. Buka **Task Scheduler** → **Create Task** (bukan "Create Basic Task").
2. Tab **General**: beri nama `CCTV Recorder`, pilih "Run whether user is logged
   on or not", centang "Run with highest privileges".
3. Tab **Triggers** → New → "At startup" (agar otomatis jalan tiap komputer/server
   dinyalakan). Boleh tambah trigger kedua "At log on" untuk jaga-jaga.
4. Tab **Actions** → New →
   - Program/script: `C:\xampp\php\php.exe` (sesuaikan lokasi PHP Anda)
   - Add arguments: `recorder\run_all.php`
   - Start in: `C:\xampp\htdocs\monitoring-cctv-pegadaian` (folder aplikasi ini)
5. Tab **Settings**: centang "If the task fails, restart every 1 minute", "Attempt
   to restart up to 999 times", dan **hilangkan centang** "Stop the task if it runs
   longer than" (task ini memang harus berjalan tanpa batas waktu).
6. Simpan, lalu klik kanan task → **Run** untuk mengetesnya sekarang.

Untuk melihat aktivitasnya: buka file log per kamera di
`uploads/recordings/logs/cam{ID}.log`.

### Linux — pakai systemd (disarankan untuk server produksi)

Buat file `/etc/systemd/system/cctv-recorder.service`:

```ini
[Unit]
Description=CCTV Pegadaian - Perekaman Otomatis 24 Jam
After=network.target mysql.service

[Service]
Type=simple
WorkingDirectory=/var/www/monitoring-cctv-pegadaian
ExecStart=/usr/bin/php recorder/run_all.php
Restart=always
RestartSec=5
User=www-data

[Install]
WantedBy=multi-user.target
```

Lalu:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now cctv-recorder
sudo systemctl status cctv-recorder     # cek statusnya
journalctl -u cctv-recorder -f          # lihat log langsung
```

## 4. (Opsional) Pisahkan pembersihan rekaman lama lewat cron/Task Scheduler

`run_all.php` sudah otomatis menjalankan pembersihan sekali sehari, jadi **langkah
ini opsional** — hanya diperlukan bila Anda ingin jadwal pembersihan terpisah dari
proses utama (misal servernya sering direstart). Tambahkan tugas terjadwal harian:

```
php recorder/cleanup_old_recordings.php
```

## 5. Atur durasi segmen & masa simpan

Login sebagai **admin** → menu **Pengaturan** → bagian "Perekaman Otomatis 24 Jam":
- **Aktifkan/nonaktifkan** perekaman otomatis kapan saja.
- **Durasi per Segmen** — default 60 menit (24 file/kamera/hari). Perubahan berlaku
  saat recorder menyambung ulang ke kamera (biasanya dalam hitungan detik-menit).
- **Simpan Rekaman (hari)** — rekaman lebih tua dari ini otomatis dihapus tiap hari,
  supaya penyimpanan tidak penuh walau merekam terus-menerus.

## Cara kerja singkat

```
recorder/run_all.php   (proses utama, jalan 24/7)
 ├─ record_camera.php <id>   → 1 proses per kamera, merekam nonstop via ffmpeg,
 │                              segmen selaras jam bulat (00:00, 01:00, dst),
 │                              otomatis sambung ulang kalau koneksi putus.
 ├─ scan_new_segments.php    → tiap ~60 detik, mendaftarkan file rekaman baru
 │                              ke tabel `recordings` supaya muncul di Playback.
 └─ cleanup_old_recordings.php → sekali sehari, hapus rekaman > masa simpan.
```

Halaman **Playback** (`playback.php`) otomatis menampilkan tanggal hari ini saat
dibuka, dengan linimasa 24 jam yang bisa diklik untuk lompat ke jam tertentu, dan
akan lanjut memutar segmen berikutnya secara otomatis — sehingga rekaman satu hari
penuh terasa seperti satu video 24 jam yang berkesinambungan.
