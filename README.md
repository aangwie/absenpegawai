# Absen Pegawai

Aplikasi absensi pegawai berbasis **Laravel 12**, **Tailwind CSS v4**, dan pola **Progressive Web Application (PWA)** sehingga dapat dipasang langsung di smartphone (Android/iOS).

## Fitur

### Pegawai
- Login dengan email & password; akun nonaktif otomatis diblokir.
- **Toggle lihat password** (ikon mata) pada form login.
- **"Ingat saya di perangkat ini"** berfungsi penuh: cookie pengingat (`remember_token`) membuat sesi tetap aktif walau browser ditutup.
- **Lupa password**: dari halaman login pilih **Lupa password?**, masukkan **email atau nomor HP** yang terdaftar, lalu tautan pembuatan password baru dikirim ke **nomor WhatsApp admin** (admin menerimanya di nomor HP-nya sendiri; pegawai melalui nomor penerima admin) — berlaku 60 menit dan sekali pakai.
- **Absen masuk & pulang wajib menyertakan foto yang diambil langsung dari kamera** (tanpa unggah dari galeri; foto dikompres di browser sebelum diunggah).
- Dashboard berisi jam kerja & lembur **6 hari terakhir**, status absensi hari ini, serta estimasi gaji bulan berjalan.
- Riwayat absensi bulan berjalan lengkap dengan foto dan durasi kerja.
- **Pengajuan lembur** yang harus disetujui admin (termasuk untuk kerja di hari Minggu bila ingin dihitung sebagai lembur).
- **Hari Minggu kini tetap bisa absen** seperti hari biasa tanpa perlu pengajuan lembur lebih dulu.
- **Menu Ijin** untuk mengajukan ijin, sakit, atau cuti beserta rentang tanggal dan keterangan; pengajuan harus disetujui admin dan hari yang disetujui ditandai pada dashboard.
- Setelah pengajuan lembur disetujui, halaman **Lembur** menampilkan **hitung mundur** sesi lembur (langsung berjalan tanpa perlu memuat ulang halaman) beserta tombol **Akhiri Lembur**.
- Mengakhiri lembur wajib menyertakan **foto bukti dari kamera**. Lembur mulai dihitung setelah jam pulang yang ditetapkan, dan rekap lembur selalu memakai **jam yang disetujui admin** meskipun sesi diakhiri lebih awal.
- Selama sesi lembur berjalan, tersedia form **Ambil Bukti Proses Lembur** untuk memotret kondisi pekerjaan langsung dari kamera perangkat (bisa berkali-kali) sebagai bukti proses.
- Tombol **Kirim Pengajuan** dinonaktifkan selama masih ada lembur yang belum diselesaikan, sehingga pengajuan baru tidak bisa dikirim.
- Melihat tarif gaji dan tarif lembur yang berlaku untuk dirinya.
- **Pengingat absen pulang otomatis**: 7,5 jam setelah absen masuk (30 menit sebelum jam kerja normal selesai) pegawai menerima notifikasi **WhatsApp** dan **push Android** *"30 menit lagi waktunya absen pulang"*. Bila 8 jam setelah absen masuk pegawai masih belum absen pulang, server mengirim lagi notifikasi **WhatsApp** dan **push Android** *"Waktunya absen pulang"*. Aplikasi Android juga menjadwalkan kedua pengingat tersebut secara lokal sebagai cadangan, dan masing-masing tahap hanya dikirim sekali per absensi.

