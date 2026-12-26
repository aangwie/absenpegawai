# Aplikasi Android — Absen Client

Aplikasi Flutter untuk pegawai melakukan absensi harian (foto kamera) dan
mengelola pengajuan lembur. Semua data diambil dari API Laravel pada proyek
induk (`../`).

**Server API produksi:** `https://absensipegawai.medianetkom.net/api`

**Unduh APK terbaru:** <https://github.com/aangwie/absenpegawai/releases/latest/download/absen-pegawai.apk>

> Repository **private** (menyimpan kredensial Firebase), sehingga tautan APK
> perlu login GitHub. Bagikan berkas APK-nya langsung ke pegawai.

## Fitur

| Layar | Fungsi |
|-------|--------|
| Login | Masuk dengan email & password pegawai (alamat server tersembunyi), plus tombol **Lupa password?** yang membuka halaman web reset (tautan dikirim ke WhatsApp) |
| Beranda | Status absen hari ini, tombol **Absen Masuk** / **Absen Pulang** (kamera + lokasi), rekap bulan berjalan (hari masuk, jam kerja, lembur, **jumlah ijin**), riwayat 6 hari terakhir |
| Kamera (geotag) | Mendeteksi GPS lebih dulu, menampilkan alamat/koordinat/akurasi, dan menstempel lokasi pada foto. **Tombol kamera terkunci bila lokasi belum didapat, lokasi palsu (mock location) terdeteksi, atau berada di luar radius area absensi** |
| Riwayat | Daftar absensi per bulan + rekap kehadiran (hari masuk, jam kerja, lembur) + lokasi absen (bisa diketuk untuk buka peta) |
| Lembur | Ajukan lembur, batalkan pengajuan pending, lihat sisa waktu & progres sesi lembur (mulai dihitung setelah jam pulang, berakhir otomatis saat batas waktu, tombol Akhiri Lembur, atau absen pulang; rekap selalu memakai jam yang disetujui admin meski diakhiri lebih awal), ambil foto bukti proses ber-geotag, akhiri sesi lembur dengan foto bukti. Setiap pengajuan **menotifikasi admin lewat WhatsApp** |
| Ijin | Ajukan ijin/sakit/cuti (rentang tanggal + keterangan), pantau status, batalkan pengajuan pending. Setiap pengajuan **menotifikasi admin lewat WhatsApp** |
| Profil | Data kepegawaian, versi aplikasi, **aktifkan notifikasi**, **Lupa Password** (reset via WhatsApp), keluar (**tanpa** informasi gaji/upah) |

## Ikon & splash

Ikon launcher, ikon bulat, logo splash, dan logo di dalam aplikasi memakai
**huruf M putih di atas latar merah gelap** (`#B91C1C → #7F1D1D`).

Aset gambar dibuat ulang dengan (memerlukan ekstensi PHP **GD**):

```powershell
php scripts/generate-android-icons.php
```

Skrip tersebut menulis `ic_launcher.png`, `ic_launcher_round.png`
(`android/app/src/main/res/mipmap-*`) dan `splash_logo.png`
(`android/app/src/main/res/drawable-*`). Warna latar splash diatur di
`res/drawable/launch_background.xml` & `res/drawable-v21/launch_background.xml`,
sedangkan logo dalam aplikasi memakai `AppTheme.crimsonGradient`
(`lib/core/app_theme.dart`) melalui widget `MedianetLogo`.

## Menjalankan

```powershell
cd android-app
flutter pub get
flutter run
```

### Alamat API

Alamat bawaan aplikasi adalah server produksi dan **tidak ditampilkan** ke
pegawai (tidak ada di layar Login maupun Profil):

```
https://absensipegawai.medianetkom.net/api
```

**Pengembang** dapat mengganti alamat server lewat pintasan tersembunyi:
**tekan lama (long-press) logo Medianet** di layar Login. Nilai disimpan di
perangkat. Alternatifnya, ubah konstanta `AppConfig.defaultBaseUrl` pada
`lib/core/app_config.dart` lalu build ulang.

- **Emulator Android**: `http://10.0.2.2:8000/api` (`10.0.2.2` = localhost komputer host)
- **Perangkat fisik**: `http://IP-LAN-KOMPUTER:8000/api`, contoh `http://192.168.1.10:8000/api`

