# FlipPlay — Platform Streaming Video & Digital Reading (Pemrograman Web 5C)

**FlipPlay** adalah platform hiburan digital terpadu yang menggabungkan layanan streaming **Anime** dan **Drama** dengan bacaan digital **Manga** dan **Light Novel** dalam satu aplikasi. Repositori ini mencakup perkembangan utuh proyek dari **Modul 1 hingga Modul 6** beserta pengembangan fitur **Development Challenge UAP (`B1 - Rating: Media Rating Management`)** pada mata kuliah **Pemrograman Web 5C**.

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
├── postman/                  # Postman Collection v2.1 lengkap (30 request: Modul 4–6 & B1 UAP)
└── README.md                 # Dokumentasi proyek Pra-UAP & Pasca-UAP (Challenge B1)
```

---

## Daftar Fitur & Cara Penggunaan

1. **Katalog FlipPlay & The Vibe Grid (`#catalog`)**
   - Menampilkan daftar Anime, Drama, Manga, dan Light Novel dari endpoint `GET /api/media` dengan pagination (`meta.current_page` & `meta.last_page`).
   - **Unified Search** real-time (judul atau genre), filter format media (`anime`, `drama`, `manga`, `light_novel`), dan **13 Aura-Based Discovery** (`High Energy`, `Melancholy`, `Binge Mode`, `Cozy Comfort`, `Mind-Bending`, `Heartwarming`, `Dark Suspense`, `Epic Quest`, `Late Night Chill`, `Plot Twist`, `Nostalgic`, `Laugh Out Loud`, `Healing`) lengkap dengan **18 judul katalog bergambar cover unik**.
   - Klik **Detail** pada kartu media untuk melihat informasi lengkap dan pengguna yang menyimpannya di koleksi.
2. **Dual Login Autentikasi JWT (`#login-user`, `#login-creator`, & `#register`)**
   - Halaman login dipisah menjadi **2 menu portal**: **Login User** (`expected_role: "user"`) dan **Admin / Creator** (`expected_role: "creator"`), diverifikasi langsung di backend (`AuthController::login()` menolak login lintas portal dengan status `403 Forbidden` dan langsung membatalkan token).
   - Pendaftaran akun baru (`POST /api/auth/register`) selalu menetapkan role default `user`.
   - Login menyimpan token JWT dan `userRole` ke `localStorage`, melampirkan header `Authorization: Bearer <token>` otomatis melalui `apiFetch`, menangani sesi kedaluwarsa (`401`), dan membatalkan token di server saat logout (`POST /api/auth/logout`).
3. **Koleksi Media Pribadi (`#collections`)**
   - Pengguna yang sudah login dapat menyimpan media favorit ke koleksi (`POST /api/collections` relasi `belongsToMany` melalui tabel pivot `media_user`, menolak duplikat dengan status `409 Conflict`) serta menghapusnya (`DELETE /api/collections/{media}`).
4. **Creator Studio — RBAC & Upload File (`#creator-studio`)**
   - Menu Creator Studio disembunyikan untuk guest dan `user`; akses langsung ke `#creator-studio` dilindungi oleh **Route Guard** di frontend dan middleware `['auth:api', 'role:creator']` di backend (`403 Forbidden` jika `user`).
   - Mendukung tambah konten baru (`POST`), perbarui konten dengan method spoofing (`POST` + `_method=PATCH`), hapus konten (`DELETE`), error validasi `422` per field, pencegahan double-submit, dan upload file gambar cover ke disk `public`.