### Admin
- Dashboard ringkasan: pegawai aktif, kehadiran hari ini, pengajuan lembur, total gaji bulan berjalan.
- CRUD data pegawai (kode pegawai, jabatan, telepon, tanggal masuk, status aktif, reset password). Form password memiliki tombol **mata (view mode)** untuk menampilkan/menyembunyikan isian. Menghapus pegawai akan **menghapus seluruh riwayatnya** (absensi + foto, lembur + foto bukti, ijin, pengaturan gaji, geotag, dan token perangkat).
- **Pengaturan gaji pokok & upah lembur per pegawai**: gaji pokok bisa *bulanan*, *mingguan*, atau *harian*; upah lembur diisi per jam; jam kerja normal dapat diatur, lengkap dengan simulasi perhitungan. Jendela absen pulang dan awal lembur terbuka setelah jam kerja normal terpenuhi sejak absen masuk.
- Halaman **Pengaturan Gaji** berisi daftar seluruh pegawai beserta skema gaji pokok dan upah lembur per jam-nya.
- Monitoring absensi per bulan/per pegawai dengan pratinjau foto, plus **hapus massal**: centang beberapa baris (atau pilih semua pada halaman), lalu konfirmasi lewat **SweetAlert2** sebelum catatan absensi beserta fotonya dihapus.
- Persetujuan/penolakan pengajuan lembur disertai catatan admin (langsung dari tabel). Setiap pengajuan juga dapat **diedit** (tanggal, alasan, batas jam lembur, catatan admin) atau **dihapus**; penghapusan sekaligus menghilangkan riwayat lembur pada halaman pegawai.
- Foto **bukti lembur** yang diambil pegawai dari kamera ditampilkan pada tabel persetujuan lembur (bisa diperbesar).
- **Persetujuan Ijin** (`/admin/izin`): setujui/tolak pengajuan ijin, sakit, dan cuti pegawai beserta catatan admin; pengajuan yang sudah diproses tidak dapat disetujui ulang.
- **Rekap gaji bulanan** seluruh pegawai, rincian harian per pegawai, serta ekspor **Excel (.xlsx)** dan CSV. Berkas Excel memakai judul **“Rekap Gaji Pegawai Periode Bulan <Bulan> <Tahun>”** sesuai bulan yang dipilih.
- **Halaman Pengaturan** (`/admin/pengaturan`):
  - **Repository & branch bersifat tetap (readonly)** dan hanya **personal access token GitHub** (`github_pat_...`) yang perlu diisi — token tersimpan terenkripsi.
  - **Test koneksi** ke GitHub dan tombol **Update aplikasi** (unduh branch terbaru, timpa berkas aplikasi, opsi `composer install`, migrasi, dan clear cache).
  - **3 tombol utilitas hosting**: jalankan migrasi (`php artisan migrate --force`), clear cache (`php artisan optimize:clear`), dan buat symlink storage (`php artisan storage:link`), lengkap dengan output perintah terakhir.
  - **Area absensi (geofence)**: pilih **checkpoint pada peta** (Leaflet + OpenStreetMap) — latitude & longitude terisi otomatis dan **readonly**; radius maksimal **30 km**; absen di luar radius ditolak.
  - Kartu status sistem (PHP, Laravel, ekstensi ZIP, `proc_open`, permission folder, status symlink).
- **Menu User** (`/admin/user`): ganti **username** admin (nama tampilan + email yang dipakai login) dan **password**. Ganti password wajib mengisi **password saat ini**, minimal 8 karakter, dan dikonfirmasi. Menu ini juga tersedia lewat dropdown profil di navbar.
- **Manajemen User** (`/admin/users`): daftar seluruh akun administrator dengan pencarian, tambah admin baru, ubah nama/email/**nomor HP**/password/status aktif, dan hapus admin lain. Nomor HP disimpan dalam format `62…` dan **harus unik** — nomor yang sudah terdaftar pada akun admin maupun pegawai tidak dapat dipakai lagi, termasuk bila ditulis dengan format berbeda. Admin tidak dapat menonaktifkan atau menghapus akun yang sedang dipakai, dan minimal harus ada satu admin tersisa.
- **Nomor WhatsApp notifikasi** (di menu User): admin memakai **dua nomor berbeda** — satu **nomor pengirim** (akun WhatsApp yang ditautkan lewat QR) dan satu **nomor penerima** notifikasi. Nomor pengirim dan penerima **tidak boleh sama**, termasuk bila ditulis dengan format berbeda (mis. `0812…` vs `+62 812…`); sistem menormalkan keduanya ke format `62…` sebelum membandingkan.
- **Notifikasi pengajuan ke admin**: setiap kali pegawai **mengajukan lembur** atau **ijin/sakit/cuti** (termasuk pengajuan ulang setelah ditolak), admin menerima pesan WhatsApp berisi nama & kode pegawai, tanggal, alasan/keterangan, dan tautan halaman persetujuan. Notifikasi hanya dikirim bila kedua nomor admin terisi & berbeda; bila gateway gagal, pengajuan pegawai tetap tersimpan (kegagalan dicatat di log).
- **Menu WhatsApp** (`/admin/whatsapp`): menampilkan **QR pairing** gateway WhatsApp (Baileys) untuk ditautkan sekali dari HP, status koneksi (terhubung / menunggu pindai / terputus), nomor tertaut, kondisi server gateway, **uji kirim pesan** dan **pengaturan gateway** yang berdampingan, tombol **Muat ulang QR** & **Putuskan sesi**, serta **log semua pesan keluar** (uji kirim, notifikasi pengajuan, reset password, pengingat absen pulang, kirim ulang) dengan status **Terkirim / Pending / Gagal**, tombol **Kirim Ulang** per pesan, dan tombol **Hapus Semua Log**.
  - **Form status koneksi** manual: nama server gateway, status terhubung/terputus, dan catatan yang disimpan ke tabel `settings` beserta waktu pembaruan terakhir.
  - Base URL bawaan `http://127.0.0.1:3000` (gateway mandiri dari `server.js` di root proyek); dapat diubah di halaman ini bila gateway berjalan di host/port lain. Boleh diisi URL skrip (`.../server.js`) karena sistem otomatis memakai alamat utamanya.
  - Tombol **WA** pada daftar Data Pegawai mengirim tautan reset password ke nomor pegawai tersebut (tombol nonaktif bila nomor belum diisi).

