# 🏛️ E-Surat RT — Sistem Informasi Surat Pengantar RT/RW Digital

Sistem Informasi Pengurusan Surat Pengantar Rukun Tetangga (RT 04 / RW 02) berbasis web digital, senior-friendly, mobile-first (`360px+`), dengan verifikasi keabsahan Tanda Tangan Elektronik (TTE) berbasis QR Code unik dan integrasi notifikasi WhatsApp.

---

## 🚀 Fitur Unggulan

1. **Layanan Mandiri Warga (Self-Service)**:
   - Registrasi warga baru terproteksi validasi NIK 16 digit & KK.
   - Pengajuan surat pengantar KTP, Domisili, dan SKCK secara mandiri dengan upload foto KTP/KK.
   - Pengajuan perwakilan atas nama anggota keluarga dalam satu Kartu Keluarga (KK).
   - Unduh dokumen PDF resmi ber-QR Code seketika setelah disetujui.

2. **Panel Ketua RT & Aksesibilitas Lansia (Senior-Friendly)**:
   - Card-view vertikal dengan kontras tinggi dan tombol aksi sentuh ramah jari (`min 44px – 56px`).
   - Penomoran surat resmi otomatis format Romawi anti-race condition (`04/{seq:03d}/RT04/{bulan_romawi}/{tahun}`).
   - **1-Tap Magic Approval Link** via WhatsApp (`/quick-approve/{token}`) untuk persetujuan instan tanpa login.
   - **Formulir Walk-in di Tempat** (`/admin/permohonan/walk-in`) untuk warga lansia tanpa perlu akun atau upload berkas.
   - **Dukungan Delegasi Sekretaris RT** (*a.n. Ketua RT 04*) saat Ketua RT berhalangan.

3. **Integritas Dokumen & Privasi**:
   - PDF Engine (Dompdf) dengan Kop Surat Resmi RT/RW dan QR Code SVG.
   - Halaman publik verifikasi keaslian dokumen (`/verifikasi-surat/{token}`) bebas login.
   - **Proteksi Privasi NIK Publik**: NIK pemohon disamarkan (`3201************`).
   - Berkas fisik KTP/KK tersimpan aman dengan middleware proteksi kepemilikan data.

4. **Rekapitulasi & Laporan**:
   - Halaman `/admin/laporan` untuk monitoring jumlah surat bulanan dan statistik jenis permohonan.

---

## 🛠️ Tech Stack

- **Backend**: Laravel 11.x (PHP 8.2+)
- **Database**: MySQL 8.0 / MariaDB
- **Frontend**: Blade Templating + Tailwind CSS
- **PDF Engine**: `barryvdh/laravel-dompdf`
- **QR Code**: `simplesoftwareio/simple-qrcode`
- **Container**: Docker & Docker Compose (`Esurat-APP`, `Esurat-DB`)

---

## ⚡ Panduan Instalasi Cepat (Setup)

### 1. Menggunakan Docker (Rekomendasi)
```bash
# Clone repositori dan masuk ke direktori
git clone <url-repo>
cd projek_uas

# Jalankan container aplikasi dan database
docker compose up -d

# Jalankan migrasi dan seeder demo
docker exec Esurat-APP php artisan migrate:fresh --seed

# Build asset Vite (CSS & JS)
npm install && npm run build
```

Aplikasi dapat langsung diakses di browser: **`http://localhost:8000`**

### 2. Setup Lokal (Tanpa Docker)
```bash
composer install
cp .env.example .env
php artisan key:generate

# Konfigurasikan DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
php artisan migrate:fresh --seed
php artisan storage:link
npm install && npm run build
php artisan serve
```

---

## 👥 Kredensial Akun Demo Sidang UAS

Seluruh akun berikut otomatis dibuat saat menjalankan `php artisan migrate:fresh --seed`:

| Role / Jabatan | Nama Lengkap | Identitas Login (NIK / Email) | Kata Sandi | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Ketua RT** | Bambang Sudarmo, S.T. | `3201010101600001`<br>`pakrt@esurat-rt.local` | `password123` | Hak akses penuh Admin RT & TTE utama |
| **Sekretaris RT** | Arif Rachman | `3201030303850002`<br>`sekretaris@esurat-rt.local` | `password123` | Admin RT pendamping & TTE delegasi (*a.n.*) |
| **Warga 1** | Dina Ramadhani | `3201020202020002`<br>`dina@esurat-rt.local` | `password123` | Memiliki surat berstatus `menunggu` & `disetujui` |
| **Warga 2** | Budi Santoso | `3201020303030003`<br>`budi@esurat-rt.local` | `password123` | Memiliki surat `disetujui` & surat `ditolak` |
| **Warga Lansia** | Mbah Supardi | `3201010505480004`<br>`supardi@esurat-rt.local` | `password123` | Contoh penerbitan surat via *Walk-in* di tempat |

