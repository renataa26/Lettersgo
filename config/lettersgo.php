<?php

return [
 'categories' => ['Lifestyle','Pendidikan','Teknologi','Sastra','Opini','Self-improvement','Cerita personal'],
 // Teks banner "Now X% off" (hanya tampilan; harga Plus tidak otomatis dipotong). Isi 0 untuk menyembunyikan kalimatnya.
 'promo_discount' => (int)env('LETTERSGO_PROMO_DISCOUNT', 30),
 // Penarikan saldo: 'simulation' (tanpa uang sungguhan) atau 'gateway' (butuh layanan pengiriman dana, lihat Support/Disbursement).
 'payout_driver' => env('LETTERSGO_PAYOUT_DRIVER', 'simulation'),
 // true = dana penulis hanya dibagi berdasarkan pembaca artikel premium (Plus); false = semua artikel.
 'revenue_premium_only' => (bool)env('LETTERSGO_REVENUE_PREMIUM_ONLY', false),
 // Artikel pilihan otomatis: jumlah slot, minimal pembaca unik, jendela hari.
 'featured_slots' => 5, 'featured_min_readers' => 2, 'featured_window_days' => 21,
 // Email pemilik situs yang menerima pesan Dukungan/Umpan balik (kosongkan untuk menonaktifkan).
 'support_email' => env('LETTERSGO_SUPPORT_EMAIL'),
 'plus_price' => 39000, 'author_share' => 0.70, 'platform_share' => 0.30, 'min_withdraw' => 50000, 'withdraw_step' => 50000, 'withdraw_max' => 500000, // penarikan hanya kelipatan Rp50.000 sampai Rp500.000
 // Rekening e-wallet platform tempat pengguna mentransfer biaya Plus. Isi EWALLET_NAME di .env (atas nama).
 'ewallet' => ['number' => env('EWALLET_NUMBER', '085755207358'),'name' => env('EWALLET_NAME'),'methods' => ['GoPay','DANA','OVO']],
 // [label, domain yang diizinkan]. Domain kosong = bebas (mis. tautan buku).
 'socials' => ['facebook' => ['Facebook',['facebook.com','fb.com']],'instagram' => ['Instagram',['instagram.com']],'tiktok' => ['TikTok',['tiktok.com']],
  'youtube' => ['YouTube',['youtube.com','youtu.be']],'x' => ['X',['x.com','twitter.com']]],
];
