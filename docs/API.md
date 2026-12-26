# API Absen Pegawai (untuk aplikasi Android)

Semua endpoint berada di bawah prefiks `/api` dan mengembalikan JSON.
Autentikasi memakai **Laravel Sanctum bearer token**.

## Autentikasi

```http
POST /api/login
Content-Type: application/json

{
  "email": "budi@absen.test",
  "password": "password",
  "device_name": "Android Pixel 7"
}
```

Respons:

```json
{
  "message": "Berhasil masuk.",
  "token": "1|xxxxxxxxxxxxxxxx",
  "token_type": "Bearer",
  "user": { "id": 2, "name": "Budi Santoso", "role": "pegawai", "...": "..." }
}
```

> Hanya akun dengan `role = pegawai` dan `is_active = true` yang dapat masuk.
> Endpoint login dibatasi `throttle:10,1`.

Kirim token pada setiap permintaan berikutnya:

```http
Authorization: Bearer 1|xxxxxxxxxxxxxxxx
Accept: application/json
```

| Method | Endpoint | Keterangan |
|--------|----------|------------|
| `POST` | `/api/login` | Masuk & terbitkan token |
| `GET` | `/api/me` | Profil pegawai (tanpa data gaji) |
| `POST` | `/api/logout` | Hapus token perangkat |
| `GET` | `/api/dashboard` | Ringkasan beranda (status hari ini, 6 hari terakhir, rekap bulan + jumlah ijin) |
| `GET` | `/api/attendance?month=YYYY-MM` | Daftar absensi bulanan + ringkasan |
| `GET` | `/api/attendance/today` | Status hari ini & kelayakan tombol absen |
| `POST` | `/api/attendance/check-in` | Absen masuk (`multipart/form-data`, field `photo`) |
| `POST` | `/api/attendance/check-out` | Absen pulang (`photo`, opsional `note`) |
| `GET` | `/api/recap?month=YYYY-MM` | Rekap kerja & upah bulanan |
| `GET` | `/api/overtime` | Daftar pengajuan + sesi aktif |
| `POST` | `/api/overtime` | Ajukan lembur (`requested_date`, `reason`) |
| `DELETE` | `/api/overtime/{id}` | Batalkan pengajuan yang masih pending |
| `POST` | `/api/overtime/{id}/finish` | Akhiri sesi lembur (`multipart`, `photo`) |
| `POST` | `/api/overtime/{id}/progress-photo` | Foto bukti proses (`multipart`, `progress_photo`) |
`GET` | `/api/leaves` | Daftar pengajuan ijin/sakit/cuti + jumlah menunggu |
`POST` | `/api/leaves` | Ajukan ijin (`type`, `start_date`, `end_date`, `reason`) |
`DELETE` | `/api/leaves/{id}` | Batalkan pengajuan yang masih pending |
`POST` | `/api/device-token` | Daftarkan token FCM perangkat (`token`, opsional `device_name`) |
`DELETE` | `/api/device-token` | Hapus token FCM perangkat saat logout (`token`) |

## Aturan bisnis yang ditegakkan server

- **Absen masuk** hanya dalam jendela jam masuk (bawaan `06:00 – 09:00`,
  diatur admin di menu Pengaturan). **Hari Minggu kini tetap bisa absen**
  tanpa perlu pengajuan lembur.
- **Absen pulang** hanya setelah `jam masuk + work_hours_per_day` **dan**
  masih sebelum batas akhir jam pulang (bawaan `23:59`). Pegawai menerima
  pengingat **WhatsApp + push Android** 30 menit sebelum jam kerja selesai dan
  saat jam kerja selesai bila belum absen pulang.
- **Foto** wajib dikirim sebagai file (JPG/PNG/WEBP, maks 5 MB).
- **Lokasi (geotag) wajib** pada setiap foto absensi & foto lembur. Server
  menolak (422) bila `latitude`/`longitude` tidak dikirim. Aplikasi Android
  mengunci tombol kamera sampai GPS mengembalikan koordinat.
- **Area absensi (geofence)** — bila diaktifkan admin (radius maks 30 km),
  server menolak absensi di luar radius (HTTP 422). Respons `/api/dashboard`
  & `/api/overtime` menyertakan objek `geofence`.
- **Lembur** hanya dihitung jika pengajuan disetujui admin. Lembur mulai
  dihitung setelah jam pulang yang ditetapkan (setelah `work_hours_per_day`
  jam sejak absen masuk, misalnya masuk 07:00 → mulai 15:00), berakhir saat
  batas waktu (`approved_hours`), tombol "Akhiri Lembur", atau absen pulang.
  Rekap lembur (`overtime_minutes`, `paid_minutes`) selalu memakai jam yang
  disetujui admin meskipun sesi diakhiri lebih awal.
  Status sesi: `inactive`, `waiting`, `running`, `ended`, `expired`.
- Absen pulang otomatis mengakhiri sesi lembur hari itu.
- **Ijin/sakit/cuti** diajukan pegawai dan harus disetujui admin. Pengajuan
  yang masih pending atau sudah disetujui tidak boleh tumpang tindih tanggal.
  Hari yang disetujui ditandai ijin pada dashboard & rekap.
- **Notifikasi admin** — pengajuan lembur/izin dari aplikasi Android maupun web
  mengirim pesan **WhatsApp** ke nomor penerima admin (lihat menu *User* pada
  panel web). Bila nomor admin belum diatur atau gateway gagal, pengajuan tetap
  tersimpan dan API tetap merespons sukses.