### 🔐 Portal Rahasia Masuk & Aktivasi Pengurus RT

- **Portal Masuk RT**: [`/admin/login`](http://localhost:8000/admin/login) — Hanya akun ber-role `admin_rt` yang diizinkan masuk. Akses login warga ditolak otomatis.
- **Portal Registrasi RT Rahasia (High-Entropy Token URL)**:
  - Tautan aktivasi pengurus RT dilindungi oleh *Gatekeeper Token* acak berkekuatan tinggi (`RT_REGISTRATION_TOKEN` di `.env`):
    ```text
    http://localhost:8000/admin/register?token=sec_rt_8f93a1c4e7025b6d91a8e32c0f4b7a15
    ```
  - **Proteksi Penyamaran URL (Anti-Guessing 404)**: Jika ada warga yang mencoba mengetik URL `/admin/register` secara manual tanpa token atau menggunakan token acak yang salah, sistem otomatis mengembalikan status **`404 Not Found`** (menyamarkan halaman seolah-olah rute tersebut tidak pernah ada).
  - Tautan ini didesain eksklusif dan hanya dibagikan secara tertutup oleh pihak Kelurahan / RW kepada Ketua RT dan Sekretaris RT yang memegang SK resmi.

---

## 🎬 7 Skenario Uji Sidang UAS (Acceptance Demo)

1. **Registrasi Warga Baru**: Buka `/register`, daftar dengan NIK 16 digit. Warga langsung otomatis login ke dasbor.
2. **Pengajuan Surat & Upload**: Klik *+ Ajukan Surat Baru*, pilih jenis surat, unggah foto KTP/KK, dan kirim. Status awal: `menunggu`.
3. **Pemeriksaan oleh Ketua RT**: Login sebagai Ketua RT (`pakrt@esurat-rt.local`), buka antrean surat, tinjau berkas KTP pemohon.
4. **Approval & TTE Digital**: Klik tombol besar hijau **[ SETUJUI & TANDA TANGANI DIGITAL ]**. Nomor surat resmi dan QR Code otomatis terbit.
5. **Cetak / Unduh PDF**: Klik **Cetak PDF**, dokumen PDF resmi ber-kop RT/RW dengan QR Code SVG terunduh instan.
6. **Verifikasi QR Publik**: Buka kamera HP atau akses tautan `/verifikasi-surat/{token}` tanpa login. Muncul status **SAH & TERDAFTAR** dengan **NIK tersamarkan** (`3201************`).
7. **Notifikasi WhatsApp**: Klik tombol **Kirim Notifikasi WA** pada baris surat yang disetujui untuk membuka tautan `https://wa.me/...` berisi pesan resmi siap kirim.

---

## 🧪 Pengujian Otomatis (Automated Testing)

Aplikasi dilengkapi test suite komprehensif (Feature & Unit Test) mencakup seluruh skenario fungsional dan guardrail keamanan:

```bash
# Menjalankan seluruh pengujian (103+ test cases)
docker exec Esurat-APP php artisan test

# Menjalankan pengujian alur penuh (E-Surat Flow Acceptance Test)
docker exec Esurat-APP php artisan test --filter=EsuratFlowTest
```

---

## 🛡️ Guardrail Keamanan & Kualitas

- ✅ Proteksi CSRF di seluruh form aksi POST/PUT/DELETE.
- ✅ Pemisahan role ketat via middleware: `/admin/*` khusus `admin_rt`, `/warga/*` khusus `warga`.
- ✅ Berkas KTP/KK terlindungi otorisasi kepemilikan data (bukan direct link publik).
- ✅ Penyamaran NIK 16 digit pada halaman verifikasi publik demi privasi warga.
- ✅ Single-use token pada *Magic Approval Link* untuk mencegah serangan replay.
- ✅ Query database menggunakan *eager loading* bebas masalah $N+1$.
- ✅ Desain responsif teruji pada lebar layar smartphone minimal `360px`.

---

© 2026 E-Surat RT 04 / RW 02 — Proyek UAS Pemrograman Web
