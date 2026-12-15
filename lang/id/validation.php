<?php

return [
    'required' => ':attribute wajib diisi.',
    'integer' => ':attribute harus berupa angka bulat.',
    'numeric' => ':attribute harus berupa angka.',
    'string' => ':attribute harus berupa teks.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'unique' => ':attribute sudah dipakai.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berformat: :values.',
    'in' => ':attribute yang dipilih tidak valid.',
    'date' => ':attribute bukan tanggal yang valid.',
    'after' => ':attribute harus berupa tanggal setelah :date.',
    'boolean' => ':attribute harus benar atau salah.',
    'digits_between' => ':attribute harus terdiri dari :min sampai :max digit.',
    'min' => ['numeric' => ':attribute minimal :min.', 'string' => ':attribute minimal :min karakter.', 'file' => ':attribute minimal :min kilobyte.', 'array' => ':attribute minimal :min item.'],
    'max' => ['numeric' => ':attribute maksimal :max.', 'string' => ':attribute maksimal :max karakter.', 'file' => 'Ukuran :attribute maksimal :max kilobyte.', 'array' => ':attribute maksimal :max item.'],
    'required_if' => ':attribute wajib diisi.',
    'attributes' => [
        'jumlah' => 'Jumlah', 'bank' => 'Bank / e-wallet', 'rekening' => 'Nomor rekening', 'email' => 'Email', 'password' => 'Kata sandi',
        'name' => 'Nama', 'username' => 'Nama pengguna', 'title' => 'Judul', 'body' => 'Isi', 'category' => 'Kategori', 'cover' => 'Gambar sampul',
        'reason' => 'Alasan', 'description' => 'Deskripsi', 'publish_at' => 'Waktu terbit',
    ],
];
