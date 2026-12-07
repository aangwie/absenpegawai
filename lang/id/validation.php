<?php

return [
    'required' => ':attribute wajib diisi.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'unique' => ':attribute sudah digunakan.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berupa file dengan tipe: :values.',
    'date' => ':attribute bukan tanggal yang valid.',
    'after_or_equal' => ':attribute harus tanggal setelah atau sama dengan :date.',
    'numeric' => ':attribute harus berupa angka.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'boolean' => ':attribute harus bernilai ya atau tidak.',
    'in' => ':attribute yang dipilih tidak valid.',
    'string' => ':attribute harus berupa teks.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'current_password' => 'Password saat ini salah.',

    'min' => [
        'string' => ':attribute minimal :min karakter.',
        'numeric' => ':attribute minimal :min.',
        'file' => ':attribute minimal :min kilobyte.',
        'array' => ':attribute minimal berisi :min item.',
    ],

    'max' => [
        'string' => ':attribute maksimal :max karakter.',
        'numeric' => ':attribute maksimal :max.',
        'file' => ':attribute maksimal :max kilobyte.',
        'array' => ':attribute maksimal berisi :max item.',
    ],

    'between' => [
        'numeric' => ':attribute harus antara :min sampai :max.',
        'string' => ':attribute harus antara :min sampai :max karakter.',
        'file' => ':attribute harus antara :min sampai :max kilobyte.',
    ],

    'gte' => [
        'numeric' => ':attribute harus lebih besar dari atau sama dengan :value.',
        'file' => ':attribute minimal :value kilobyte.',
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'password',
        'password_confirmation' => 'konfirmasi password',
        'current_password' => 'password saat ini',
        'employee_code' => 'kode pegawai',
        'phone' => 'nomor telepon',
        'position' => 'jabatan',
        'joined_at' => 'tanggal masuk',
        'photo' => 'foto',
        'note' => 'catatan',
        'requested_date' => 'tanggal lembur',
        'reason' => 'alasan lembur',
        'admin_note' => 'catatan admin',
        'approved_hours' => 'batas jam lembur',
        'pay_mode' => 'cara perhitungan gaji',
        'monthly_rate' => 'gaji per bulan',
        'weekly_rate' => 'gaji per minggu',
        'daily_rate' => 'gaji per hari',
        'overtime_rate' => 'tarif lembur',
        'work_hours_per_day' => 'jam kerja normal',
        'overtime_threshold_hours' => 'batas lembur',
        'attendance_check_in_start' => 'jam mulai absen masuk',
        'attendance_check_in_end' => 'jam selesai absen masuk',
        'attendance_check_out_start' => 'jam mulai absen pulang',
        'attendance_check_out_end' => 'jam selesai absen pulang',
    ],
];
