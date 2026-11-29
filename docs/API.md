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
| `GET` | `/api/me` | Profil + pengaturan gaji |
| `POST` | `/api/logout` | Hapus token perangkat |
| `GET` | `/api/dashboard` | Ringkasan beranda (status hari ini, 6 hari terakhir, rekap bulan) |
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

## Aturan bisnis yang ditegakkan server

- **Absen masuk** hanya dalam jendela jam masuk (bawaan `06:00 – 09:00`,
  diatur admin di menu Pengaturan). Hari Minggu butuh pengajuan lembur yang
  disetujui.
- **Absen pulang** hanya setelah `jam masuk + work_hours_per_day` **dan**
  berada dalam jendela jam pulang (bawaan `16:00 – 23:59`).
- **Foto** wajib dikirim sebagai file (JPG/PNG/WEBP, maks 5 MB).
- **Lembur** hanya dibayar jika pengajuan disetujui admin; durasi mengikuti
  sesi sebenarnya (absen masuk, batas jam kerja, tombol "Akhiri Lembur", atau
  absen pulang).
- Absen pulang otomatis mengakhiri sesi lembur hari itu.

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
curl -s -X POST http://127.0.0.1:8000/api/attendance/check-in \
  -H "Authorization: Bearer $TOKEN" -F "photo=@foto.jpg"
```