5. **Rating Pribadi Media — Challenge UAP `B1 - Rating: Media Rating Management` (`#ratings`)**
   - Pengguna yang login (`user` maupun `creator`) dapat **memberi, melihat, mengubah, dan menghapus rating pribadi** pada katalog media menggunakan bilangan bulat **`1–5`** (`1 = Sangat Buruk`, `2 = Buruk`, `3 = Cukup`, `4 = Baik`, `5 = Sangat Baik`).
   - **Cara penggunaan:** klik tombol **Beri Rating** (atau tombol **★ X/5** untuk mengubah rating yang sudah ada) langsung pada kartu katalog `#catalog`, pilih skor `1–5` di modal rating, lalu simpan. Seluruh daftar rating pribadi dapat dikelola (ubah/hapus) melalui menu **Rating Saya** (`#ratings`).
   - **Aturan bisnis & keamanan:**
     - Validasi ketat integer `1–5` (`StoreRatingRequest` / `UpdateRatingRequest`), menolak nilai di luar rentang atau desimal seperti `0`, `6`, atau `3.5` dengan status `422`.
     - **1 user = 1 rating per media** (constraint unik `unique(['user_id', 'media_id'])` pada tabel `ratings` + pengecekan dalam transaksi `DB::transaction` dengan `lockForUpdate`); upaya rating ganda ditolak dengan `409 Conflict`.
     - **Identitas dari JWT:** `user_id` selalu diambil dari `auth('api')->user()->id`, sehingga manipulasi `user_id` pada request body diabaikan.
     - **Proteksi kepemilikan:** `GET /api/ratings` hanya mengembalikan rating milik pengguna aktif; `PUT`/`PATCH` dan `DELETE` menolak akses ke rating pengguna lain (termasuk oleh `creator`) dengan `403 Forbidden`.
     - Sesuai ketentuan challenge `B1`, fitur ini tidak menyertakan perhitungan rata-rata, statistik, maupun peringkat media.

---

## Akun Demo (Seeder)

| Role | Email | Password | Akses |
| :--- | :--- | :--- | :--- |
| **User** | `user@flipplay.test` | `password123` | Portal Login User — Katalog, Detail Media, Koleksi Pribadi (`403` jika akses Admin / Creator) |
| **Admin / Creator** | `abu@gmail.com` | `abubakar` | Portal Login Admin / Creator — Seluruh akses + Creator Studio (CRUD konten & upload cover, `403` jika masuk lewat Portal User) |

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

