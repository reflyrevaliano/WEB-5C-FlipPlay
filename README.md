# FlipPlay — Platform Streaming Video & Digital Reading (Pemrograman Web 5C)

**FlipPlay** adalah platform hiburan digital terpadu yang menggabungkan layanan streaming **Anime** dan **Drama** dengan bacaan digital **Manga** dan **Light Novel** dalam satu aplikasi. Repositori ini mencakup perkembangan utuh proyek dari **Modul 1 hingga Modul 6** sebagai persiapan **Ujian Akhir Praktikum (UAP) Pemrograman Web 5C**.

---

## Teknologi yang Digunakan

- **Frontend (Modul 1, 2, & 6):** HTML5 Semantik, Tailwind CSS v4 (`@tailwindcss/cli` & `@tailwindcss/vite`), JavaScript ES Modules (`fetch` terpusat `apiFetch`), Vite
- **Prototype CLI OOP (Modul 3):** PHP 8.3 OOP (`namespace`, `abstract class`, inheritance, polymorphism, encapsulation, type hinting & return types)
- **Backend REST API (Modul 4 & 5):** Laravel 13 (kompatibel arsitektur Laravel 11/12 di modul), Eloquent ORM (`belongsToMany`, `hasMany`), Form Request Validation, API Resource (`whenLoaded`), JWT Authentication (`php-open-source-saver/jwt-auth`), RBAC Middleware (`CheckRole`), Public File Storage, CORS
- **Database:** MySQL (Laragon / XAMPP) atau SQLite untuk pengujian lokal cepat
- **API Testing:** Postman Collection v2.1 & PHPUnit Feature Tests

---

## Struktur Folder Proyek

```text
WEB-5C-FlipPlay/
├── modul-1-landing/          # Modul 1: Landing page statis HTML5 semantik + Tailwind CSS v4 (@theme)
├── modul-2-vibe-grid/        # Modul 2: Navbar toggle, validasi form, & "The Vibe Grid" (Fetch Jikan API)
├── modul-3-oop-cli/          # Modul 3: Prototype backend engine PHP 8 OOP berbasis CLI (php index.php)
├── backend/                  # Modul 4 & 5: Laravel REST API + JWT Auth + RBAC + Creator Studio + File Upload
├── frontend/                 # Modul 6: Aplikasi Frontend terintegrasi API Laravel (Vite + Tailwind v4 + JS)
├── postman/                  # Postman Collection v2.1 lengkap seluruh endpoint + skenario failure
└── README.md                 # Dokumentasi proyek Pra-UAP & Modul 6
```

---

## Daftar Fitur & Cara Penggunaan

1. **Katalog FlipPlay & The Vibe Grid (`#catalog`)**
   - Menampilkan daftar Anime, Drama, Manga, dan Light Novel dari endpoint `GET /api/media` dengan pagination (`meta.current_page` & `meta.last_page`).
   - **Unified Search** real-time (judul atau genre), filter format media (`anime`, `drama`, `manga`, `light_novel`), dan **Aura-Based Discovery** (`High Energy`, `Melancholy`, `Binge Mode`).
   - Klik **Detail** pada kartu media untuk melihat informasi lengkap dan pengguna yang menyimpannya di koleksi.
2. **Autentikasi JWT (`#login` & `#register`)**
   - Pendaftaran akun baru (`POST /api/auth/register`) selalu menetapkan role default `user`.
   - Login menyimpan token JWT dan `userRole` ke `localStorage`, melampirkan header `Authorization: Bearer <token>` otomatis melalui `apiFetch`, menangani sesi kedaluwarsa (`401`), dan membatalkan token di server saat logout (`POST /api/auth/logout`).
3. **Koleksi Media Pribadi (`#collections`)**
   - Pengguna yang sudah login dapat menyimpan media favorit ke koleksi (`POST /api/collections` relasi `belongsToMany` melalui tabel pivot `media_user`, menolak duplikat dengan status `409 Conflict`) serta menghapusnya (`DELETE /api/collections/{media}`).
4. **Creator Studio — RBAC & Upload File (`#creator-studio`)**
   - Menu Creator Studio disembunyikan untuk guest dan `user`; akses langsung ke `#creator-studio` dilindungi oleh **Route Guard** di frontend dan middleware `['auth:api', 'role:creator']` di backend (`403 Forbidden` jika `user`).
   - Mendukung tambah konten baru (`POST`), perbarui konten dengan method spoofing (`POST` + `_method=PATCH`), hapus konten (`DELETE`), error validasi `422` per field, pencegahan double-submit, dan upload file gambar cover ke disk `public`.

---

## Akun Demo (Seeder)

| Role | Email | Password | Akses |
| :--- | :--- | :--- | :--- |
| **User** | `user@flipplay.test` | `password123` | Katalog, Detail Media, Koleksi Pribadi (`403` jika akses Creator Studio) |
| **Creator** | `creator@flipplay.test` | `password123` | Seluruh akses User + Creator Studio (CRUD konten & upload cover) |

