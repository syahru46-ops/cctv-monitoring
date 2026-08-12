# Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru

Aplikasi web monitoring CCTV berbasis PHP native + MySQL (PDO), dengan tampilan
modern (Bootstrap 5), mode gelap/terang, multi-bahasa, grafik aktivitas kamera,
serta fitur playback rekaman.

## ✨ Fitur Utama
- Login & manajemen sesi (admin & user)
- Dashboard dengan kartu statistik + grafik aktivitas kamera (Chart.js)
- Monitoring langsung (grid semua kamera + tampilan penuh 1 kamera, auto refresh)
- Kelola daftar kamera (tambah/ubah/hapus) — **admin & user**
- Playback rekaman video (filter kamera & tanggal)
- Kelola pengguna (tambah/ubah/hapus) — **khusus admin**
- Pengaturan: bahasa (Indonesia/English/中文/Bahasa Melayu), tema gelap/terang,
  interval auto refresh, nama sistem, zona waktu
- Profil pengguna (ubah nama, email, kata sandi)

## 🔐 Hak Akses
| Fitur                         | Admin | User |
|-------------------------------|:---:|:---:|
| Dashboard, Monitoring, Playback | ✅ | ✅ |
| Kelola Daftar Kamera            | ✅ | ✅ |
| Kelola Pengguna                 | ✅ | ❌ |
| Pengaturan Sistem Global (nama sistem, interval, zona waktu) | ✅ | Lihat saja |
| Bahasa & Tema (preferensi pribadi) | ✅ | ✅ |

## 📁 Struktur Folder
```
monitoring-cctv-pegadaian/
├── ajax/                   # Handler proses CRUD (kamera, pengguna, pengaturan)
├── assets/
│   ├── css/style.css       # Stylesheet utama + tema gelap/terang
│   ├── js/                 # theme.js, main.js, dashboard.js, monitoring.js
│   └── img/                # Logo & gambar demo kamera
├── config/
│   ├── config.php          # Konfigurasi umum, session, bahasa & tema aktif
│   └── database.php        # Koneksi PDO MySQL
├── database/
│   └── monitoring_cctv.sql # Struktur & data contoh database
├── includes/
│   ├── header.php / footer.php / sidebar.php
│   └── functions.php       # Fungsi bantu (auth, csrf, translasi, dll)
├── lang/                   # File bahasa: id, en, zh, ms
├── uploads/
│   ├── recordings/         # File rekaman video (demo-sample.mp4 disertakan)
│   └── snapshots/
├── index.php                # Dashboard
├── login.php / logout.php
├── monitoring.php           # Grid live monitoring
├── camera_view.php          # Tampilan penuh 1 kamera
├── cameras.php               # Kelola daftar kamera
├── playback.php              # Playback rekaman
├── users.php                 # Kelola pengguna (admin)
├── settings.php               # Pengaturan sistem & preferensi
└── profile.php                # Profil akun
```

## 🚀 Instalasi (VS Code + XAMPP/Laragon)
1. Ekstrak folder ini ke dalam `htdocs` (XAMPP) atau `www` (Laragon), misal:
   `C:\xampp\htdocs\monitoring-cctv-pegadaian`
2. Buka folder tersebut dengan **VS Code**.
3. Jalankan Apache & MySQL dari XAMPP/Laragon Control Panel.
4. Buka **phpMyAdmin**, buat database baru, lalu **import**
   `database/monitoring_cctv.sql` (database `monitoring_cctv` akan otomatis dibuat).
5. Sesuaikan kredensial database di `config/database.php` jika perlu
   (default: host `localhost`, user `root`, password kosong).
6. Akses aplikasi melalui browser: `http://localhost/monitoring-cctv-pegadaian/`
7. Login dengan akun contoh:
   - **Admin** → username: `admin` / password: `password123`
   - **User**  → username: `operator1` / password: `password123`

## 🎥 Catatan tentang Live Streaming CCTV
Untuk demo, tampilan kamera menggunakan gambar placeholder (`assets/img/demo/cam-placeholder.svg`)
yang di-refresh otomatis sesuai interval yang diatur. Untuk implementasi nyata dengan
kamera CCTV/DVR RTSP, kolom `stream_url` pada tabel `cameras` dapat diisi dengan:
- URL **MJPEG/HTTP snapshot** dari kamera (jika kamera mendukung), atau
- URL **HLS (.m3u8)** hasil konversi RTSP→HLS menggunakan tool seperti
  [MediaMTX](https://github.com/bluenviron/mediamtx) atau **FFmpeg**, lalu ditampilkan
  memakai video player (misal [hls.js](https://github.com/video-dev/hls.js)).

Kolom `rtsp_url` tetap disimpan sebagai referensi alamat asli kamera.

## 🖼️ Logo Pegadaian
Logo pada `assets/img/logo-pegadaian.svg` adalah **logo placeholder bergaya**
(bukan aset logo resmi PT Pegadaian) yang dibuat khusus untuk proyek ini.
Silakan ganti file tersebut dengan file logo resmi perusahaan Anda
(format SVG/PNG, ukuran persegi disarankan 200x200px) sebelum digunakan secara resmi.

## 🛠️ Teknologi
- PHP native (PDO MySQL) — tanpa framework, mudah dipelajari & dimodifikasi
- MySQL / MariaDB
- Bootstrap 5 + Bootstrap Icons
- Chart.js (grafik aktivitas kamera)
- Vanilla JavaScript

## 🔒 Keamanan yang Sudah Diterapkan
- Password di-hash dengan `password_hash()` (bcrypt)
- Proteksi CSRF token pada seluruh form POST
- Prepared statements (PDO) di semua query
- Validasi & pembatasan akses berbasis peran (role-based access control)

---
Dibuat untuk **Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru**.