Sesuaikan konfigurasi database pada `backend/.env` (untuk MySQL XAMPP/Laragon, buat database `flipplay_uap_db` terlebih dahulu di phpMyAdmin atau sesuaikan nilainya; atau gunakan `DB_CONNECTION=sqlite` untuk mode cepat tanpa MySQL):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay_uap_db
DB_USERNAME=root
DB_PASSWORD=
```

Lanjutkan setup key, JWT secret, migration + seeder, symlink storage, dan jalankan server (`db:seed` otomatis menyalin 18 aset cover lokal dari `backend/database/seeders/assets/covers/` ke `storage/app/public/covers/` sehingga gambar tampil tanpa koneksi internet):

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
| `POST` | `/api/auth/login` | Tidak | Publik | Login dan mendapatkan JWT token + profil user; mendukung `expected_role` (`200` / `401` / `403` lintas portal) |
| `GET` | `/api/auth/me` | Ya (Bearer) | User / Creator | Mengambil profil pengguna aktif berdasarkan JWT (`200` / `401`) |
| `POST` | `/api/auth/logout` | Ya (Bearer) | User / Creator | Menonaktifkan / blacklist token JWT aktif (`200` / `401`) |
| `GET` | `/api/media` | Tidak | Publik | Menampilkan katalog media dengan search, filter `type`/`aura`, dan pagination (`200`) |
| `GET` | `/api/media/{media}` | Tidak | Publik | Menampilkan detail 1 media beserta `creator` & `collectors` (`200` / `404`) |
| `GET` | `/api/collections` | Ya (Bearer) | User / Creator | Menampilkan daftar media di koleksi pribadi pengguna (`200` / `401`) |
| `POST` | `/api/collections` | Ya (Bearer) | User / Creator | Menambahkan media ke koleksi pribadi (`201` / `409 Conflict` jika duplikat) |
| `DELETE` | `/api/collections/{media}` | Ya (Bearer) | User / Creator | Menghapus media dari koleksi pribadi (`200` / `404`) |
| `GET` | `/api/ratings` | Ya (Bearer) | User / Creator | Menampilkan seluruh rating pribadi milik pengguna aktif (`200` / `401`) |
| `POST` | `/api/ratings` | Ya (Bearer) | User / Creator | Membuat rating baru skor integer `1–5` untuk 1 media (`201` / `409 Conflict` duplikat / `422` validasi / `401`) |
| `PUT` atau `PATCH` | `/api/ratings/{rating}` | Ya (Bearer) | Pemilik Rating | Mengubah skor rating milik sendiri (`200` / `403` bukan pemilik / `422` / `404`) |
| `DELETE` | `/api/ratings/{rating}` | Ya (Bearer) | Pemilik Rating | Menghapus rating milik sendiri (`200` / `403` bukan pemilik / `404`) |
| `GET` | `/api/creator/media` | Ya (Bearer) | Creator | Menampilkan seluruh daftar konten di Creator Studio (`200` / `401` / `403`) |
| `POST` | `/api/creator/media` | Ya (Bearer) | Creator | Membuat konten baru + upload gambar cover ke disk `public` (`201` / `422` / `403`) |
| `GET` | `/api/creator/media/{media}` | Ya (Bearer) | Creator | Mengambil detail konten di Creator Studio (`200` / `403` / `404`) |
| `PATCH` atau `POST` (`_method=PATCH`) | `/api/creator/media/{media}` | Ya (Bearer) | Creator | Memperbarui konten dan/atau mengganti gambar cover (`200` / `422` / `403`) |
| `DELETE` | `/api/creator/media/{media}` | Ya (Bearer) | Creator | Menghapus konten beserta file cover lokal (`200` / `403` / `404`) |

Import file [postman/FlipPlay.postman_collection.json](postman/FlipPlay.postman_collection.json) ke Postman (**30 request** dalam 5 folder, termasuk folder `5. User Ratings (B1 UAP)` dan skenario login lintas portal) untuk langsung menguji seluruh endpoint di atas beserta skenario failure `401`, `403`, `404`, `409`, dan `422`.

---

## Catatan Pasca-UAP

- **Fitur Development Challenge UAP (`B1 - Rating: Media Rating Management`):**
  - Backend: migrasi tabel `ratings` (`unique(['user_id', 'media_id'])`), model `Rating` serta relasi `hasMany` pada `User` dan `Media`, Form Request `StoreRatingRequest` & `UpdateRatingRequest` (validasi integer `1–5`), `RatingResource`, `RatingController` (CRUD terproteksi JWT, `user_id` diambil dari token aktif, transaksi + `lockForUpdate` untuk mencegah duplikat `409`, serta proteksi kepemilikan `403`), dan 4 route API di bawah middleware `auth:api`.
  - Frontend: menu & halaman **Rating Saya** (`#ratings`), modal input/ubah skor `1–5` (`Sangat Buruk`–`Sangat Baik`), sinkronisasi tombol **Beri Rating** / **★ X/5** pada katalog `#catalog`, serta perlindungan route `#ratings` untuk pengguna yang sudah login.
  - Pengujian: Postman Collection (`postman/FlipPlay.postman_collection.json`, 30 request termasuk folder `5. User Ratings (B1 UAP)`) dan PHPUnit Feature Test (`backend/tests/Feature/FlipPlayApiTest.php`).
  - Pengembangan pendukung sebelum/sekitar challenge: pemisahan dual login (`Login User` & `Admin / Creator` dengan pengecekan `expected_role` dan akun creator `abu@gmail.com`), serta perluasan menjadi **13 Aura** dengan **18 judul media** dan 18 aset cover lokal unik di `backend/database/seeders/assets/covers/`.
- **Kendala / Implementasi Belum Selesai:**
  - Tidak ada fitur wajib `B1 - Rating` yang belum selesai atau terkendala. Seluruh skenario backend, integrasi frontend, build Vite, dan pengujian API Postman telah diverifikasi berjalan baik.
  - *Catatan ruang lingkup & konfigurasi:* sesuai ketentuan teknis challenge `B1`, tidak ada fitur perhitungan rata-rata, statistik, atau peringkat media. File konfigurasi sensitif (`backend/.env`, `frontend/.env`) sengaja dikecualikan melalui `.gitignore` agar kredensial database dan secret key tidak ikut tersimpan di repositori; silakan salin dari `.env.example` saat instalasi lokal.
