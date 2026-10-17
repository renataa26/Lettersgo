# Lettersgo (Laravel 11/12 + Bootstrap 5)
Folder ini ditimpa ke atas proyek Laravel baru.

    composer create-project laravel/laravel lettersgo && cd lettersgo
    # salin seluruh isi folder ini ke dalam proyek (timpa routes/web.php dan database/seeders/DatabaseSeeder.php)
    php artisan migrate --seed
    php artisan storage:link
    php artisan serve

Akun demo (kata sandi `password`): admin@lettersgo.test (moderator), clara@lettersgo.test, raka@lettersgo.test, dewi@lettersgo.test.

Fitur backend: registrasi dan login (throttle 6x/menit), blokir akun oleh moderator (login ditolak dan sesi langsung dikeluarkan), model Eloquent, upload gambar (sampul, avatar, gambar di editor, maks 2 MB), like, simpan, koleksi, komentar berbalas, feedback pribadi ke penulis, ikuti, blokir antar pengguna, laporan, panel moderasi (sembunyikan artikel atau komentar, blokir akun, pilihan editor, proses penarikan), auto-save draf ke server, penjadwalan terbit, paywall artikel premium, bagi hasil 70/30 dan penarikan saldo.

Catatan:
- Isi artikel disanitasi di server (`app/Support/Sanitizer.php`) sebelum disimpan.
- Pembayaran Plus masih simulasi di `SubscriptionController@subscribe`; ganti dengan Midtrans/Xendit dan buat langganan setelah webhook "paid".
- Bagi hasil dihitung di `app/Support/Revenue.php` dari pembaca terdaftar per bulan; pendapatan bulan berjalan langsung masuk saldo.
- Penjadwalan memakai pengecekan waktu saat query, jadi tidak perlu cron.
- Ganti APP_URL di .env sesuai alamat yang dipakai agar tautan konsisten.

## Pembaruan: Pengaturan, pembayaran e-wallet, tautan sosial
Untuk proyek yang sudah berjalan: salin isi folder ini ke proyek (Replace), lalu jalankan `php artisan migrate` (bukan migrate:fresh) dan `php artisan optimize:clear`.

Opsional di `.env`:

    EWALLET_NUMBER=085755207358
    EWALLET_NAME="Nama pemilik e-wallet"

Alur pembayaran Plus: pengguna transfer Rp39.000 via GoPay/DANA/OVO ke nomor admin, unggah bukti di Pengaturan > Pembayaran dan Langganan, lalu admin menyetujui di /admin (panel kanan). Verifikasi manual, tidak otomatis. Bukti disimpan privat (storage/app/private/proofs) dan hanya bisa dibuka pemilik dan admin.
Email verifikasi memakai MAIL_MAILER=log secara bawaan: tautannya ada di storage/logs/laravel.log. Atur SMTP di .env agar email benar-benar terkirim.
Terjemahan antarmuka ada di lang/en.json; tambahkan entri baru di sana untuk menerjemahkan teks lain.