## Endpoint ijin (leaves)

```http
POST /api/leaves
Authorization: Bearer <token>
Content-Type: application/json

{
  "type": "izin",
  "start_date": "2026-11-30",
  "end_date": "2026-12-01",
  "reason": "Keperluan keluarga di luar kota"
}
```

`type` yang diterima: `izin`, `sakit`, `cuti`.

Respons `GET /api/leaves`:

```json
{
  "types": [{ "value": "izin", "label": "Ijin" }],
  "pending_count": 1,
  "approved_days": 2,
  "data": [
    {
      "id": 12,
      "type": "izin",
      "type_label": "Ijin",
      "start_date": "2026-11-30",
      "end_date": "2026-12-01",
      "period_label": "30 November – 1 Desember 2026",
      "days": 2,
      "reason": "Keperluan keluarga di luar kota",
      "status": "pending",
      "status_label": "Menunggu",
      "admin_note": null,
      "can_cancel": true
    }
  ]
}
```

## Field lokasi (geotag)

Dikirim sebagai bagian `multipart/form-data` bersama foto:

| Field | Wajib | Keterangan |
|-------|-------|------------|
| `latitude` | ✅ | -90 … 90 |
| `longitude` | ✅ | -180 … 180 |
| `accuracy` | — | akurasi GPS dalam meter |
| `altitude` | — | ketinggian (meter) |
| `address` | — | alamat hasil reverse-geocode (maks 255) |
| `captured_at` | — | ISO-8601 waktu titik diambil (default: sekarang) |

Geotag disimpan pada tabel `geotags` (polimorfik) dengan `kind`:
`check_in`, `check_out`, `overtime_finish`, `overtime_progress`.

Respons absensi menyertakan lokasi tersebut:

```json
{
  "attendance": {
    "check_in_time": "08:05",
    "check_in_photo_url": "https://.../storage/attendance/2026/11/xxx.jpg",
    "check_in_location": {
      "latitude": -6.2,
      "longitude": 106.8166667,
      "accuracy": 12.5,
      "accuracy_label": "±13 m",
      "address": "Jl. Medan Merdeka Barat, Jakarta Pusat",
      "coordinate_label": "-6.2000000, 106.8166667",
      "maps_url": "https://www.google.com/maps?q=-6.2,106.8166667",
      "captured_at": "2026-11-29T01:05:00+00:00"
    },
    "check_out_location": null
  }
}
```

Halaman **Admin → Absensi** menampilkan tautan peta untuk setiap geotag.

## Notifikasi push (FCM)

Token perangkat didaftarkan aplikasi Android setelah login:

```http
POST /api/device-token
Authorization: Bearer <token>

{ "token": "<fcm-token>", "device_name": "android" }
```

Saat admin menyetujui/menolak pengajuan **lembur** atau **ijin**, server
mengirim push ke seluruh perangkat pegawai (FCM HTTP v1). Payload memuat
`data.type` (`overtime`/`leave`), `data.id`, `data.status`, dan
`data.channel` (`approval_status`).

Server juga mengirim push pengingat absen pulang lewat scheduler
(`php artisan attendance:checkout-reminders` setiap menit via
`php artisan schedule:run`):

- **7,5 jam setelah absen masuk** (default `work_hours_per_day` 8 jam minus 30
  menit): judul *"30 menit lagi waktunya absen pulang"* dengan
  `data.type = attendance_reminder`, `data.stage = 30_minutes`,
  `data.channel = attendance_reminder`.
- **8 jam setelah absen masuk** bila belum absen pulang: judul *"Waktunya
  absen pulang"* dengan `data.stage = due`.
- Pada saat yang sama server mengirim pesan **WhatsApp** ke nomor HP pegawai
  (kolom `phone`). Bila nomor kosong, push tetap dikirim. Masing-masing tahap
  hanya dikirim sekali per absensi dan tercatat di log WhatsApp admin.

Bila kredensial Firebase belum dipasang, pengiriman push otomatis dilewati
tanpa mengganggu proses absensi maupun pengiriman WhatsApp.


## Kode status

| Status | Arti |
|--------|------|
| `200/201` | Berhasil |
| `401` | Token tidak ada / kedaluwarsa → kembali ke layar login |
| `403` | Bukan pegawai atau akun nonaktif |
| `422` | Validasi gagal — `errors` berisi pesan per field |
| `429` | Terlalu banyak percobaan login |

Contoh respons validasi:

```json
{
  "message": "Absen pulang baru bisa dilakukan pukul 16:00 (2 jam 15 mnt lagi).",
  "errors": {
    "photo": ["Absen pulang baru bisa dilakukan pukul 16:00 (2 jam 15 mnt lagi)."]
  }
}
```

## Uji cepat dengan cURL

```bash
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"budi@absen.test","password":"password","device_name":"curl"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN), true)["token"];')

curl -s http://127.0.0.1:8000/api/dashboard -H "Authorization: Bearer $TOKEN"

# Absen masuk: foto + koordinat lokasi wajib
curl -s -X POST http://127.0.0.1:8000/api/attendance/check-in \
  -H "Authorization: Bearer $TOKEN" \
  -F "photo=@foto.jpg" \
  -F "latitude=-6.2000000" \
  -F "longitude=106.8166667" \
  -F "accuracy=12.5" \
  -F "address=Jl. Medan Merdeka Barat, Jakarta Pusat"
```
