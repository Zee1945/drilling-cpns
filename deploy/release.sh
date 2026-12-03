#!/usr/bin/env bash
# Dijalankan di hosting oleh GitHub Actions: release.sh <folder aplikasi> <nama rilis> <folder subdomain>
# Aplikasi berada DI LUAR public_html. Folder subdomain menjadi symlink ke current/public.
set -Eeuo pipefail

BASE=$1
ID=$2
WEB=${3%/}
TARGET="$BASE/current/public"
ARCHIVE="$BASE/incoming/$ID.tar.gz"
NEW="$BASE/releases/$ID"
SHARED="$BASE/shared"
SWITCHED=0
OLD=''
CONF=''
PART=''

switch_to() { # ganti rilis dalam satu langkah
    ln -sfn "$1" "$BASE/current.new"
    mv -Tf "$BASE/current.new" "$BASE/current"
}
failed() {
    local code=$?
    trap - ERR
    echo "DEPLOY GAGAL." >&2
    if [ "$SWITCHED" = 1 ] && [ -n "$OLD" ]; then
        switch_to "$OLD"
        echo "Kode dikembalikan ke rilis sebelumnya: $OLD" >&2
        echo "Database tidak dikembalikan otomatis. Cadangan ada di $BASE/backups" >&2
    elif [ "$SWITCHED" = 0 ] && [ -d "$NEW" ]; then
        rm -rf -- "$NEW"
    fi
    exit "$code"
}
cleanup() { rm -f -- "$ARCHIVE" ${CONF:+"$CONF"} ${PART:+"$PART"}; }
trap failed ERR
trap cleanup EXIT
stop() { echo "$1" >&2; false; }

# Hanya satu deploy dalam satu waktu. Kunci dilepas otomatis saat skrip selesai.
exec 9>"$BASE/deploy.lock"
if command -v flock > /dev/null; then flock -n 9 || stop "Deploy lain sedang berjalan."; fi

[ -f "$SHARED/.env" ] || stop "Belum ada $SHARED/.env"
[ -d "$(dirname "$WEB")" ] || stop "Folder induk subdomain tidak ditemukan: $(dirname "$WEB")"
case "$(readlink -f "$BASE")/" in */public_html/*) stop "Folder aplikasi tidak boleh di dalam public_html.";; esac
# Jangan menyentuh situs lain: hanya symlink milik sendiri atau folder kosong yang boleh dipakai.
if [ -L "$WEB" ]; then
    [ "$(readlink "$WEB")" = "$TARGET" ] || stop "$WEB adalah symlink ke tempat lain: $(readlink "$WEB")"
elif [ -d "$WEB" ]; then
    [ -z "$(ls -A "$WEB")" ] || stop "$WEB tidak kosong. Periksa, lalu pindahkan isinya dulu."
elif [ -e "$WEB" ]; then
    stop "$WEB bukan folder."
fi

# Perintah "php" di hosting bisa versi lama, jadi cari yang cukup baru dan lengkap.
PHP=''
for p in "${PHP_BIN:-}" /opt/alt/php85/usr/bin/php /opt/alt/php84/usr/bin/php php; do
    if [ -n "$p" ] && command -v "$p" > /dev/null && "$p" -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' > /dev/null 2>&1; then PHP=$p; break; fi
done
[ -n "$PHP" ] || stop "PHP 8.4.1 atau lebih baru tidak ditemukan."
"$PHP" -r '$no = array_filter(["gd", "zip", "intl", "mbstring", "pdo_mysql", "dom", "xmlreader", "fileinfo"], fn ($e) => ! extension_loaded($e)); if ($no) { fwrite(STDERR, "Ekstensi PHP belum aktif: ".implode(", ", $no)."\n"); exit(1); }'
DUMP=$(command -v mysqldump || command -v mariadb-dump || true)
[ -n "$DUMP" ] || stop "mysqldump tidak ditemukan."

mkdir -p "$BASE/releases" "$BASE/backups"
chmod 700 "$BASE/backups"
mkdir -p "$SHARED"/storage/{app/private,app/public,framework/cache/data,framework/sessions,framework/views,logs}
if [ -L "$BASE/current" ]; then OLD=$(readlink -f "$BASE/current"); fi

echo "1. Buka paket rilis"
mkdir "$NEW"
tar -xzf "$ARCHIVE" -C "$NEW"
ln -s "$SHARED/.env" "$NEW/.env"
ln -s "$SHARED/storage" "$NEW/storage"
cd "$NEW"
"$PHP" artisan optimize

echo "2. Cadangkan database"
# Password ditulis ke file sementara yang hanya bisa dibaca pemiliknya, bukan ke perintah.
CONF=$(mktemp)
chmod 600 "$CONF"
DB=$("$PHP" deploy/db-config.php "$CONF")
BACKUP="$BASE/backups/$(date +%Y%m%d-%H%M%S)-$ID.sql.gz"
PART="$BACKUP.part"
"$DUMP" --defaults-extra-file="$CONF" --single-transaction --no-tablespaces --skip-lock-tables "$DB" | gzip > "$PART"
chmod 600 "$PART"
mv "$PART" "$BACKUP"
rm -f -- "$CONF"
echo "Cadangan: $BACKUP"

echo "3. Perbarui database dan soal"
"$PHP" artisan migrate --force
"$PHP" artisan db:seed --force
"$PHP" artisan soal:seed

echo "4. Pakai rilis baru"
# Bawa file tampilan versi sebelumnya (maksimal 30 hari) supaya halaman yang masih terbuka tetap jalan.
if [ -n "$OLD" ] && [ -d "$OLD/public/build/assets" ]; then
    cp -Rnp "$OLD/public/build/assets/." public/build/assets/ || true
    find public/build/assets -type f -mtime +30 -delete
fi
echo "$ID" > public/rilis.txt
switch_to "$NEW"
SWITCHED=1
if [ ! -L "$WEB" ]; then
    if [ -d "$WEB" ]; then rmdir "$WEB"; fi # gagal jika tidak kosong
    ln -s "$TARGET" "$WEB"
fi

echo "5. Periksa situs"
# rilis.txt memastikan subdomain benar-benar membuka rilis ini, bukan situs lain.
URL=$("$PHP" -r '$c = require "bootstrap/cache/config.php"; echo rtrim($c["app"]["url"], "/");')
OK=0
for _ in 1 2 3 4 5 6; do
    if [ "$(curl -fsS --max-time 20 "$URL/rilis.txt?v=$ID" || true)" = "$ID" ] && curl -fsS --max-time 20 -o /dev/null "$URL/login"; then OK=1; break; fi
    sleep "${CHECK_WAIT:-3}"
done
[ "$OK" = 1 ] || stop "$URL belum membuka rilis ini, atau halaman login gagal."

echo "6. Bersihkan rilis dan cadangan lama"
CURRENT=$(readlink -f "$BASE/current")
# Simpan 5 rilis dan 10 cadangan terbaru. Rilis yang dipakai dan sebelumnya tidak pernah dihapus.
{ ls -1dt "$BASE"/releases/*/ | sed 's:/$::' | tail -n +6 | while read -r d; do
    if [ "$d" != "$CURRENT" ] && [ "$d" != "$OLD" ]; then rm -rf -- "$d"; fi
done; } || true
{ ls -1t "$BASE"/backups/*.sql.gz | tail -n +11 | xargs -r rm -f --; } || true
echo "SELESAI: $ID"