---

## Langkah Instalasi, Konfigurasi & Cara Menjalankan

### Prasyarat
- PHP >= 8.3 & Composer
- Node.js & npm
- MySQL (Laragon / XAMPP) atau SQLite

### 1. Menjalankan Backend Laravel (`backend/`)

```bash
cd backend
composer install
cp .env.example .env
```

Sesuaikan konfigurasi database pada `backend/.env` (untuk MySQL XAMPP/Laragon, buat database `flipplay_db` terlebih dahulu di phpMyAdmin/HeidiSQL; atau gunakan `DB_CONNECTION=sqlite` untuk mode cepat tanpa MySQL):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay_db
DB_USERNAME=root
DB_PASSWORD=
```

Lanjutkan setup key, JWT secret, migration + seeder, symlink storage, dan jalankan server:

```bash
php artisan key:generate
php artisan jwt:secret
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

Untuk menjalankan automated tests backend:
```bash
php artisan test
```

### 2. Menjalankan Frontend Terintegrasi (`frontend/`)

```bash
cd frontend
npm install
cp .env.example .env
```

Pastikan `frontend/.env` mengarah ke alamat backend aktif:
```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

Jalankan dev server Vite:
```bash
npm run dev
```

Frontend berjalan di `http://localhost:5173`.

### 3. Menjalankan Arsip Modul 1–3 Secara Terpisah

- **Modul 1 (`modul-1-landing/`):**
  ```bash
  cd modul-1-landing
  npm install
  npm run build
  ```
  Lalu buka `modul-1-landing/src/index.html` di browser / Live Server.

- **Modul 2 (`modul-2-vibe-grid/`):**
  ```bash
  cd modul-2-vibe-grid
  npm install
  npm run build
  ```
  Lalu buka `modul-2-vibe-grid/src/index.html` melalui Live Server / HTTP server lokal untuk menguji *The Vibe Grid* (Jikan API).

- **Modul 3 (`modul-3-oop-cli/`):**
  ```bash
  cd modul-3-oop-cli
  php index.php
  ```

---

## Dokumentasi Endpoint API

| Method | Endpoint | Auth | Role | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Tidak | Publik | Mendaftarkan akun baru (role otomatis `user`, status `201` / `422`) |
| `POST` | `/api/auth/login` | Tidak | Publik | Login dan mendapatkan JWT token + profil user (`200` / `401`) |
| `GET` | `/api/auth/me` | Ya (Bearer) | User / Creator | Mengambil profil pengguna aktif berdasarkan JWT (`200` / `401`) |
| `POST` | `/api/auth/logout` | Ya (Bearer) | User / Creator | Menonaktifkan / blacklist token JWT aktif (`200` / `401`) |
| `GET` | `/api/media` | Tidak | Publik | Menampilkan katalog media dengan search, filter `type`/`aura`, dan pagination (`200`) |
| `GET` | `/api/media/{media}` | Tidak | Publik | Menampilkan detail 1 media beserta `creator` & `collectors` (`200` / `404`) |
| `GET` | `/api/collections` | Ya (Bearer) | User / Creator | Menampilkan daftar media di koleksi pribadi pengguna (`200` / `401`) |
| `POST` | `/api/collections` | Ya (Bearer) | User / Creator | Menambahkan media ke koleksi pribadi (`201` / `409 Conflict` jika duplikat) |
| `DELETE` | `/api/collections/{media}` | Ya (Bearer) | User / Creator | Menghapus media dari koleksi pribadi (`200` / `404`) |
| `GET` | `/api/creator/media` | Ya (Bearer) | Creator | Menampilkan seluruh daftar konten di Creator Studio (`200` / `401` / `403`) |
| `POST` | `/api/creator/media` | Ya (Bearer) | Creator | Membuat konten baru + upload gambar cover ke disk `public` (`201` / `422` / `403`) |
| `GET` | `/api/creator/media/{media}` | Ya (Bearer) | Creator | Mengambil detail konten di Creator Studio (`200` / `403` / `404`) |
| `PATCH` atau `POST` (`_method=PATCH`) | `/api/creator/media/{media}` | Ya (Bearer) | Creator | Memperbarui konten dan/atau mengganti gambar cover (`200` / `422` / `403`) |
| `DELETE` | `/api/creator/media/{media}` | Ya (Bearer) | Creator | Menghapus konten beserta file cover lokal (`200` / `403` / `404`) |

Import file [postman/FlipPlay.postman_collection.json](postman/FlipPlay.postman_collection.json) ke Postman untuk langsung menguji seluruh endpoint di atas (termasuk skenario failure `401`, `403`, `404`, `409`, dan `422`).

---

## Catatan Pasca-UAP (Diperbarui Setelah Challenge Selesai)

- **Fitur Development Challenge UAP:** *(Diisi setelah mengerjakan Development Challenge UAP 45 menit)*
- **Kendala / Implementasi Belum Selesai:** *(Diisi jika ada bagian challenge yang masih terkendala)*