Jalankan server Laravel agar dapat diakses perangkat lain:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

Aplikasi hanya mengizinkan **HTTPS** untuk produksi. HTTP biasa dibatasi pada
alamat pengembangan (`10.0.2.2`, `localhost`, `127.0.0.1`) melalui
`android/app/src/main/res/xml/network_security_config.xml`.

## Akun demo

Setelah `php artisan migrate --seed` pada proyek Laravel:

| Email | Password |
|-------|----------|
| `budi@absen.test` | `password` |
| `siti@absen.test` | `password` |
| `andi@absen.test` | `password` |

Akun admin tidak dapat masuk dari aplikasi Android (hanya website).

## Struktur

```
lib/
├── main.dart                    # bootstrap: locale id_ID, sesi, runApp
├── app.dart                     # MaterialApp, AppScope (state), AuthGate
├── core/
│   ├── app_config.dart          # base URL bawaan
│   ├── app_state.dart           # state auth + pembuatan service
│   ├── absen_service.dart       # semua pemanggilan endpoint API
│   ├── api_client.dart          # HTTP + multipart upload + Bearer token
│   ├── api_exception.dart       # pesan error & error validasi per field
│   ├── camera_service.dart      # image_picker (kamera saja)
│   ├── format.dart              # rupiah(), durationLabel(), timeLabel()
│   └── session_store.dart       # token di SharedPreferences
├── models/                      # User, Attendance, OvertimeRequest, Recap, DashboardData
├── screens/                     # login, home_shell, dashboard, history, overtime, profile
└── widgets/common.dart          # StatCard, ErrorRetry, EmptyState, showMessage
```

## Catatan dependensi

Flutter 3.47+ memindahkan widget Material & Cupertino keluar dari SDK, sehingga
`package:flutter/material.dart` sudah *deprecated*. Proyek ini memakai paket
resmi penggantinya:

- `material_ui` — widget Material (diimpor sebagai
  `package:material_ui/material_ui.dart`)
- `cupertino_ui` — `GlobalCupertinoLocalizations`
- `flutter_localizations` — tetap dipakai untuk `GlobalWidgetsLocalizations`

## Catatan izin Android

`AndroidManifest.xml` memuat:

- `android.permission.INTERNET`
- `android.permission.CAMERA`
- `android.permission.ACCESS_FINE_LOCATION` & `ACCESS_COARSE_LOCATION`
- `android:networkSecurityConfig="@xml/network_security_config"` — produksi
  wajib HTTPS; cleartext hanya diizinkan untuk `10.0.2.2`, `localhost`, dan
  `127.0.0.1` agar emulator tetap bisa diuji.

## Notifikasi

Aplikasi menampilkan notifikasi **lokal** dan menerima **push FCM** dari server:

| Notifikasi | Kapan |
|---|---|
| **Waktunya absen masuk** | Setiap hari pada jam mulai absen masuk (mis. 06:00) |
| **30 menit lagi waktunya absen pulang** | 7,5 jam setelah absen masuk (30 menit sebelum jam kerja normal selesai) — dijadwalkan lokal dan dikirim server lewat FCM + WhatsApp |
| **Waktunya absen pulang** | 8 jam setelah absen masuk bila pegawai belum absen pulang — dijadwalkan lokal dan dikirim server lewat FCM + WhatsApp |
| **Pengajuan Lembur/Ijin disetujui / ditolak** | Saat aplikasi menyegarkan data (lokal) dan lewat push FCM dari server |
| **Push pengingat absen pulang** | Dikirim server lewat FCM (channel `attendance_reminder`) saat aplikasi tertutup maupun aktif |

Cara kerja:

1. `NotificationService` menyiapkan channel Android (`attendance_reminder`,
   `approval_status`), zona waktu perangkat (`flutter_timezone` + `timezone`),
   lalu meminta izin **POST_NOTIFICATIONS** (Android 13+).
2. Pengingat dijadwalkan ulang setiap aplikasi dibuka/di-resume memakai jadwal
   terbaru dari `/api/dashboard` (jam absen dan jam kerja bisa diubah admin).
   Pengingat absen pulang dihitung dari `check_in_at + work_hours_per_day`:
   30 menit sebelumnya dan tepat saat jam kerja selesai.
