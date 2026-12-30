#!/usr/bin/env bash
# PokéVault setup untuk macOS / Linux. Aman diulang: data yang sudah ada tidak dihapus.
set -e
cd "$(dirname "$0")"
echo "[1/4] Memasang paket PHP (Laravel 12, laravel/ui)..."
composer install --no-interaction
[ -f .env ] || cp .env.example .env
echo "[2/4] Menyiapkan database MySQL..."
php artisan app:setup
echo "[3/4] Memasang paket tampilan (Bootstrap, Sass, Vite)..."
npm install --no-fund --no-audit
echo "[4/4] Membuat file CSS dan JS..."
npm run build
echo
echo "Selesai. Jalankan: php artisan serve"
echo "Lalu buka http://127.0.0.1:8000 (login demo: alex@pokevault.test / password)"