### Warna kartu
Setiap halaman memakai **kartu berwarna berbeda** agar tiap bagian mudah dibedakan:
- `card-violet`, `card-indigo`, `card-sky`, `card-emerald`, `card-amber`, `card-rose` — tint kuat, dipakai untuk kartu statistik.
- `card-soft-violet`, `card-soft-indigo`, `card-soft-sky`, `card-soft-emerald`, `card-soft-amber`, `card-soft-rose` — tint lembut untuk kartu konten/tabel agar teks tetap nyaman dibaca.
- Semua varian otomatis meredup pada **mode gelap** (`dark:bg-*`).
- Komponen `<x-data-table>` menerima prop `card-class` sehingga setiap tabel daftar punya warna latar sendiri (Data Pegawai: violet, Pengaturan Gaji: indigo, Persetujuan Lembur: amber, Monitoring Absensi: sky, Rekap Gaji: emerald).

### Tabel (datatable)
Semua tabel data memakai komponen `<x-data-table>` dengan:
- **pencarian** server-side (nama, kode, catatan, dsb.),
- **pagination** dengan tombol navigasi,
- **slice data** / pilihan jumlah baris per halaman: 10, 25, 50, 100.

Berlaku pada: Data Pegawai, Pengaturan Gaji, Monitoring Absensi, Persetujuan Lembur, Rekap Gaji, Detail Rekap Gaji, dan Riwayat Absensi Pegawai.

### Dropdown (select with search)
Semua dropdown memakai komponen `<x-searchable-select>`: tombol dropdown dengan kolom pencarian, navigasi keyboard (panah/Enter/Escape), dan nilai tetap dikirim lewat input tersembunyi sehingga kompatibel dengan filter GET maupun form POST. Berlaku pada filter status, jenis gaji pokok, filter pegawai, serta pilihan jumlah baris (slice data).

### Mode gelap & terang
- Tombol **tema** (ikon matahari/bulan) tersedia di navbar semua halaman, baik untuk role **admin** maupun **pegawai**, serta pada halaman login.
- Pilihan disimpan di `localStorage` (`absen.theme`): `light`, `dark`, atau `system` (mengikuti preferensi perangkat).
- Tema diterapkan lewat kelas `.dark` pada `<html>` (varian Tailwind `dark:` dengan `@custom-variant dark`), dan skrip kecil di `<head>` memasang tema sebelum render agar tidak ada kedipan putih.
- `color-scheme` ikut disesuaikan sehingga kontrol bawaan browser (date/time picker, scrollbar) mengikuti tema.
- **Halaman login bergradasi** di kedua mode: terang *putih → lavender → ungu muda* (`.auth-gradient`), gelap *slate-950 → slate-900 → indigo tua*, ditambah panel branding bergradasi (`.auth-panel`) dan kartu form tembus pandang (`.auth-card`).
- **Sidebar bergradasi** putih → ungu muda pada mode terang (`.sidebar-surface`) dan tetap solid gelap pada mode gelap.

### Navigasi sidebar
- **Desktop**: tombol **ikon chevron ganda** di bagian bawah sidebar (tanpa label teks, hanya tooltip/`aria-label`) untuk *minimize* (ikon saja, lebar 18rem → 5rem) atau *maximize*. Status disimpan di `localStorage` (`absen.sidebar`) sehingga tetap sama setelah pindah halaman, dan konten utama bergeser otomatis dengan animasi.
- **Mobile**: tombol **hamburger** di header membuka drawer sidebar (off-canvas) dengan overlay gelap; drawer menutup saat tombol close diklik, overlay disentuh, tombol `Esc` ditekan, menu dipilih, atau layar diperbesar ke ukuran desktop.
- Saat sidebar di-minimize, setiap menu menampilkan tooltip (`title`) agar tetap mudah dikenali.