3. `ApprovalWatcher` menyimpan status terakhir tiap pengajuan di perangkat
   (`approval_seen.<jenis>.<id>`). Notifikasi hanya muncul **sekali** saat
   status berubah, sehingga tidak ada notifikasi berulang.
4. Saat logout, semua pengingat dibatalkan dan status tersimpan dibersihkan.
5. Izin notifikasi juga bisa diminta manual dari **Profil → Notifikasi**.

> Server mengirim pengingat absen pulang lewat **FCM** dan **WhatsApp**
> berdasarkan jadwal cron (`php artisan attendance:checkout-reminders`).
> Notifikasi lokal Android tetap menjadi cadangan agar pengingat tetap muncul
> walau aplikasi ditutup atau push belum diterima. Pengingat "Waktunya absen
> pulang" dari server hanya dikirim bila pegawai belum absen pulang.

## Notifikasi push (FCM)

Notifikasi **push real-time** aktif bila kredensial Firebase dipasang. Tanpa
kredensial, aplikasi **tetap dapat dibangun dan berjalan** (FCM otomatis
nonaktif) — plugin `google-services` hanya diterapkan bila
`android/app/google-services.json` ada.

### 1. Siapkan proyek Firebase

1. Buka <https://console.firebase.google.com> → **Add project**.
2. Tambahkan aplikasi Android dengan package name **`com.medianetkom.net`**
   (harus sama dengan `applicationId` pada `android/app/build.gradle.kts`).

3. Unduh **`google-services.json`** → letakkan di `android-app/android/app/google-services.json`.
4. Buka **Project settings → Service accounts → Generate new private key** →
   simpan sebagai `service-account.json` (untuk Laravel).

### 2. Pasang kredensial server (Laravel)

Letakkan berkas service account di:

```
storage/app/firebase/service-account.json
```

atau atur path-nya pada `.env`:

```env
FIREBASE_CREDENTIALS=/path/absolut/service-account.json
```

Cek status: **Admin → Pengaturan → Status sistem → Firebase FCM** harus
menampilkan **Aktif**. Uji kirim:

```bash
php artisan fcm:test budi@absen.test
```

### 3. Build ulang APK

```powershell
cd android-app
flutter clean
flutter pub get
flutter build apk --release --split-per-abi --target-platform android-arm,android-arm64 --obfuscate --split-debug-info=./debug-info
```

`--split-per-abi` menghasilkan **satu APK per arsitektur CPU** sehingga ukuran
berkas jauh lebih kecil daripada APK universal. Hanya dua arsitektur ARM yang
didukung (tanpa x86_64):

| Berkas (di `build/app/outputs/flutter-apk/`) | Perangkat |
|---|---|
| `app-arm64-v8a-release.apk` | Ponsel 64-bit modern (mayoritas — pakai ini) |
| `app-armeabi-v7a-release.apk` | Ponsel 32-bit lama |

Tanpa `--split-per-abi`, Flutter menghasilkan satu `app-release.apk` universal
yang ukurannya jauh lebih besar.

`--obfuscate --split-debug-info=./debug-info` menyamarkan **nama kelas & fungsi**
Dart di dalam APK (melindungi kode dari *reverse-engineering*) dan menyimpan
tabel simbol ke `android-app/debug-info/` (di-*ignore* git, diunggah sebagai
artifact CI). Simpan folder tersebut untuk membaca stack trace APK release:

```powershell
flutter symbolize -i crash.txt -d debug-info/app.android-arm64.symbols
```

Setelah `google-services.json` ada, plugin Firebase otomatis aktif saat build.

### 4. Verifikasi & diagnosa

```bash
# Cek apakah kredensial server terbaca
php artisan fcm:test budi@absen.test

# Lihat perangkat yang sudah terdaftar
php artisan fcm:devices
php artisan fcm:devices budi@absen.test
```

**Jika muncul "Pegawai belum memiliki token perangkat"**, artinya APK di HP
belum berhasil mendaftarkan token (token dikirim oleh **aplikasi**, bukan
server). Periksa berurutan:

1. **APK di HP sudah versi terbaru?** APK lama tidak mengirim token. Uninstall
   lalu install APK terbaru (package berubah menjadi `com.medianetkom.net`).
