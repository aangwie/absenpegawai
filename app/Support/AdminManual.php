<?php

namespace App\Support;

/**
 * Konten halaman Dokumentasi (manual book) panel admin.
 *
 * Isi tiap menu disusun dari perilaku aplikasi yang sebenarnya:
 * - daftar menu mengikuti navigasi sidebar admin & portal pegawai,
 * - fungsi menu mengikuti aksi pada controller dan tampilan masing-masing,
 * - korelasi menjelaskan alur data yang menghubungkan antar menu.
 */
class AdminManual
{
    /**
     * Kelompok menu beserta dokumentasinya.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function groups(): array
    {
        return [
            'Panel Admin' => [
                [
                    'slug' => 'dashboard',
                    'label' => 'Dashboard',
                    'icon' => 'home',
                    'tone' => 'card-soft-indigo',
                    'route' => 'admin.dashboard',
                    'summary' => 'Ringkasan kondisi hari ini: jumlah pegawai aktif, kehadiran, pengajuan lembur yang menunggu persetujuan, dan total gaji bulan berjalan.',
                    'functions' => [
                        ['title' => 'Statistik ringkas', 'description' => 'Menampilkan jumlah pegawai aktif, pegawai yang sudah absen masuk hari ini, pengajuan lembur yang menunggu persetujuan, serta total gaji bulan ini (gaji pokok + upah lembur).'],
                        ['title' => 'Pengajuan lembur menunggu', 'description' => 'Kartu menampilkan 5 pengajuan terbaru yang bisa langsung disetujui atau ditolak. Tombol Lihat semua membuka modal DataTables berisi seluruh pengajuan menunggu dengan pencarian, pengurutan, dan paginasi.'],
                        ['title' => 'Absensi terbaru, unduhan Android & akses cepat', 'description' => 'Ketiga kartu disusun rapi dalam satu baris pada layar lebar dan tersusun vertikal di ponsel. Tersedia daftar hadir terbaru, unduhan APK Android arm64-v8a/armeabi-v7a, serta pintasan menu admin.'],
                        ['title' => 'Balon notifikasi menu', 'description' => 'Menu Persetujuan Lembur dan Persetujuan Ijin menampilkan balon jumlah pengajuan yang masih menunggu persetujuan.'],
                        ['title' => 'Tombol Tambah Pegawai & Rekap Gaji', 'description' => 'Dua tombol di kanan atas untuk menambah pegawai baru atau membuka rekap gaji bulan berjalan.'],
                    ],
                    'notes' => [
                        'Angka pada kartu dan balon notifikasi mengikuti data terbaru; muat ulang halaman setelah menyetujui lembur atau menambah pegawai.',
                        'Jam lembur wajib diisi saat menyetujui pengajuan, baik dari kartu dashboard maupun dari modal, dan menjadi acuan rekap lembur.',
                    ],
                    'related' => [
                        ['slug' => 'pegawai', 'label' => 'Data Pegawai', 'description' => 'Jumlah pegawai aktif dihitung dari akun pegawai berstatus aktif di menu ini.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Angka hadir hari ini berasal dari catatan absen masuk hari ini.'],
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Kartu pengajuan lembur menampilkan jumlah pengajuan berstatus Menunggu.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Total gaji bulan ini sama dengan total keseluruhan pada rekap gaji bulan berjalan.'],
                    ],
                ],
                [
                    'slug' => 'pegawai',
                    'label' => 'Data Pegawai',
                    'icon' => 'users',
                    'tone' => 'card-soft-violet',
                    'route' => 'admin.pegawai.index',
                    'summary' => 'Mengelola akun pegawai: menambah, mengubah, menonaktifkan, mengirim tautan reset password lewat WhatsApp, mengatur gaji, hingga menghapus pegawai beserta riwayatnya.',
                    'functions' => [
                        ['title' => 'Pencarian & filter', 'description' => 'Cari berdasarkan nama, email, atau kode pegawai, saring berdasarkan status akun, dan atur jumlah baris per halaman.'],
                        ['title' => 'Tambah pegawai', 'description' => 'Isi nama lengkap, email, kode pegawai, nomor telepon, jabatan, tanggal masuk, password, dan status aktif akun.'],
                        ['title' => 'Edit pegawai', 'description' => 'Perbarui data pegawai. Kosongkan kolom password bila tidak ingin mengganti password lama.'],
                        ['title' => 'Kirim tautan reset password', 'description' => 'Mengirim tautan pembuatan password baru ke nomor WhatsApp pegawai. Nomor pegawai harus terisi dan gateway WhatsApp harus terhubung.'],
                        ['title' => 'Atur gaji', 'description' => 'Pintasan ke halaman Gaji pokok & upah lembur untuk pegawai tersebut.'],
                        ['title' => 'Hapus pegawai', 'description' => 'Menghapus akun beserta seluruh riwayat (absensi, lembur, ijin, gaji) dan foto absensi yang tersimpan.'],
                    ],
                    'notes' => [
                        'Password minimal 8 karakter; gunakan ikon mata untuk menampilkan atau menyembunyikan isi kolom.',
                        'Pegawai berstatus nonaktif tidak dapat login maupun absen, tetapi datanya tetap tersimpan.',
                        'Menghapus pegawai bersifat permanen dan seluruh riwayatnya pada menu lain ikut terhapus.',
                    ],
                    'related' => [
                        ['slug' => 'gaji', 'label' => 'Pengaturan Gaji', 'description' => 'Setelah pegawai dibuat, tetapkan skema gaji pokok dan upah lembur per jam di menu ini.'],
                        ['slug' => 'users', 'label' => 'Manajemen User', 'description' => 'Menu Data Pegawai hanya berisi akun ber-role pegawai; akun administrator dikelola di Manajemen User.'],
                        ['slug' => 'whatsapp', 'label' => 'WhatsApp', 'description' => 'Tautan reset password dikirim melalui gateway WhatsApp; pastikan nomor pegawai terisi dan sesi tertaut.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Riwayat absensi pegawai tampil di Monitoring Absensi dan ikut terhapus bila pegawai dihapus.'],
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Pengajuan lembur milik pegawai diproses admin di menu ini.'],
                        ['slug' => 'izin', 'label' => 'Persetujuan Ijin', 'description' => 'Pengajuan ijin milik pegawai diproses admin di menu ini.'],
                    ],
                ],
                [
                    'slug' => 'absensi',
                    'label' => 'Monitoring Absensi',
                    'icon' => 'clipboard',
                    'tone' => 'card-soft-emerald',
                    'route' => 'admin.absensi.index',
                    'summary' => 'Memantau catatan absen masuk dan pulang seluruh pegawai beserta foto bukti, durasi kerja, tambahan jam lembur, dan titik lokasi (geotag).',
                    'functions' => [
                        ['title' => 'Filter bulan & pegawai', 'description' => 'Tampilkan catatan per bulan, saring untuk pegawai tertentu, cari nama/kode/catatan, dan atur jumlah baris per halaman.'],
                        ['title' => 'Kolom informasi', 'description' => 'Menampilkan tanggal, nama & kode pegawai, jam masuk, jam pulang, durasi kerja, dan tambahan jam lembur di luar batas jam normal.'],
                        ['title' => 'Foto bukti & geotag', 'description' => 'Klik foto masuk/pulang untuk memperbesar (lightbox). Bila tersedia, titik lokasi foto dapat dibuka di Google Maps.'],
                        ['title' => 'Hapus catatan (massal)', 'description' => 'Pilih satu atau beberapa catatan lalu hapus permanen. Foto absen yang terkait ikut dihapus dari penyimpanan.'],
                    ],
                    'notes' => [
                        'Jam absen mengikuti rentang jam pada menu Pengaturan; absen di luar rentang tersebut ditolak.',
                        'Penghapusan catatan bersifat permanen dan tidak dapat dibatalkan.',
                    ],
                    'related' => [
                        ['slug' => 'pengaturan', 'label' => 'Pengaturan', 'description' => 'Jam absen masuk, batas akhir absen pulang, dan area geofence yang membatasi absensi diatur di menu ini.'],
                        ['slug' => 'portal-absensi', 'label' => 'Absensi (Portal Pegawai)', 'description' => 'Seluruh catatan di halaman ini berasal dari absensi yang dilakukan pegawai.'],
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Tambahan jam lembur pada tabel mengikuti jam yang disetujui di Persetujuan Lembur.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Hari dihitung masuk pada rekap gaji hanya jika absen masuk dan pulang sama-sama tercatat.'],
                    ],
                ],
                [
                    'slug' => 'lembur',
                    'label' => 'Persetujuan Lembur',
                    'icon' => 'calendar',
                    'tone' => 'card-soft-amber',
                    'route' => 'admin.lembur.index',
                    'summary' => 'Memeriksa pengajuan lembur pegawai, menyetujui dengan jam lembur tertentu, menolak, mengubah, atau menghapus pengajuan.',
                    'functions' => [
                        ['title' => 'Tab status', 'description' => 'Kelompokkan pengajuan berdasarkan status: Menunggu, Disetujui, Ditolak, atau Semua, lengkap dengan jumlahnya.'],
                        ['title' => 'Setujui lembur', 'description' => 'Tentukan jam lembur (0,5 sampai 24 jam) dan catatan admin. Hanya lembur yang disetujui yang dihitung sebagai upah lembur sebesar jam yang disetujui.'],
                        ['title' => 'Tolak lembur', 'description' => 'Tandai pengajuan ditolak disertai catatan admin sebagai alasan.'],
                        ['title' => 'Ubah pengajuan', 'description' => 'Perbaiki tanggal, alasan, batas jam, atau catatan admin untuk pengajuan yang sudah ada.'],
                        ['title' => 'Hapus pengajuan', 'description' => 'Menghapus pengajuan lembur secara permanen; riwayat di halaman pegawai ikut terhapus.'],
                    ],
                    'notes' => [
                        'Notifikasi pengajuan baru dikirim ke nomor penerima WhatsApp admin yang diatur di menu User.',
                        'Rekap lembur selalu memakai jam yang disetujui admin meskipun sesi diakhiri lebih awal.',
                    ],
                    'related' => [
                        ['slug' => 'portal-lembur', 'label' => 'Lembur (Portal Pegawai)', 'description' => 'Pengajuan berasal dari portal pegawai; pegawai juga mengakhiri sesi lembur dan mengirim foto bukti di sana.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Jam lembur yang disetujui menjadi dasar upah lembur pada rekap gaji.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Tambahan jam lembur dihitung dari jam kerja di luar batas jam normal.'],
                        ['slug' => 'user', 'label' => 'User', 'description' => 'Nomor penerima notifikasi pengajuan lembur diatur di menu User.'],
                        ['slug' => 'pegawai', 'label' => 'Data Pegawai', 'description' => 'Data pegawai yang mengajukan lembur dikelola di Data Pegawai.'],
                    ],
                ],
                [
                    'slug' => 'izin',
                    'label' => 'Persetujuan Ijin',
                    'icon' => 'document',
                    'tone' => 'card-soft-sky',
                    'route' => 'admin.izin.index',
                    'summary' => 'Memproses pengajuan ijin, sakit, atau cuti pegawai: menyetujui, menolak, atau menghapus pengajuan.',
                    'functions' => [
                        ['title' => 'Tab status', 'description' => 'Lihat pengajuan Menunggu, Disetujui, Ditolak, atau Semua beserta jumlahnya.'],
                        ['title' => 'Setujui ijin', 'description' => 'Setujui pengajuan dengan catatan admin opsional. Hari yang disetujui ditandai sebagai ijin pada rekap.'],
                        ['title' => 'Tolak ijin', 'description' => 'Tolak pengajuan disertai catatan admin.'],
                        ['title' => 'Hapus pengajuan', 'description' => 'Hapus pengajuan ijin secara permanen, termasuk yang sudah diproses.'],
                    ],
                    'notes' => [
                        'Pengajuan yang masih menunggu dapat dibatalkan sendiri oleh pegawai; pengajuan yang sudah diproses hanya bisa dihapus admin.',
                    ],
                    'related' => [
                        ['slug' => 'portal-izin', 'label' => 'Ijin (Portal Pegawai)', 'description' => 'Pengajuan dibuat pegawai melalui portal pegawai.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Hari yang tercatat ijin tidak dihitung sebagai hari masuk pada rekap gaji.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Hari ijin yang disetujui ditandai pada rekap kehadiran pegawai.'],
                        ['slug' => 'user', 'label' => 'User', 'description' => 'Notifikasi pengajuan ijin dikirim ke nomor penerima WhatsApp admin.'],
                    ],
                ],
                [
                    'slug' => 'gaji',
                    'label' => 'Pengaturan Gaji',
                    'icon' => 'cash',
                    'tone' => 'card-soft-violet',
                    'route' => 'admin.gaji.index',
                    'summary' => 'Menetapkan skema gaji pokok (bulanan, mingguan, harian) dan upah lembur per jam untuk setiap pegawai.',
                    'functions' => [
                        ['title' => 'Daftar & filter', 'description' => 'Cari pegawai dan saring berdasarkan jenis gaji pokok. Tabel menampilkan gaji pokok, upah lembur per jam, jam kerja normal, dan status.'],
                        ['title' => 'Skema gaji pokok', 'description' => 'Pilih Bulanan (tetap per bulan), Mingguan ((hari masuk dibagi 4) dikali gaji mingguan), atau Harian (hari masuk dikali gaji harian).'],
                        ['title' => 'Upah lembur & jam kerja', 'description' => 'Atur upah lembur per jam dan jam kerja normal per hari. Jendela pulang serta awal lembur terbuka setelah jam kerja normal terpenuhi sejak absen masuk.'],
                        ['title' => 'Simulasi & ringkasan aturan', 'description' => 'Pratinjau setara gaji bulanan/mingguan dan contoh perhitungan 4 hari masuk + 1 jam lembur sebelum disimpan.'],
                    ],
                    'notes' => [
                        'Hari dihitung masuk bila absen masuk dan absen pulang sama-sama ada.',
                        'Upah lembur dihitung per jam hanya untuk pengajuan yang disetujui admin, sebesar jam yang disetujui.',
                    ],
                    'related' => [
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Nilai yang disimpan di sini dipakai untuk menghitung gaji pokok dan upah lembur pada rekap gaji.'],
                        ['slug' => 'pegawai', 'label' => 'Data Pegawai', 'description' => 'Daftar pegawai berasal dari Data Pegawai; tombol Atur gaji di sana membuka halaman ini.'],
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Upah lembur hanya dibayarkan untuk jam dari pengajuan yang disetujui.'],
                    ],
                ],
                [
                    'slug' => 'payroll',
                    'label' => 'Rekap Gaji',
                    'icon' => 'chart',
                    'tone' => 'card-soft-emerald',
                    'route' => 'admin.payroll.index',
                    'summary' => 'Menghitung dan merekap gaji bulanan seluruh pegawai dari data absensi, lembur yang disetujui, dan skema gaji.',
                    'functions' => [
                        ['title' => 'Ringkasan bulanan', 'description' => 'Kartu total menampilkan jumlah pegawai, hari masuk, jam lembur & upah lembur, serta total gaji pada bulan yang dipilih.'],
                        ['title' => 'Filter & pencarian', 'description' => 'Pilih bulan, pegawai tertentu, atau cari nama/email/kode pegawai; atur jumlah baris per halaman.'],
                        ['title' => 'Rincian per pegawai', 'description' => 'Klik detail untuk membuka rincian harian: jam masuk/pulang, foto absensi, jam lembur, gaji pokok, upah lembur, dan total.'],
                        ['title' => 'Export & cetak', 'description' => 'Unduh rekap berformat Excel (.xlsx) atau CSV sesuai filter yang aktif, dan cetak rincian pegawai dari halaman detail.'],
                    ],
                    'notes' => [
                        'Perhitungan gaji mengikuti skema gaji pokok masing-masing pegawai dan hanya menghitung lembur yang disetujui admin.',
                    ],
                    'related' => [
                        ['slug' => 'gaji', 'label' => 'Pengaturan Gaji', 'description' => 'Skema gaji pokok, upah lembur per jam, dan batas jam berasal dari Pengaturan Gaji.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Hari masuk dihitung dari catatan absensi yang memiliki jam masuk dan pulang.'],
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Jam lembur diambil dari pengajuan berstatus Disetujui sebesar jam yang disetujui.'],
                        ['slug' => 'izin', 'label' => 'Persetujuan Ijin', 'description' => 'Hari yang tercatat ijin tidak dihitung sebagai hari masuk.'],
                    ],
                ],
                [
                    'slug' => 'pengaturan',
                    'label' => 'Pengaturan',
                    'icon' => 'cog-6-tooth',
                    'tone' => 'card-soft-sky',
                    'route' => 'admin.pengaturan.index',
                    'summary' => 'Mengatur jam absensi, area geofence, koneksi GitHub untuk update aplikasi, alat hosting, log, dan status sistem.',
                    'functions' => [
                        ['title' => 'Jam absensi pegawai', 'description' => 'Atur rentang absen masuk dan batas akhir absen pulang. Jendela absen pulang terbuka otomatis setelah jam kerja normal masing-masing pegawai terpenuhi sejak absen masuk.'],
                        ['title' => 'Area absensi (geofence)', 'description' => 'Aktifkan pembatasan lokasi, tentukan titik pusat (checkpoint) dan radius maksimal 30 km. Bila nonaktif, pegawai dapat absen dari lokasi mana pun.'],
                        ['title' => 'Koneksi GitHub', 'description' => 'Simpan personal access token untuk repository dan branch yang sudah ditetapkan (terkunci), lalu uji koneksi.'],
                        ['title' => 'Update aplikasi dari GitHub', 'description' => 'Unduh versi terbaru lalu timpa berkas aplikasi; tersedia opsi menjalankan composer install dan migrasi setelah update.'],
                        ['title' => 'Alat hosting', 'description' => 'Jalankan migrasi database, clear cache (optimize:clear), dan membuat symlink storage langsung dari halaman ini.'],
                        ['title' => 'Terminal log & status sistem', 'description' => 'Lihat riwayat update/perintah artisan, bersihkan log, serta periksa versi PHP/Laravel, environment, timezone, dan ketersediaan ekstensi ZIP.'],
                    ],
                    'notes' => [
                        'Setelah update aplikasi, disarankan menjalankan migrasi dan clear cache agar perubahan terbaca.',
                    ],
                    'related' => [
                        ['slug' => 'portal-absensi', 'label' => 'Absensi (Portal Pegawai)', 'description' => 'Jam absen masuk, batas akhir absen pulang, dan geofence di sini membatasi absen pegawai.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Catatan absensi di halaman monitoring mengikuti aturan jam dan area yang ditetapkan di sini.'],
                        ['slug' => 'whatsapp', 'label' => 'WhatsApp', 'description' => 'Gateway WhatsApp diatur di menunya sendiri; menu Pengaturan fokus pada absensi dan utilitas aplikasi.'],
                    ],
                ],
                [
                    'slug' => 'whatsapp',
                    'label' => 'WhatsApp',
                    'icon' => 'chat-bubble-left-right',
                    'tone' => 'card-soft-emerald',
                    'route' => 'admin.whatsapp.index',
                    'summary' => 'Menghubungkan aplikasi ke gateway WhatsApp: status koneksi, pairing QR, uji kirim pesan, dan pengaturan gateway.',
                    'functions' => [
                        ['title' => 'Status koneksi', 'description' => 'Pantau status sesi perangkat, nomor tertaut, server gateway, mesin gateway, dan kesehatan koneksi.'],
                        ['title' => 'QR pairing', 'description' => 'Pindai QR dari aplikasi WhatsApp di ponsel admin untuk menautkan nomor. Gunakan reset QR untuk memaksa sesi baru.'],
                        ['title' => 'Form status koneksi', 'description' => 'Isi status koneksi secara manual bila gateway tidak dapat dijangkau dari server.'],
                        ['title' => 'Uji kirim pesan', 'description' => 'Kirim pesan percobaan ke nomor tujuan untuk memastikan gateway berfungsi.'],
                        ['title' => 'Pengaturan gateway', 'description' => 'Ubah base URL dan device ID gateway yang dipakai aplikasi.'],
                        ['title' => 'Log pesan & kirim ulang', 'description' => 'Menampilkan semua pesan keluar (uji kirim, notifikasi pengajuan, reset password, pengingat absen pulang) beserta status Terkirim/Pending/Gagal, tombol Kirim Ulang per pesan, dan Hapus Semua Log.'],
                        ['title' => 'Pengingat absen pulang', 'description' => 'Pesan pengingat 30 menit sebelum dan saat jam kerja selesai untuk pegawai yang belum absen pulang juga tercatat pada log ini.'],
                    ],
                    'notes' => [
                        'Sesi WhatsApp hanya perlu ditautkan sekali; tautan reset password pegawai dan pengingat absen pulang dikirim otomatis melalui gateway ini.',
                        'Pengingat absen pulang dijalankan scheduler setiap menit; pastikan cron `php artisan schedule:run` aktif di server.',
                    ],
                    'related' => [
                        ['slug' => 'user', 'label' => 'User', 'description' => 'Nomor pengirim dan penerima notifikasi admin diatur di menu User dan wajib berbeda.'],
                        ['slug' => 'pegawai', 'label' => 'Data Pegawai', 'description' => 'Nomor WhatsApp pegawai dari Data Pegawai dipakai untuk mengirim tautan reset password.'],
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Notifikasi pengajuan lembur dikirim ke nomor penerima admin melalui gateway ini.'],
                        ['slug' => 'izin', 'label' => 'Persetujuan Ijin', 'description' => 'Notifikasi pengajuan ijin juga dikirim melalui gateway ini.'],
                    ],
                ],
                [
                    'slug' => 'users',
                    'label' => 'Manajemen User',
                    'icon' => 'users',
                    'tone' => 'card-soft-violet',
                    'route' => 'admin.users.index',
                    'summary' => 'Mengelola daftar akun administrator: menambah admin baru, mengubah data, menonaktifkan, dan menghapus akun admin lain.',
                    'functions' => [
                        ['title' => 'Daftar & pencarian admin', 'description' => 'Cari berdasarkan nama, email, atau nomor HP; atur jumlah baris per halaman.'],
                        ['title' => 'Tambah admin', 'description' => 'Isi nama, email, nomor HP, password (minimal 8 karakter + konfirmasi), dan status aktif.'],
                        ['title' => 'Edit admin', 'description' => 'Perbarui data admin. Kosongkan password bila tidak ingin mengganti password lama.'],
                        ['title' => 'Hapus admin', 'description' => 'Hapus akun administrator lain. Anda tidak dapat menghapus akun yang sedang digunakan, dan admin terakhir tidak dapat dihapus.'],
                    ],
                    'notes' => [
                        'Anda tidak dapat menonaktifkan akun yang sedang Anda pakai sendiri.',
                        'Nomor HP admin tidak boleh sama dengan nomor HP akun lain, termasuk bila format penulisannya berbeda (mis. 0812... dan +62 812...).',
                    ],
                    'related' => [
                        ['slug' => 'user', 'label' => 'User', 'description' => 'Untuk mengganti username, password, dan nomor WhatsApp akun Anda sendiri, gunakan menu User.'],
                        ['slug' => 'whatsapp', 'label' => 'WhatsApp', 'description' => 'Nomor pengirim/penerima notifikasi WhatsApp diatur pada menu User, bukan di Manajemen User.'],
                        ['slug' => 'login', 'label' => 'Halaman Login', 'description' => 'Akun admin yang aktif dapat masuk melalui halaman login memakai email dan password yang terdaftar di sini.'],
                    ],
                ],
                [
                    'slug' => 'user',
                    'label' => 'User',
                    'icon' => 'user',
                    'tone' => 'card-soft-rose',
                    'route' => 'admin.user.index',
                    'summary' => 'Pengaturan akun administrator yang sedang login: nama tampilan, email login, password, dan dua nomor WhatsApp notifikasi.',
                    'functions' => [
                        ['title' => 'Username', 'description' => 'Ganti nama tampilan dan email yang dipakai untuk login. Setelah diubah, gunakan email baru saat login berikutnya.'],
                        ['title' => 'Password', 'description' => 'Ganti password dengan memasukkan password saat ini sebagai konfirmasi, lalu password baru dan konfirmasinya.'],
                        ['title' => 'Nomor WhatsApp notifikasi', 'description' => 'Atur dua nomor: nomor pengirim (yang ditautkan lewat QR di menu WhatsApp) dan nomor penerima notifikasi pengajuan pegawai.'],
                    ],
                    'notes' => [
                        'Nomor pengirim dan penerima wajib berbeda, termasuk bila ditulis dengan format berbeda (mis. 0812... dan +62 812...).',
                        'Notifikasi hanya terkirim bila kedua nomor terisi dan berbeda.',
                    ],
                    'related' => [
                        ['slug' => 'whatsapp', 'label' => 'WhatsApp', 'description' => 'Nomor pengirim ditautkan ke gateway melalui QR pairing di menu WhatsApp.'],
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Nomor penerima menerima notifikasi saat pegawai mengajukan lembur.'],
                        ['slug' => 'izin', 'label' => 'Persetujuan Ijin', 'description' => 'Nomor penerima juga menerima notifikasi pengajuan ijin.'],
                        ['slug' => 'users', 'label' => 'Manajemen User', 'description' => 'Untuk mengelola akun administrator lain, gunakan Manajemen User.'],
                    ],
                ],
                [
                    'slug' => 'dokumentasi',
                    'label' => 'Dokumentasi',
                    'icon' => 'book-open',
                    'tone' => 'card-soft-indigo',
                    'route' => 'admin.dokumentasi.index',
                    'summary' => 'Manual book panel admin: menjelaskan fungsi setiap menu dan korelasinya dengan menu lain.',
                    'functions' => [
                        ['title' => 'Tab menu di sisi kiri', 'description' => 'Daftar menu ditampilkan vertikal di sisi kiri; klik salah satu untuk menampilkan panduannya di panel kanan.'],
                        ['title' => 'Fungsi menu', 'description' => 'Penjelasan singkat tiap fitur dan tombol penting pada menu terpilih.'],
                        ['title' => 'Korelasi antar menu', 'description' => 'Keterangan alur data yang menghubungkan menu terpilih dengan menu lain, lengkap dengan tautan ke dokumentasi menu terkait.'],
                    ],
                    'notes' => [
                        'Halaman ini hanya dapat diakses oleh administrator; pegawai tidak dapat membukanya.',
                    ],
                    'related' => [
                        ['slug' => 'dashboard', 'label' => 'Dashboard', 'description' => 'Titik awal untuk melihat ringkasan kondisi hari ini.'],
                        ['slug' => 'pengaturan', 'label' => 'Pengaturan', 'description' => 'Atur jam absensi, geofence, dan utilitas aplikasi sebelum pegawai mulai absen.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Hasil akhir dari data absensi, lembur, dan ijin yang diproses admin.'],
                    ],
                ],
            ],
            'Portal Pegawai' => [
                [
                    'slug' => 'portal-beranda',
                    'label' => 'Beranda',
                    'icon' => 'home',
                    'tone' => 'card-soft-indigo',
                    'summary' => 'Halaman utama portal pegawai: ringkasan jam kerja dan lembur 6 hari terakhir, kehadiran bulan ini, serta absensi hari ini.',
                    'functions' => [
                        ['title' => 'Jam kerja 6 hari', 'description' => 'Total jam kerja pegawai selama 6 hari terakhir berdasarkan catatan absensi.'],
                        ['title' => 'Lembur 6 hari', 'description' => 'Total jam lembur pegawai selama 6 hari terakhir.'],
                        ['title' => 'Hadir bulan ini', 'description' => 'Jumlah hari kehadiran pegawai pada bulan berjalan.'],
                        ['title' => 'Absensi hari ini & pengajuan lembur', 'description' => 'Menampilkan status absensi hari ini serta pengajuan lembur terbaru beserta statusnya.'],
                    ],
                    'notes' => [
                        'Menu ini hanya muncul pada akun ber-role pegawai; admin tidak dapat membukanya.',
                    ],
                    'related' => [
                        ['slug' => 'portal-absensi', 'label' => 'Absensi (Portal Pegawai)', 'description' => 'Data kehadiran dihitung dari catatan absensi pegawai.'],
                        ['slug' => 'portal-lembur', 'label' => 'Lembur (Portal Pegawai)', 'description' => 'Ringkasan lembur berasal dari pengajuan di menu Lembur.'],
                        ['slug' => 'portal-izin', 'label' => 'Ijin (Portal Pegawai)', 'description' => 'Ijin yang disetujui memengaruhi rekap kehadiran bulanan.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Kehadiran dan lembur pegawai menjadi dasar perhitungan gaji di Rekap Gaji.'],
                    ],
                ],
                [
                    'slug' => 'portal-absensi',
                    'label' => 'Absensi',
                    'icon' => 'camera',
                    'tone' => 'card-soft-emerald',
                    'summary' => 'Tempat pegawai melakukan absen masuk dan pulang dengan foto kamera sebagai bukti kehadiran.',
                    'functions' => [
                        ['title' => 'Absen masuk', 'description' => 'Ambil foto lewat kamera lalu kirim; hanya bisa dilakukan dalam rentang jam absen masuk yang diatur admin.'],
                        ['title' => 'Absen pulang', 'description' => 'Aktif setelah jam kerja normal terpenuhi sejak absen masuk, sampai dengan batas akhir absen pulang yang diatur admin.'],
                        ['title' => 'Pengingat absen pulang', 'description' => 'Pegawai menerima pengingat WhatsApp dan notifikasi Android 30 menit sebelum jam kerja selesai serta saat jam kerja selesai bila belum absen pulang.'],
                        ['title' => 'Bukti foto & lokasi', 'description' => 'Foto wajib diambil langsung dari kamera. Pada aplikasi Android, lokasi (geotag) ikut tercatat bila geofence aktif.'],
                    ],
                    'notes' => [
                        'Absen di luar rentang jam yang diatur di menu Pengaturan akan ditolak.',
                        'Bila geofence aktif, absen hanya bisa dilakukan di dalam radius area yang ditentukan.',
                    ],
                    'related' => [
                        ['slug' => 'pengaturan', 'label' => 'Pengaturan', 'description' => 'Jam absen masuk, batas akhir pulang, dan area geofence diatur admin di menu Pengaturan.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Setiap absen masuk/pulang langsung tercatat di Monitoring Absensi milik admin.'],
                        ['slug' => 'portal-lembur', 'label' => 'Lembur (Portal Pegawai)', 'description' => 'Lembur dihitung mulai setelah jam pulang (jam masuk + jam kerja normal) dan hanya bila pengajuannya disetujui admin.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Hari dengan absen masuk dan pulang lengkap dihitung sebagai hari masuk pada rekap gaji.'],
                    ],
                ],
                [
                    'slug' => 'portal-lembur',
                    'label' => 'Lembur',
                    'icon' => 'clock',
                    'tone' => 'card-soft-amber',
                    'summary' => 'Tempat pegawai mengajukan lembur, mengakhiri sesi lembur, dan mengirim foto bukti pekerjaan.',
                    'functions' => [
                        ['title' => 'Ajukan lembur', 'description' => 'Pilih tanggal dan tulis alasan (minimal 10 karakter). Satu pegawai hanya boleh memiliki satu pengajuan lembur aktif.'],
                        ['title' => 'Akhiri lembur', 'description' => 'Saat pekerjaan selesai, tekan Akhiri Lembur dan ambil foto bukti dari kamera. Sesi diakhiri, tetapi rekap lembur tetap sebesar jam yang disetujui admin.'],
                        ['title' => 'Kirim foto bukti', 'description' => 'Foto bukti dapat dikirim selama sesi lembur masih berjalan.'],
                        ['title' => 'Hapus pengajuan', 'description' => 'Pengajuan yang belum diproses dapat dihapus sendiri oleh pegawai.'],
                    ],
                    'notes' => [
                        'Lembur tanpa persetujuan admin tidak dihitung; lembur yang disetujui masuk rekap sebesar jam yang disetujui admin.',
                    ],
                    'related' => [
                        ['slug' => 'lembur', 'label' => 'Persetujuan Lembur', 'description' => 'Admin menyetujui pengajuan beserta jam lembur melalui menu Persetujuan Lembur.'],
                        ['slug' => 'portal-absensi', 'label' => 'Absensi (Portal Pegawai)', 'description' => 'Lembur mulai dihitung setelah jam pulang (jam masuk + jam kerja normal) dari absensi.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Jam yang disetujui admin menjadi upah lembur di rekap gaji meskipun sesi diakhiri lebih awal.'],
                        ['slug' => 'user', 'label' => 'User', 'description' => 'Notifikasi pengajuan dikirim ke nomor penerima WhatsApp admin.'],
                    ],
                ],
                [
                    'slug' => 'portal-izin',
                    'label' => 'Ijin',
                    'icon' => 'document',
                    'tone' => 'card-soft-sky',
                    'summary' => 'Tempat pegawai mengajukan ijin, sakit, atau cuti agar ketidakhadiran tercatat resmi dan tidak dianggap alpha.',
                    'functions' => [
                        ['title' => 'Ajukan ijin', 'description' => 'Pilih jenis (Ijin, Sakit, atau Cuti), tanggal mulai dan selesai, lalu tulis keterangan minimal 10 karakter.'],
                        ['title' => 'Riwayat pengajuan', 'description' => 'Melihat status pengajuan: Menunggu, Disetujui, atau Ditolak beserta catatan admin.'],
                        ['title' => 'Batalkan pengajuan', 'description' => 'Pengajuan yang masih menunggu dapat dihapus sendiri; yang sudah diproses hanya bisa dihapus admin.'],
                    ],
                    'notes' => [
                        'Pengajuan yang masih menunggu atau sudah disetujui tidak boleh tumpang tindih tanggalnya.',
                    ],
                    'related' => [
                        ['slug' => 'izin', 'label' => 'Persetujuan Ijin', 'description' => 'Admin memproses persetujuan pengajuan di menu Persetujuan Ijin.'],
                        ['slug' => 'payroll', 'label' => 'Rekap Gaji', 'description' => 'Hari yang tercatat ijin tidak dihitung sebagai hari masuk pada rekap gaji.'],
                        ['slug' => 'absensi', 'label' => 'Monitoring Absensi', 'description' => 'Hari ijin yang disetujui ditandai pada rekap kehadiran pegawai.'],
                        ['slug' => 'user', 'label' => 'User', 'description' => 'Notifikasi pengajuan dikirim ke nomor penerima WhatsApp admin.'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Seluruh menu dokumentasi tanpa pengelompokan.
     *
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return array_merge(...array_values(self::groups()));
    }

    /**
     * Cari dokumentasi menu berdasarkan slug.
     *
     * @return array<string, mixed>|null
     */
    public static function find(?string $slug): ?array
    {
        if (blank($slug)) {
            return null;
        }

        foreach (self::all() as $menu) {
            if ($menu['slug'] === $slug) {
                return $menu;
            }
        }

        return null;
    }
}
