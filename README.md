# drilling-cpns
website untuk latihan soal cpns

Rencana lengkap: [docs/PRD.md](docs/PRD.md). Contoh tampilan: `prototype/index.html`.

## Menjalankan di laptop

Butuh PHP 8.4+, Composer, Node 22.12+, dan MySQL 8 (nyalakan lewat Laragon).

1. Buat database `drilling_cpns` dan `drilling_cpns_test`.
2. Jalankan:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan akun:admin emailkamu@contoh.com
npm run build
php artisan serve
```

3. Buka http://localhost:8000. Password sementara muncul setelah perintah `akun:admin`.

## Pengujian

```bash
php vendor/bin/pest
npm run check
```

Paket soal ada di `database/soal`. Jalankan `php artisan soal:seed` untuk memasukkan paket baru.

Untuk menghapus semua soal lalu memasukkan ulang semua paket, jalankan `php artisan soal:fresh`. Soal dari form dan Excel ikut terhapus. Jika sudah ada riwayat latihan, perintah berhenti; tambahkan `--hapus-riwayat` untuk ikut menghapus riwayat semua pengguna. Pakai `--force` agar tidak ditanya.

Pengujian mengosongkan database `drilling_cpns_test`, bukan database utama.

## Lupa password lewat email

Menu ini mati selama `MAIL_MAILER=log`. Untuk menyalakannya, isi `MAIL_MAILER=smtp`, data `MAIL_*` dari penyedia email, dan `APP_URL` di `.env`. Tautan di email memakai `APP_URL`. Tanpa email, admin bisa mereset password di menu Pengguna.

## Deploy

Langkah deploy ke server lewat GitHub Actions ada di [docs/DEPLOY.md](docs/DEPLOY.md).