2. **Sudah login ulang** setelah install APK baru?
3. Buka aplikasi → tab **Profil** → kartu **Notifikasi Push**:
   - **Aktif** → token sudah terkirim; jalankan `php artisan fcm:test` lagi.
   - **Gagal terdaftar** → pesan error ditampilkan di bawahnya (jaringan/server).
   - **Tidak tersedia** → Google Play Services nonaktif atau tanpa internet.
   - Tekan **Daftar Ulang** untuk mengirim ulang token.
4. Pastikan HP punya internet dan **Google Play Services** aktif (emulator
   tanpa Play Store tidak bisa menerima FCM).
5. Cek tabel: `php artisan fcm:devices` — bila tetap kosong, lihat
   `storage/logs/laravel.log` pada server.

> Token yang ditolak Google (mis. aplikasi sudah dicopot) otomatis dihapus dari
> tabel `device_tokens`, lalu pegawai tinggal membuka aplikasi untuk mendaftar
> ulang.

**Kesalahan umum di manifest.** `firebase_messaging` 17.x membutuhkan
meta-data berikut pada `<application>` di `AndroidManifest.xml`. Tanpa ini,
pengambilan token gagal dengan
`java.lang.IllegalStateException: API disabled`:

```xml
<meta-data
    android:name="firebase_messaging_installation_id_enabled"
    android:value="true" />
```

Meta-data tersebut dijaga oleh `test/android_manifest_test.dart`.

### Cara kerja

| Bagian | Perilaku |
|---|---|
| Android | `FcmService` mendaftarkan token perangkat ke `POST /api/device-token`; token diperbarui otomatis (`onRegistered`) |
| Laravel | `FcmService` mengirim **FCM HTTP v1** memakai service account (OAuth2 JWT via `openssl`) |
| Pemicu | Admin menyetujui/menolak **lembur** atau **ijin**, serta scheduler mengirim **pengingat absen pulang** 7,5 jam & 8 jam setelah absen masuk |
| Aplikasi tertutup | Notifikasi tampil dari sistem (FCM `notification` + channel `approval_status` / `attendance_reminder`) |
| Aplikasi aktif | `onMessage` menampilkan notifikasi lokal sesuai jenis pesan |
| Logout | Token perangkat dihapus dari server (`DELETE /api/device-token`) |
| Token kedaluwarsa | Server menghapus token yang ditolak FCM (`UNREGISTERED`) |

> Pengingat **jam absen masuk** dan pengingat absen pulang juga dijadwalkan
> lokal di perangkat dan otomatis disesuaikan dengan jadwal terbaru dari
> server. Khusus pengingat absen pulang, server mengirim **FCM + WhatsApp**
> pada waktu yang sama (payload `data.type = attendance_reminder`,
> `data.stage = 30_minutes | due`, `data.channel = attendance_reminder`).


## Lupa password (via WhatsApp)

Reset password **tidak memakai email**. Alurnya:

1. Di layar **Login** tekan **Lupa password?** (atau **Profil → Lupa Password**).
2. Aplikasi membuka halaman web `…/lupa-password` pada server yang sedang
   dipakai (alamat API tanpa segmen `/api`) lewat browser.
3. Pegawai mengisi email, lalu server mengirim **tautan pembuatan password baru
   ke nomor WhatsApp** pegawai (berlaku 60 menit, sekali pakai).
4. Tautan dibuka di browser → isi password baru → masuk lagi di aplikasi.

Nomor WhatsApp yang dipakai adalah kolom **Telepon** pada data pegawai (diisi
admin lewat panel web). Bila nomor belum diisi, layar Profil menampilkan
peringatan dan tautan reset tidak akan terkirim — hubungi admin.

URL diturunkan oleh `AppConfig.forgotPasswordUrl()` (`lib/core/app_config.dart`)
sehingga tetap benar walau base URL diubah lewat pintasan pengembang, dan
diuji pada `test/app_config_test.dart`.

## Notifikasi pengajuan ke admin

Setiap pengajuan **lembur** atau **ijin/sakit/cuti** dari aplikasi
(`POST /api/overtime`, `POST /api/leaves`) mengirim pesan WhatsApp ke nomor
penerima admin, sama seperti pengajuan dari web. Setelah pengajuan terkirim,
aplikasi menampilkan konfirmasi *“Admin sudah diberi tahu lewat WhatsApp.”*

