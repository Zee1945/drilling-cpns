# Langkah deploy ke Hostinger

Panduan ini untuk **shared hosting Hostinger**. Syaratnya: paket **Premium Web atau lebih tinggi**, karena paket Single [tidak punya SSH](https://www.hostinger.com/support/1583245-how-to-connect-to-your-hosting-account-via-ssh). Node.js dan Composer tidak perlu dipasang di hosting.

## Cara kerjanya

Setiap push ke `main`:

1. GitHub menguji kode dengan MySQL dan MariaDB.
2. Jika lolos, GitHub mengirim paket aplikasi lewat SSH.
3. Hosting mencadangkan database, memperbarui tabel, lalu memasukkan paket soal baru.
4. Hosting memakai versi baru dan membuka subdomain untuk memeriksanya.
5. Jika login gagal dibuka, kode kembali ke versi sebelumnya (kecuali pada deploy pertama).

Pull request hanya diuji. Deploy mati sampai `DEPLOY_ENABLED` diisi `true` di langkah 7.

```text
/home/u123456789
├── drilling-cpns      project, tidak bisa dibuka dari internet
│   ├── current        symlink ke versi yang sedang dipakai
│   ├── releases       5 versi terbaru
│   ├── shared         .env dan storage (gambar soal)
│   ├── backups        10 cadangan database terbaru
│   └── incoming       tempat kiriman sementara
└── domains/contoh.com/public_html
    ├── cms            web lain, tidak disentuh
    └── latihan        symlink ke drilling-cpns/current/public
```

Ganti semua contoh dengan milikmu: `u123456789` (nama akun), `203.0.113.10` (IP hosting), `contoh.com` (domain), `latihan` (subdomain).

## Bagian A: siapkan hosting (sekali saja)

### 1. Atur hPanel

1. **Subdomain**: buat `latihan.contoh.com`.
2. **PHP**: pastikan versinya **8.5**. Jika ekstensi dan opsi PHP dipakai bersama CMS, aktifkan yang kurang saja dan jangan mematikan yang sudah ada.
3. **Ekstensi dan opsi PHP**: `gd`, `zip`, `intl`, `mbstring`, `pdo_mysql`, `dom`, `xmlreader`, `fileinfo`. `memory_limit` 512M, `upload_max_filesize` 64M, `post_max_size` 70M, `max_execution_time` 120. Jika batas paketmu lebih kecil, file impor besar mungkin gagal.
4. **SSL**: aktifkan untuk subdomain. Tunggu sampai aktif sebelum deploy pertama.
5. **Database**: buat database dan user **baru**, jangan memakai milik CMS. Catat nama lengkapnya, misalnya `u123456789_cpns`.
6. **SSH**: aktifkan. Catat IP, port (biasanya 65002), dan nama user.

### 2. Buat kunci SSH

Di laptop (PowerShell). Jika diminta passphrase, tekan Enter dua kali:

```powershell
ssh-keygen -t ed25519 -C deploy-drilling -f "$HOME\.ssh\drilling_deploy"
Get-Content "$HOME\.ssh\drilling_deploy.pub"
```

Salin hasil perintah kedua ke hPanel, bagian **SSH keys**. Lalu masuk:

```powershell
ssh -p 65002 -i "$HOME\.ssh\drilling_deploy" u123456789@203.0.113.10
```

### 3. Siapkan folder

Di dalam SSH:

```bash
ls -d ~/domains/*/public_html ~/public_html 2>/dev/null
ls -d /opt/alt/php8*
mkdir -p /home/u123456789/drilling-cpns/shared
```

Lihat isi folder subdomain. Lokasi pastinya ada di menu Subdomains di hPanel:

```bash
ls -lA /home/u123456789/domains/contoh.com/public_html/latihan
```

- Folder harus kosong atau belum ada. Jika hanya berisi `default.php` bawaan Hostinger, hapus file itu. Jika ada `.well-known`, pindahkan.
- Jika ada file lain, periksa dulu apakah masih dipakai.
- Jangan mengubah `cms` atau isi lain di `public_html`.

Symlink dibuat otomatis saat deploy pertama. Deploy berhenti jika folder tidak kosong atau sudah menjadi symlink ke tempat lain.

### 4. Buat `.env`

Buat kunci aplikasi. **Jalankan sekali dan jangan diganti:**

```bash
/opt/alt/php85/usr/bin/php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

Jika lokasinya tidak ada, lihat hasil `ls -d /opt/alt/php8*` atau coba `php`.

Buka `nano /home/u123456789/drilling-cpns/shared/.env`, lalu isi:

```dotenv
APP_NAME="Drilling CPNS"
APP_ENV=production
APP_KEY=isi-dengan-hasil-perintah-di-atas
APP_DEBUG=false
APP_URL=https://latihan.contoh.com
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u123456789_cpns
DB_USERNAME=u123456789_cpns
DB_PASSWORD="GANTI_PASSWORD"

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

```bash
chmod 600 /home/u123456789/drilling-cpns/shared/.env
```

Menu lupa password mati selama `MAIL_MAILER=log`. Lihat README untuk menyalakannya.

## Bagian B: hubungkan GitHub (sekali saja)

### 5. Ambil identitas server

Di laptop, ambil identitas server yang tadi berhasil kamu masuki:

```powershell
ssh-keygen -F "[203.0.113.10]:65002"
```

Salin baris yang berisi `ssh-ed25519`. Jika hanya ada jenis lain, salin baris itu.

### 6. Isi secrets

Buka **Settings → Environments → New environment**, beri nama `production`. Izinkan hanya branch `main`. Isi **Environment secrets**:

| Nama | Isi |
|---|---|
| `SSH_HOST` | IP hosting, sama dengan langkah 5 |
| `SSH_USER` | `u123456789` |
| `SSH_PORT` | Boleh tidak dibuat jika 65002 |
| `SSH_KEY` | Seluruh isi file `drilling_deploy` (bukan `.pub`) |
| `SSH_KNOWN_HOSTS` | Baris dari langkah 5 |

### 7. Isi variables

Buka **Settings → Secrets and variables → Actions → Variables → New repository variable**:

| Nama | Isi |
|---|---|
| `DEPLOY_PATH` | `/home/u123456789/drilling-cpns` |
| `WEB_PATH` | Folder **subdomain**, misalnya `/home/u123456789/domains/contoh.com/public_html/latihan`. Jangan isi `public_html` utama |
| `DEPLOY_ENABLED` | `true` |

Jangan simpan kunci SSH atau `.env` di git.

## Bagian C: deploy

### 8. Deploy pertama

Push ke `main`, atau buka **Actions → Uji dan deploy → Run workflow**. Tunggu semuanya hijau. Lalu buat admin lewat SSH:

```bash
cd /home/u123456789/drilling-cpns/current
/opt/alt/php85/usr/bin/php artisan akun:admin emailkamu@contoh.com --nama="Nama Kamu"
```

Catat password sementara, buka situs, lalu ganti password.

### 9. Deploy berikutnya

Cukup push ke `main`. Tabel dan paket soal baru masuk otomatis. Akun, riwayat, dan soal yang ada tetap aman.

Deploy tidak menjalankan `soal:fresh`. Perintah itu menghapus soal, jadi jangan dipakai di live tanpa cadangan.

Setelah mengubah `.env`:

```bash
cd /home/u123456789/drilling-cpns/current
/opt/alt/php85/usr/bin/php artisan optimize
```

Jangan mengubah file di folder subdomain, termasuk `.htaccess`, karena akan hilang saat deploy berikutnya. Ubah di folder `public` project ini. Jika proses deploy CMS menghapus file asing di `public_html`, kecualikan folder `latihan`.

## Kembali ke versi lama

```bash
cd /home/u123456789/drilling-cpns/current
bash deploy/rollback.sh /home/u123456789/drilling-cpns
bash deploy/rollback.sh /home/u123456789/drilling-cpns NAMA_RILIS
```

Perintah kedua menampilkan daftar versi. Perintah ketiga memakai versi yang dipilih. Database **tidak** ikut kembali, jadi pastikan versi lama masih cocok dengan tabel sekarang.

Memulihkan database **mengganti isi tabel**. Data setelah cadangan dibuat akan hilang:

```bash
cd /home/u123456789/drilling-cpns/current
/opt/alt/php85/usr/bin/php artisan down
gzip -dc /home/u123456789/drilling-cpns/backups/NAMA_FILE.sql.gz | mysql -u u123456789_cpns -p u123456789_cpns
/opt/alt/php85/usr/bin/php artisan up
```

## Cadangan

- Cadangan database masih di hosting yang sama. Salin `backups` ke tempat lain secara rutin.
- Gambar soal **tidak** ikut dicadangkan. Salin juga `shared/storage/app`.
- Simpan salinan `shared/.env` di tempat aman.

## Jika gagal

| Masalah | Yang dicek |
|---|---|
| Job deploy dilewati | `DEPLOY_ENABLED` harus `true` sebagai **repository variable**, dan branch harus `main` |
| `Connection timed out` | IP, port 65002, dan SSH aktif di hPanel. Jika dari laptop bisa, tanyakan ke Hostinger apakah GitHub diblokir |
| `Host key verification failed` | `SSH_HOST` dan port harus sama dengan isi `SSH_KNOWN_HOSTS` |
| `Permission denied (publickey)` | `SSH_KEY`, `SSH_USER`, dan kunci di hPanel |
| `DEPLOY_PATH` atau `WEB_PATH` belum diisi | Ulangi langkah 7 |
| `tidak kosong` atau `symlink ke tempat lain` | Ulangi langkah 3 |
| Error 403 atau muncul CMS | Aturan `.htaccess` di `public_html` utama bisa ikut berlaku. Salin dulu sebelum mengubahnya |
| `PHP 8.4.1 ... tidak ditemukan` | Cek `ls /opt/alt` |
| `Ekstensi PHP belum aktif` | Aktifkan di hPanel |
| Cadangan gagal | `DB_*` di `.env` dan sisa ruang disk |
| `belum membuka rilis ini` | `APP_URL`, `WEB_PATH`, folder subdomain di hPanel, SSL, versi PHP situs di hPanel, dan log di `shared/storage/logs` |