### Keamanan sesi & CSRF
- Setiap halaman memuat `<meta name="csrf-token">` dan seluruh form non-GET memakai `@csrf`.
- `resources/js/csrf.js` otomatis:
  - menyisipkan `_token` pada form non-GET yang belum punya token (termasuk form yang dibuat dinamis),
  - menambahkan header `X-CSRF-TOKEN` pada semua request `fetch` dan axios,
  - menyegarkan token lewat `GET /csrf-token` saat halaman dipulihkan dari bfcache atau tab kembali aktif setelah lama idle (penyebab umum **419 Page Expired** pada PWA).
- Bila token tetap kedaluwarsa, pengguna tidak lagi melihat halaman error mentah: request web diarahkan kembali ke halaman sebelumnya dengan pesan *"Sesi atau token keamanan Anda telah berakhir (419). Silakan coba lagi."* dan token baru; request AJAX menerima JSON `419` dengan kode `csrf_token_mismatch`.

## Aturan perhitungan

| Komponen | Rumus |
|---|---|
| Jam kerja | `check_out_at - check_in_at` (menit) |
| Hari masuk | Absensi dihitung bila `check_in_at` dan `check_out_at` sama-sama terisi. **Hari Minggu diperlakukan sama seperti hari kerja lain** (ikut dihitung dan mendapat gaji pokok) |
| Gaji pokok bulanan | `monthly_rate` (jumlah hari diabaikan) |
| Gaji pokok mingguan | `(jumlah hari masuk / 4) × weekly_rate` |
| Gaji pokok harian | `jumlah hari masuk × daily_rate` |
| Lembur | `approved_hours × upah lembur per jam` (hanya untuk pengajuan disetujui) |
| Total | gaji pokok + upah lembur |

Lembur hanya dihitung jika pengajuan pegawai sudah disetujui admin. Admin menentukan jam lembur yang disetujui (`approved_hours`). Rekap gaji selalu memakai jam yang disetujui admin, meskipun sesi diakhiri lebih awal — misalnya disetujui 3 jam lalu diakhiri setelah 1 jam, rekap tetap 3 jam. Jendela absen pulang dan awal sesi lembur terbuka setelah jam kerja normal pegawai (`work_hours_per_day`, default 8 jam) terpenuhi sejak absen masuk — misalnya masuk 07:00 → lembur mulai 15:00. Waktu persetujuan admin (sebelum maupun sesudah jendela terbuka) tidak menggeser awal lembur, dan aturan ini **berlaku sama untuk hari kerja maupun hari Minggu**.

Selama sesi berjalan, halaman **Lembur** pegawai menampilkan hitung mundur sisa waktu dan tombol **Akhiri Lembur**. Sesi berakhir pada waktu paling awal dari: tombol “Akhiri Lembur” ditekan, batas waktu (`approved_hours`) tercapai (otomatis), atau pegawai absen pulang. Durasi sesi dipakai untuk hitung mundur dan bukti proses, sedangkan rekap gaji tetap memakai jam yang disetujui admin.

Admin juga dapat mengatur rentang jam absen masuk dan batas akhir absen pulang (default 23:59) pada halaman **Pengaturan**. Jendela absen pulang terbuka otomatis setelah jam kerja normal masing-masing pegawai terpenuhi sejak absen masuk dan tetap tertutup setelah batas akhir. Absensi yang belum memiliki jam pulang belum dihitung pada rekap gaji.

Contoh: gaji harian Rp 200.000, masuk 5 hari, lembur disetujui 2 jam dengan upah Rp 30.000/jam → (5 × Rp 200.000) + (2 × Rp 30.000) = **Rp 1.060.000**.

## Kebutuhan sistem

- PHP 8.2+ dengan ekstensi `gd`, `fileinfo`, `pdo_mysql`
- Composer 2
- Node.js 20+ dan npm (Baileys 7 membutuhkan Node.js 20+)
- MySQL/MariaDB (default) atau SQLite

## Instalasi

```bash
composer install
npm install

copy .env.example .env      # Linux/macOS: cp .env.example .env
php artisan key:generate

# Sesuaikan kredensial database pada .env, lalu:
php artisan migrate --seed
php artisan storage:link

npm run build
php artisan serve
```

Aset hasil build (`public/build`) **ikut disimpan di repository**, sehingga server hosting tidak wajib menjalankan Node.js/npm. Setelah mengubah CSS/JS, jalankan `npm run build` lalu commit folder tersebut.

Untuk mode pengembangan: `composer run dev` (server, queue, log, dan Vite sekaligus).

### WhatsApp gateway mandiri (Baileys)

Proyek menyediakan gateway WhatsApp sendiri di `server.js` (root proyek) sehingga tidak perlu menghubungi layanan gateway eksternal. Jalankan di terminal terpisah:

```bash
npm install
npm run whatsapp        # atau: node server.js
```

