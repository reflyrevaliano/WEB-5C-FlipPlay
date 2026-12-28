# FlipPlay

Aplikasi web katalog dan streaming Anime/Drama sekaligus bacaan Manga/Light Novel untuk Praktikum Pemrograman Web 5C (Modul 1–6) dan UAP (`B1 - Rating: Media Rating Management`).

## Teknologi

- Frontend: HTML5, Tailwind CSS v4, JavaScript (ES Modules), Vite
- Modul 3 (CLI): PHP 8.3 OOP
- Backend API: Laravel 13, Eloquent ORM, JWT Auth (`php-open-source-saver/jwt-auth`), Form Request, API Resource, CORS
- Database: MySQL (XAMPP/Laragon) atau SQLite
- Testing: Postman Collection v2.1 & PHPUnit

## Struktur Folder

```text
WEB-5C-FlipPlay/
├── modul-1-landing/     # Landing page statis (HTML5 + Tailwind v4)
├── modul-2-vibe-grid/   # Toggle navbar, validasi form, The Vibe Grid (Jikan API)
├── modul-3-oop-cli/     # Prototype OOP PHP lewat CLI
├── backend/             # Laravel REST API (Auth JWT, RBAC, upload cover, rating)
├── frontend/            # Frontend terintegrasi API Laravel (Vite + Tailwind v4)
├── postman/             # Collection Postman (30 request)
└── README.md
```

## Fitur & Cara Penggunaan

1. **Katalog Media (`#catalog`)**
   - Menampilkan Anime, Drama, Manga, dan Light Novel dari `GET /api/media` lengkap dengan pagination.
   - Mendukung pencarian judul/genre, filter tipe media (`anime`, `drama`, `manga`, `light_novel`), dan 13 filter aura (`High Energy`, `Melancholy`, `Binge Mode`, `Cozy Comfort`, `Mind-Bending`, `Heartwarming`, `Dark Suspense`, `Epic Quest`, `Late Night Chill`, `Plot Twist`, `Nostalgic`, `Laugh Out Loud`, `Healing`) dengan 18 judul bergambar cover lokal.
   - Klik **Detail** pada kartu media untuk melihat sinopsis, info creator, dan daftar user yang menyimpannya.

2. **Dual Login & Register JWT (`#login-user`, `#login-creator`, `#register`)**
   - Form login dipisah menjadi dua portal: **Login User** (`expected_role: "user"`) dan **Admin / Creator** (`expected_role: "creator"`). Jika akun login lewat portal yang salah, backend menolak dengan `403` dan langsung membatalkan token.
   - Registrasi akun baru selalu mendapat role default `user`.
   - Token disimpan di `localStorage` dan dikirim otomatis lewat header `Authorization: Bearer <token>`. Saat logout, token di-invalidate di server.

3. **Koleksi Pribadi (`#collections`)**
   - User yang sudah login bisa menambah media ke koleksi (`POST /api/collections`, duplikat ditolak `409`) dan menghapusnya (`DELETE /api/collections/{media}`).

4. **Creator Studio (`#creator-studio`)**
   - Hanya bisa diakses akun role `creator` (dijaga di frontend dan middleware `role:creator` di backend).
   - Mendukung tambah data (`POST`), edit dengan `_method=PATCH` (`POST`), hapus (`DELETE`), validasi `422`, dan upload cover ke storage `public`.

5. **Rating Pribadi Media — Challenge B1 (`#ratings`)**
   - User yang login (`user` maupun `creator`) bisa memberi, melihat, mengubah, dan menghapus rating pribadi dengan skor bilangan bulat `1–5` (`1 = Sangat Buruk` sampai `5 = Sangat Baik`).
   - Cara pakai: klik **Beri Rating** (atau tombol `★ X/5` kalau sudah pernah menilai) langsung dari kartu di `#catalog`, pilih nilai `1–5` di modal, lalu simpan. Semua rating pribadi juga bisa diubah atau dihapus lewat menu **Rating Saya** (`#ratings`).
   - Aturan utama:
     - Skor wajib integer `1–5` (nilai seperti `0`, `6`, atau `3.5` ditolak `422`).
     - 1 user hanya bisa punya 1 rating per media (constraint unik `(user_id, media_id)` di tabel `ratings`, duplikat ditolak `409`).
     - `user_id` diambil dari token JWT aktif, jadi field `user_id` dari body request diabaikan.
     - User hanya bisa melihat, mengubah, dan menghapus rating miliknya sendiri (akses ke rating orang lain ditolak `403`, termasuk oleh `creator`).
     - Tidak menghitung rata-rata, statistik, atau ranking media.

## Akun Demo (Seeder)

| Role | Email | Password | Portal |
| :--- | :--- | :--- | :--- |
| User | `user@flipplay.test` | `password123` | Login User |
| Admin / Creator | `abu@gmail.com` | `abubakar` | Admin / Creator |

## Cara Menjalankan

Prasyarat: PHP >= 8.3, Composer, Node.js, npm, dan MySQL (XAMPP/Laragon) atau SQLite.

### 1. Backend (`backend/`)

```bash
cd backend
composer install
cp .env.example .env
```