Notifikasi hanya terkirim bila admin sudah mengisi **dua nomor berbeda**
(pengirim & penerima) pada menu **User** di panel web. Bila nomor belum diatur
atau gateway gagal dihubungi, pengajuan tetap tersimpan dan API tetap
mengembalikan sukses.

## Tanpa informasi gaji

Aplikasi Android **tidak menampilkan** gaji pokok, tarif lembur, skema
penggajian, maupun estimasi upah:

- Layar **Profil** hanya berisi data kepegawaian (kode, jabatan, telepon,
  tanggal bergabung), pengaturan notifikasi, dan versi aplikasi.
- Layar **Beranda** menampilkan rekap kehadiran (hari masuk, jam kerja,
  lembur) tanpa nominal.
- Layar **Riwayat** menampilkan rekap kehadiran bulanan tanpa total upah.
- API juga tidak mengirim data tersebut: `GET /api/me` tidak menyertakan
  `salary_setting`, `/api/dashboard` & `/api/recap` tidak menyertakan
  `base_pay`/`overtime_pay`/`total_pay`. Penggajian hanya ada di panel admin web.

## Geotag foto absensi

Setiap foto absensi/lembur wajib menyertakan titik lokasi:

1. `LocationService` memeriksa GPS aktif dan izin lokasi (`geolocator`).
2. Bila GPS mati atau izin ditolak, layar menampilkan panduan + tombol
   **Coba Lagi** / **Buka Pengaturan**, dan **tombol kamera dinonaktifkan**.
3. Setelah koordinat didapat, alamat di-resolve via `geocoding` (opsional;
   bila gagal cukup koordinat).
4. Foto diberi stempel lokasi pada pratinjau, lalu `latitude`, `longitude`,
   `accuracy`, `altitude`, `address`, `captured_at` dikirim ke Laravel.

> Uji di emulator: set lokasi lewat **Extended controls → Location**, lalu
> kirim koordinat. Tanpa lokasi, tombol "Ambil Foto" tetap terkunci.

## Area absensi (geofence)

Bila admin mengaktifkan geofence (radius maks 30 km dari titik pusat kantor):

- `GET /api/dashboard` dan `GET /api/overtime` mengirim objek `geofence`
  (`enabled`, `latitude`, `longitude`, `radius_meters`, `radius_label`).
- `CaptureScreen` menghitung jarak (Haversine) dan menampilkan
  "`1,25 km` dari titik pusat (radius `30 km`)".
- Bila di luar radius, kamera **terkunci** dan muncul panel
  **"Di luar area absensi"** — request tidak dikirim ke server.

## Blokir lokasi palsu (mock location)

Absensi **ditolak** bila perangkat memakai lokasi palsu. Pemeriksaan memakai
`Position.isMocked` dari `geolocator` (Android: `Location.isMock()` pada API 31+
atau `isFromMockProvider()` pada API 18+).

Pemeriksaan dilakukan **tiga kali** agar tidak bisa diakali:

| Kapan | Perilaku |
|---|---|
| Saat layar kamera dibuka | Lokasi palsu → panel merah "Lokasi palsu terdeteksi", tombol kamera terkunci |
| Tepat sebelum kamera dibuka | Verifikasi ulang; bila palsu, kamera tidak dijalankan |
| Tepat sebelum data dikirim ("Gunakan Foto") | Verifikasi ulang; bila palsu, pengiriman dibatalkan |

Panel peringatan menampilkan langkah mematikan lokasi palsu
(**Pengaturan → Opsi Pengembang → "Select mock location app" → None**) beserta
tombol **Coba Lagi** dan **Buka Pengaturan**.

Logika validasi dipisah ke `LocationService.fromPosition()` sehingga dapat
diuji tanpa platform channel — lihat `test/location_service_test.dart`.

Foto absensi wajib diambil langsung dari kamera (bukan galeri) sesuai aturan
validasi `App\Rules\AttendancePhoto` di Laravel: JPG/PNG/WEBP, maksimal 5 MB.

Dokumentasi lengkap endpoint API ada di [`../docs/API.md`](../docs/API.md).