Lalu buka **Admin → WhatsApp** (`/admin/whatsapp`), pindai QR dari HP (WhatsApp → Perangkat tertaut → Tautkan perangkat). Sesi tersimpan di `storage/app/whatsapp/<deviceId>` dan otomatis tersambung kembali saat `server.js` di-restart.

Nilai bawaan Laravel menunjuk ke gateway lokal; dapat diubah lewat `.env` atau halaman **Admin → WhatsApp** (nilai dari halaman admin menang atas `.env`):

```env
WHATSAPP_GATEWAY_URL=http://127.0.0.1:3000
WHATSAPP_DEVICE_ID=absenpegawai
WHATSAPP_GATEWAY_API_KEY=
```

Konfigurasi opsional untuk `server.js`:

| Variable | Default | Keterangan |
|---|---|---|
| `WA_PORT` | `3000` | Port gateway (fallback ke `PORT`) |
| `WA_HOST` | `0.0.0.0` | Alamat bind; gunakan `127.0.0.1` bila hanya diakses dari server yang sama |
| `WA_AUTH_DIR` | `storage/app/whatsapp` | Folder penyimpanan sesi Baileys |
| `WA_API_KEY` | kosong | Bila diisi, endpoint selain `/health` wajib header `X-API-Key` atau `Authorization: Bearer`; samakan dengan `WHATSAPP_GATEWAY_API_KEY` di Laravel |
| `WA_DEVICE_ID` | `absenpegawai` | Device ID bawaan bila payload `/send` tidak menyebutkan |
| `WA_LOG_LEVEL` | `silent` | Level log Baileys (`silent`, `error`, `warn`, `info`, `debug`) |

Endpoint gateway: `GET /health`, `GET /status/{deviceId}`, `GET /qr/{deviceId}`, `POST /send`, `POST /disconnect/{deviceId}`.

**Catatan hosting**: hosting yang hanya mendukung PHP tidak dapat menjalankan `server.js`. Jalankan `node server.js` di VPS/server Node terpisah (atau proses daemon di server yang sama), lalu isi **Base URL** pada halaman **Admin → WhatsApp** dengan alamat yang dapat dijangkau Laravel, misalnya `http://IP-SERVER:3000` atau `https://wa.domainanda.com`. Disarankan mengisi `WA_API_KEY` bila gateway dapat diakses dari jaringan publik.

### Penjadwal pengingat absen pulang (cron)

Pengingat absen pulang 7,5 jam dan 8 jam setelah absen masuk dikirim oleh scheduler Laravel (`attendance:checkout-reminders`, dijadwalkan setiap menit di `routes/console.php`). Tambahkan cron berikut di server produksi agar pengingat berjalan tanpa membuka aplikasi:

```cron
* * * * * cd /home/USER/absenpegawai && php artisan schedule:run >> /dev/null 2>&1
```

Sesuaikan path folder proyek dan path PHP di hosting Anda. Pengingat dikirim lewat WhatsApp ke nomor HP pegawai (kolom **Telepon** pada Data Pegawai; pastikan terisi) dan push FCM ke perangkat Android yang tokennya sudah terdaftar. Untuk menguji manual:

```bash
php artisan attendance:checkout-reminders
```

Di lingkungan pengembangan, `php artisan schedule:work` menjalankan scheduler setiap menit. Tanpa cron/scheduler, notifikasi Android lokal tetap dijadwalkan oleh aplikasi saat dibuka, tetapi pengingat WhatsApp dari server tidak akan terkirim tepat waktu.


