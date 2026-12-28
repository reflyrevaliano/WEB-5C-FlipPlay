# FlipPlay Backend (Laravel REST API)

Backend REST API untuk aplikasi FlipPlay (Modul 4–6 & UAP Pemrograman Web 5C).
Panduan lengkap instalasi, konfigurasi `.env`, akun demo, dan daftar endpoint ada di [README utama](../README.md).

## Perintah singkat

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Jalankan test:

```bash
php artisan test
```
