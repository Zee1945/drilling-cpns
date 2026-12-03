#!/usr/bin/env bash
# Kembali ke rilis lain: rollback.sh <folder aplikasi> [nama rilis]
# Tanpa nama rilis, daftar rilis ditampilkan. Database tidak ikut dikembalikan.
set -Eeuo pipefail

BASE=${1:?Isi folder aplikasi, misalnya /home/u123456789/drilling-cpns}
ID=${2:-}
if [ -z "$ID" ]; then
    echo "Dipakai sekarang: $(basename "$(readlink -f "$BASE/current")")"
    ls -1t "$BASE/releases"
    exit 0
fi
[[ "$ID" =~ ^[A-Za-z0-9._-]+$ ]] && [ -f "$BASE/releases/$ID/artisan" ] || { echo "Rilis tidak ditemukan: $ID" >&2; exit 1; }
exec 9>"$BASE/deploy.lock"
if command -v flock > /dev/null; then flock -n 9 || { echo "Deploy sedang berjalan." >&2; exit 1; }; fi
ln -sfn "$BASE/releases/$ID" "$BASE/current.new"
mv -Tf "$BASE/current.new" "$BASE/current"
echo "Sekarang memakai rilis $ID"