### Akun demo (hasil seeder)

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@absen.test` | `password` |
| Pegawai | `budi@absen.test` | `password` |
| Pegawai | `siti@absen.test` | `password` |
| Pegawai | `andi@absen.test` | `password` |

Seeder juga membuat data absensi contoh untuk hari kerja pada bulan berjalan.

## Struktur penting

```
app/
├─ Http/Controllers/
│  ├─ Auth/LoginController.php
│  ├─ Concerns/InteractsWithTables.php    # search + slice data (per_page)
│  ├─ Concerns/ResolvesMonth.php          # filter bulan
│  ├─ Auth/LoginController.php            # login/logout
│  ├─ Auth/PasswordResetController.php    # lupa password via tautan WhatsApp
│  ├─ DashboardController.php             # dashboard pegawai
│  ├─ AttendanceController.php            # absen masuk/pulang + foto
│  ├─ OvertimeRequestController.php       # pengajuan lembur pegawai
│  └─ Admin/                              # dashboard, pegawai, absensi, lembur, gaji, pengaturan
├─ Http/Middleware/EnsureUserHasRole.php  # middleware role:admin / role:pegawai
├─ Models/                                # User, Attendance, OvertimeRequest, SalarySetting, Setting
├─ Services/PayrollService.php            # perhitungan & rekap gaji
├─ Services/WhatsAppGateway.php           # gateway WhatsApp (QR, kirim pesan, status, log pesan)
├─ Services/AdminWhatsAppNotifier.php     # notifikasi lembur/ijin baru ke WhatsApp admin
├─ Models/WhatsAppMessageLog.php          # log pesan keluar (status, error, kirim ulang)
├─ Services/GithubUpdater.php             # update aplikasi dari GitHub
└─ Support/helpers.php                    # rupiah(), duration_label(), decimal_hours()
resources/
├─ css/app.css                            # tema Tailwind v4 (@theme brand + komponen)
├─ js/app.js                              # service worker, install prompt, jam, offline
├─ js/searchable-select.js                # dropdown dengan pencarian
├─ js/sidebar.js                          # minimize/maximize + drawer mobile
├─ js/password-toggle.js                  # tombol lihat/sembunyikan password
├─ js/csrf.js                             # auto token form, header CSRF, refresh bfcache
├─ js/attendance.js                       # kamera, pratinjau, kompresi foto
└─ views/
   ├─ components/data-table.blade.php     # datatable: pencarian, pagination, slice data
   ├─ components/searchable-select.blade.php  # dropdown dengan pencarian
   ├─ components/password-input.blade.php # input password + tombol mata
   ├─ layouts/partials/sidebar.blade.php  # sidebar (dipakai desktop & drawer mobile)
   ├─ vendor/pagination/tailwind.blade.php
   ├─ layouts/ · pegawai/* · admin/*
   ├─ admin/salaries/index.blade.php      # daftar gaji pokok & upah lembur
   ├─ admin/whatsapp/index.blade.php      # QR pairing, uji kirim, pengaturan, log pesan WhatsApp
   ├─ admin/users/                        # CRUD akun administrator
   └─ admin/settings/index.blade.php      # pengaturan, update GitHub, utilitas hosting
public/
├─ manifest.webmanifest                   # manifest PWA
├─ sw.js                                  # service worker (cache aset + halaman offline)
├─ offline.html
└─ icons/                                 # ikon 192/512/maskable/apple-touch
```

## Pengaturan, update GitHub, dan deploy

Buka **Admin → Pengaturan** (`/admin/pengaturan`).

1. **Koneksi GitHub**
   - Repository (`aangwie/absenpegawai`) dan branch (`main`) sudah ditetapkan dan **readonly** — tidak dapat diubah dari halaman.
   - Cukup tempel personal access token `github_pat_...` (fine-grained token dengan izin **Contents: Read**).
   - Token disimpan **terenkripsi** memakai `APP_KEY` pada tabel `settings`, dan tidak pernah ditampilkan kembali di halaman.
   - Tombol **Test Koneksi** memanggil GitHub API dan menampilkan commit terbaru.
2. **Update aplikasi**
   - Mengunduh zipball branch terbaru, mengekstrak, lalu menimpa berkas aplikasi.
   - Berkas/folder yang **tidak** ditimpa: `.git`, `.env`, `node_modules`, `vendor`, `storage`, `public/storage`, `database/database.sqlite`.
   - Opsional setelah update: `composer install --no-dev`, `php artisan migrate --force`, dan `php artisan optimize:clear`.
   - Butuh ekstensi PHP **zip** dan folder aplikasi yang writable (terlihat pada kartu Status Sistem).
3. **Alat hosting** (tanpa perlu akses terminal)
   - **Migrasi database** → `php artisan migrate --force`
   - **Clear cache** → `php artisan optimize:clear`
   - **Symlink storage** → `php artisan storage:link` (dibuat ulang dengan `--force` bila sudah ada)

> Repository akan ditentukan kemudian — selama belum diisi, tombol Test Koneksi dan Update otomatis nonaktif dan halaman menampilkan status "Belum diatur".

## Catatan PWA

- Service worker hanya aktif pada **HTTPS** atau `localhost`. Untuk menguji di HP dalam jaringan lokal, gunakan tunnel HTTPS (mis. `ngrok http 8000`) atau sajikan aplikasi melalui HTTPS.
- Tombol **Install** muncul otomatis di header ketika browser mendukung `beforeinstallprompt` (Chrome/Edge Android). Di iOS gunakan *Share → Add to Home Screen*.
- Halaman aplikasi selalu diambil dari jaringan karena membutuhkan sesi login; hanya aset statis yang di-cache. Saat offline pengguna melihat `offline.html`.
- Ikon dapat dibuat ulang dengan `php scripts/generate-pwa-icons.php` (memerlukan ekstensi GD).

## Aplikasi Android (API untuk Pegawai)

Selain web, pegawai dapat mengakses absensi melalui aplikasi Android (Flutter)
yang berada di folder [`android-app/`](android-app/README.md).

Aplikasi Android juga mendukung **lupa password via WhatsApp** (tombol
*Lupa password?* di layar Login dan *Lupa Password* di tab Profil membuka
halaman web `/lupa-password` di browser), serta **menotifikasi admin lewat
WhatsApp** setiap kali pegawai mengajukan lembur atau ijin — sama seperti
pengajuan dari web.

**Server API produksi:** `https://absensipegawai.medianetkom.net/api`

**Unduh APK:** <https://github.com/aangwie/absenpegawai/releases/latest/download/absen-pegawai.apk>

**Versi:** `V26.12.5` (versionCode `261205`). APK dibangun dengan
`flutter build apk --release --split-per-abi --target-platform android-arm,android-arm64 --obfuscate --split-debug-info=./debug-info`
sehingga ukuran berkas lebih kecil dan nama kelas/fungsi Dart tersamarkan
(melindungi kode dari *reverse-engineering*); hanya dua arsitektur ARM yang
didukung:

| Berkas rilis | Perangkat |
|---|---|
| `absen-pegawai.apk` | arm64-v8a (mayoritas ponsel — gunakan tautan di atas) |
| `absen-pegawai-arm64-v8a.apk` | ponsel 64-bit modern |
| `absen-pegawai-armeabi-v7a.apk` | ponsel 32-bit lama |

Aplikasi mengirim header `X-App-Version-Code` pada setiap permintaan API.
Server menolak aplikasi dengan versionCode di bawah `261205` menggunakan HTTP
426 beserta tautan unduhan APK terbaru, dan aplikasi menampilkan layar wajib
perbarui dengan tombol unduhan `arm64-v8a` serta `armeabi-v7a`. Dashboard admin
dan pegawai juga menampilkan tautan unduhan kedua APK tersebut.

> Repository ini **private** (berisi kredensial Firebase). Tautan APK di atas
> hanya bisa dibuka setelah login ke akun GitHub yang punya akses ke repo.
> Untuk membagikan APK ke pegawai, unduh sekali lalu kirim berkasnya langsung
> (WhatsApp/Google Drive/internal) atau sediakan di server sendiri.

### Menjalankan

```powershell
# Terminal 1 — server Laravel untuk seluruh perangkat di jaringan lokal
php artisan serve --host=0.0.0.0 --port=8000

# Terminal 2 — aplikasi Android
cd android-app
flutter pub get
flutter run
```

- **Produksi**: alamat bawaan sudah `https://absensipegawai.medianetkom.net/api`
  dan **tidak ditampilkan** di layar Login maupun Profil aplikasi.
- **Pengembangan lokal**: tekan lama (long-press) logo Medianet di layar Login
  untuk membuka pengaturan alamat server (mis. `http://10.0.2.2:8000/api`).
- Hanya akun `role = pegawai` yang dapat masuk (admin tetap melalui web).

### Persiapan di server produksi

1. **DNS** — buat record `A` untuk `absensipegawai.medianetkom.net` menuju IP
   hosting (atau `CNAME` bila memakai layanan lain).
2. **`.env` server**:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://absensipegawai.medianetkom.net
   TRUSTED_PROXIES=*
   ```

3. **SSL** — aktifkan sertifikat (Let's Encrypt / AutoSSL cPanel) dan pastikan
   seluruh akses diarahkan ke HTTPS.
4. **Foto absensi** — jalankan `php artisan storage:link` agar URL foto
   `/storage/...` dapat diakses. Tombol **Symlink storage** juga tersedia di
   menu Pengaturan.
5. **Optimasi** — `php artisan migrate --force` lalu `php artisan optimize`.
6. **Uji** — `curl https://absensipegawai.medianetkom.net/up` harus membalas 200,
   dan `POST /api/login` mengembalikan token.

`APP_URL` wajib memakai `https://` karena nilai tersebut menjadi dasar URL foto
absensi pada respons API. Bila `APP_URL` masih `http://`, foto akan diblokir
kebijakan HTTPS perangkat Android.

### Ringkasan endpoint

Autentikasi memakai **Laravel Sanctum bearer token**.

| Method | Endpoint | Keterangan |
|--------|----------|------------|
| `POST` | `/api/login` | Masuk, menerima token |
| `GET` | `/api/me` · `POST` `/api/logout` | Profil · keluar (token dihapus) |
| `GET` | `/api/dashboard` | Ringkasan beranda pegawai |
| `GET` | `/api/attendance/today` | Status absen & kelayakan tombol |
| `POST` | `/api/attendance/check-in` · `/check-out` | Absen masuk/pulang (foto multipart + koordinat lokasi) |
| `GET` | `/api/attendance?month=YYYY-MM` | Riwayat absensi bulanan |
| `GET` | `/api/recap?month=YYYY-MM` | Rekap kerja & upah bulanan |
| `GET/POST` | `/api/overtime` | Daftar & pengajuan lembur |
| `GET/POST` | `/api/leaves` | Daftar & pengajuan ijin/sakit/cuti |
| `DELETE` | `/api/leaves/{id}` | Batalkan pengajuan ijin yang masih pending |
| `DELETE` | `/api/overtime/{id}` | Batalkan pengajuan pending |
| `POST` | `/api/overtime/{id}/finish` · `/progress-photo` | Akhiri sesi · foto bukti proses |

Dokumentasi request/response lengkap ada di [`docs/API.md`](docs/API.md).

### Geotag absensi

Setiap foto absensi/lembur dari aplikasi Android wajib menyertakan titik
lokasi (`latitude`, `longitude`, opsional `accuracy`/`altitude`/`address`).
Aplikasi **mengunci tombol kamera** sampai GPS memberikan koordinat, sehingga
foto tidak bisa dikirim tanpa lokasi. Server menyimpan geotag pada tabel
`geotags` (polimorfik) dan menolak permintaan tanpa koordinat (HTTP 422).

Lokasi dapat dilihat admin pada halaman **Admin → Absensi** (tautan peta) dan
pada tab **Riwayat** di aplikasi Android.

Aplikasi juga **menolak absensi bila lokasi palsu (mock location) aktif**:
diperiksa saat layar kamera dibuka, tepat sebelum kamera dijalankan, dan tepat
sebelum data dikirim (`Position.isMocked`). Bila terdeteksi, muncul peringatan
dan tombol kamera/kirim dinonaktifkan.

### Area absensi (geofence)

Admin dapat membatasi area absensi pada **radius maksimal 30 km** dari titik
pusat kantor (`/admin/pengaturan`):

- Titik pusat ditentukan dengan **klik pada peta** (Leaflet + OpenStreetMap,
  tanpa API key). Marker dapat digeser, dan tersedia tombol **Gunakan lokasi
  saya** serta **Hapus titik**.
- Latitude & longitude **terisi otomatis dan readonly** — tidak bisa diketik
  manual, sehingga koordinat selalu konsisten dengan checkpoint yang dipilih.
- Lingkaran radius langsung tergambar pada peta dan ikut berubah saat radius
  diubah.

Bila geofence aktif:

- Server menolak absen di luar radius (HTTP 422) dengan menyebut jarak aktual.
- Aplikasi Android menerima `geofence` dari `/api/dashboard` & `/api/overtime`,
  menampilkan **jarak ke titik pusat**, dan **mengunci kamera** bila di luar
  radius — sebelum request dikirim.

> Peta membutuhkan koneksi internet untuk memuat tile OpenStreetMap. Untuk
> trafik produksi yang tinggi, pertimbangkan penyedia tile sendiri/berbayar.

### Tanpa informasi gaji di Android

Aplikasi Android **tidak menampilkan** gaji pokok, tarif lembur, skema
penggajian, maupun estimasi upah. Bagian *Pengaturan Gaji* pada layar Profil
dan kartu *Estimasi upah* pada Beranda/Riwayat telah dihapus, dan API juga
tidak mengirim nominal apa pun (`salary_setting`, `base_pay`, `overtime_pay`,
`total_pay`). Penggajian hanya tersedia di panel admin web.

Semua aturan bisnis web (jendela jam absen, aturan hari Minggu, minimal 8 jam
kerja sebelum absen pulang, lembur harus disetujui admin, foto wajib dari
kamera) ditegakkan pada sisi API dengan memakai model & service yang sama,
sehingga data tetap konsisten antara web dan Android.

## Pengujian

```bash
php artisan test
```

Test berjalan di SQLite in-memory (lihat `phpunit.xml`) dan mencakup autentikasi & otorisasi role, absen dengan foto, aturan hari Minggu, perhitungan lembur, persetujuan lembur, pengaturan gaji (bulanan/per 8 jam/per jam), rekap gaji, pencarian + slice data pada setiap tabel, dropdown pencarian, serta pengaturan aplikasi (token terenkripsi, update GitHub, dan 3 tombol utilitas hosting).