Buat database `flipplay_uap_db` di phpMyAdmin (atau sesuaikan `DB_DATABASE` di `backend/.env`). Untuk coba cepat tanpa MySQL, ganti ke `DB_CONNECTION=sqlite`. File `.env` jangan di-commit ke Git.

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay_uap_db
DB_USERNAME=root
DB_PASSWORD=
```

Lanjut generate key, migrasi + seeder, link storage, dan jalankan server:

```bash
php artisan key:generate
php artisan jwt:secret
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Seeder otomatis menyalin 18 file cover dari `backend/database/seeders/assets/covers/` ke `storage/app/public/covers/`, jadi gambar langsung tampil tanpa internet. Backend berjalan di `http://127.0.0.1:8000`.

Untuk menjalankan feature test:

```bash
php artisan test
```

### 2. Frontend (`frontend/`)

```bash
cd frontend
npm install
cp .env.example .env
```

Pastikan isi `frontend/.env`:

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

Jalankan server dev Vite:

```bash
npm run dev
```

Frontend berjalan di `http://localhost:5173`.

### 3. Arsip Modul 1–3

- **Modul 1 (`modul-1-landing/`):** `npm install && npm run build`, lalu buka `src/index.html`.
- **Modul 2 (`modul-2-vibe-grid/`):** `npm install && npm run build`, lalu buka `src/index.html` lewat Live Server.
- **Modul 3 (`modul-3-oop-cli/`):** jalankan `php index.php`.

## Endpoint API

| Method | Endpoint | Auth | Akses | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Tidak | Publik | Register akun baru, role otomatis `user` (`201` / `422`) |
| `POST` | `/api/auth/login` | Tidak | Publik | Login JWT, dukung `expected_role` (`200` / `401` / `403` salah portal) |
| `GET` | `/api/auth/me` | Ya | User / Creator | Profil user dari token aktif (`200` / `401`) |
| `POST` | `/api/auth/logout` | Ya | User / Creator | Invalidate token JWT (`200` / `401`) |
| `GET` | `/api/media` | Tidak | Publik | List media + search, filter `type`/`aura`, pagination (`200`) |
| `GET` | `/api/media/{media}` | Tidak | Publik | Detail media beserta `creator` dan `collectors` (`200` / `404`) |
| `GET` | `/api/collections` | Ya | User / Creator | Daftar koleksi pribadi (`200` / `401`) |
| `POST` | `/api/collections` | Ya | User / Creator | Tambah ke koleksi (`201` / `409` duplikat) |
| `DELETE` | `/api/collections/{media}` | Ya | User / Creator | Hapus dari koleksi (`200` / `404`) |
| `GET` | `/api/ratings` | Ya | User / Creator | Daftar rating milik user aktif (`200` / `401`) |
| `POST` | `/api/ratings` | Ya | User / Creator | Tambah rating skor `1–5` (`201` / `409` duplikat / `422` / `401`) |
| `PUT` / `PATCH` | `/api/ratings/{rating}` | Ya | Pemilik | Ubah skor rating sendiri (`200` / `403` / `422` / `404`) |
| `DELETE` | `/api/ratings/{rating}` | Ya | Pemilik | Hapus rating sendiri (`200` / `403` / `404`) |
| `GET` | `/api/creator/media` | Ya | Creator | List konten di Creator Studio (`200` / `401` / `403`) |
| `POST` | `/api/creator/media` | Ya | Creator | Tambah konten + upload cover (`201` / `422` / `403`) |
| `GET` | `/api/creator/media/{media}` | Ya | Creator | Detail konten di Creator Studio (`200` / `403` / `404`) |
| `PATCH` / `POST` (`_method=PATCH`) | `/api/creator/media/{media}` | Ya | Creator | Update konten dan/atau ganti cover (`200` / `422` / `403`) |
| `DELETE` | `/api/creator/media/{media}` | Ya | Creator | Hapus konten beserta cover lokal (`200` / `403` / `404`) |

Collection Postman tersedia di [postman/FlipPlay.postman_collection.json](postman/FlipPlay.postman_collection.json) (30 request dalam 5 folder). Jalankan request `Logout User` paling akhir supaya `user_token` tetap aktif saat menguji folder Koleksi dan Rating.

## Catatan Pasca-UAP

- **Fitur baru (Challenge B1 - Rating: Media Rating Management):**
  - Migrasi tabel `ratings` dengan constraint unik `(user_id, media_id)`, model `Rating`, relasi `hasMany` di `User` dan `Media`, validasi integer `1–5` di `StoreRatingRequest` dan `UpdateRatingRequest`, `RatingResource`, serta `RatingController` (CRUD dengan `user_id` dari JWT, cek duplikat `409`, dan cek kepemilikan `403`).
  - Integrasi frontend di halaman **Rating Saya** (`#ratings`), modal beri/ubah/hapus rating `1–5`, dan sinkronisasi status tombol rating di kartu katalog `#catalog`.
  - Pengujian ditambahkan di `postman/FlipPlay.postman_collection.json` (folder `5. User Ratings (B1 UAP)`) dan `backend/tests/Feature/FlipPlayApiTest.php`.
  - Pembaruan lain yang ikut dikerjakan: pemisahan login User & Admin/Creator (`abu@gmail.com`) serta penambahan 10 aura baru (total 13 aura dan 18 media dengan cover lokal unik).
- **Bagian yang belum selesai / kendala:**
  - Tidak ada bagian wajib `B1 - Rating` yang belum selesai atau masih error.
  - Perhitungan rata-rata, statistik, dan ranking media memang tidak dibuat karena di luar ketentuan challenge B1.
