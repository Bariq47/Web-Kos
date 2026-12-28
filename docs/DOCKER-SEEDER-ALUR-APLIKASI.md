# Docker, Seeder, dan Alur Aplikasi — TubesFramework2

Dokumen ini menjelaskan tiga hal: bagaimana aplikasi dijalankan dengan Docker, data apa yang dibuat seeder, dan bagaimana alur aplikasi bekerja dari request masuk sampai data tersimpan. Konteks tambahan (gotcha, perilaku routing) ada di [AGENTS.md](AGENTS.md).

---

## 1. Docker

### 1.1 Gambaran arsitektur

`docker-compose.yml` menjalankan 3 service:

| Service | Image / sumber | Peran | Port (dari host) |
|---|---|---|---|
| `web` | target `web` di `Dockerfile` (nginx:alpine) | Menyajikan file statis dari `public/` (termasuk hasil build Vite di `public/build` dan foto lewat symlink `public/storage`), selain itu meneruskan request PHP ke `app:9000` | `8060` (`APP_PORT`) |
| `app` | target `app` di `Dockerfile` (php:8.2-fpm-bookworm) | Menjalankan Laravel (php-fpm), sudah berisi `vendor/`, kode aplikasi, dan asset frontend | — (internal saja) |
| `db` | `postgres:16-alpine` | Database PostgreSQL, healthcheck `pg_isready` | `5440` (`DB_FORWARD_PORT`) |

```mermaid
flowchart LR
    Browser -->|http://localhost:8060| web
    web -->|"fastcgi :9000"| app
    app -->|"pgsql db:5432"| db
    app --> vol1[("volume app_storage<br/>storage/app/public")]
    web -->|"baca saja"| vol1
    db --> vol2[("volume pgdata<br/>/var/lib/postgresql/data")]
```

### 1.2 Isi `Dockerfile`

1. **Stage `assets`** (Node 20-alpine): `npm ci`, lalu `npm run build` untuk membuat `public/build` (semua view memakai `@vite(...)`, jadi manifest ini wajib ada).
2. **Stage `app`** (PHP 8.2-fpm): install ekstensi `pdo_pgsql`, `pdo_sqlite` (untuk phpunit), `mbstring`, `bcmath`, `gd`, `zip`, `exif`, `pcntl`; `composer install` (termasuk dev supaya `php artisan test`/`pint` bisa jalan di container); copy seluruh kode; copy `public/build` dari stage assets; buat `.env` dari `.env.example`.
3. **Stage `web`** (nginx:alpine): copy `public/` dari stage `app`, pasang konfigurasi `docker/nginx/default.conf`, dan buat symlink `public/storage → ../storage/app/public`.

### 1.3 Entrypoint (`docker/entrypoint.sh`)

Setiap container `app` start, entrypoint menjalankan urutan ini secara otomatis:

1. Jika `.env` belum ada, copy dari `.env.example`.
2. Jika `APP_KEY` masih kosong, jalankan `php artisan key:generate`.
3. Tunggu PostgreSQL siap (`pg_isready`, memakai `DB_HOST`/`DB_PORT` dari environment compose; `depends_on: service_healthy` juga membantu).
4. `php artisan migrate --force`
5. `php artisan db:seed --force`
6. `php artisan storage:link` (agar foto yang di-upload bisa diakses lewat URL `/storage/...`)
7. `chown` folder `storage` & `bootstrap/cache` ke `www-data`, lalu `exec php-fpm`.

Semua langkah di atas idempotent — restart container tidak akan menggandakan data.

### 1.4 Volume

| Volume | Dipakai | Isi |
|---|---|---|
| `pgdata` | `db` | Data PostgreSQL. Hilang hanya jika `docker compose down -v`. |
| `app_storage` | `app` (rw) dan `web` (ro) | Folder `storage/` aplikasi, termasuk foto upload di `app/public/files/DocumentPhotoKost`. Dipakai bersama supaya nginx bisa menyajikan foto yang ditulis php-fpm. |

> **Penting:** kode aplikasi *dibakar ke image*, bukan di-bind-mount. Setelah mengubah kode PHP/Blade/JS, perubahan **tidak** otomatis masuk container — jalankan `docker compose up --build` lagi.

### 1.5 Perintah-perintah Docker

```bash
docker compose up --build -d     # build + jalan (sekali / setelah ubah kode)
docker compose up -d             # jalan lagi tanpa build
docker compose ps                # status service
docker compose logs -f app       # log php-fpm/Laravel (web & db juga bisa)
docker compose down              # berhenti, data DB tetap ada
docker compose down -v           # berhenti DAN menghapus semua data (mulai dari nol)

docker compose exec app php artisan test
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan tinker
docker compose exec db psql -U postgres -d tubesframework
```

Port bisa diganti lewat environment (shell atau `.env` project): `APP_PORT=8090 docker compose up -d`, `DB_FORWARD_PORT=5440 ...`.

### 1.6 Troubleshooting Docker

| Gejala | Penyebab & solusi |
|---|---|
| Edit kode tidak berpengaruh di aplikasi | Image belum di-build ulang: `docker compose up --build -d` |
| Port 8060/5440 sudah dipakai aplikasi lain | Ganti `APP_PORT` / `DB_FORWARD_PORT` seperti di atas |
| Data demo berubah/hilang semua | Volume terhapus (`down -v`) — jalankan `docker compose up -d`, entrypoint akan migrate + seed ulang |
| `Vite manifest not found` | Berarti image dibangun tanpa stage assets; build ulang dengan `docker compose build` (atau di host: `npm ci && npm run build`) |
| Container `app` restart terus | Cek `docker compose logs app` — biasanya gagal koneksi ke Postgres (cek service `db` sehat) atau error migrasi |

---

## 2. Seeder

### 2.1 File dan tanggung jawabnya

| File | Isi |
|---|---|
| `database/seeders/DatabaseSeeder.php` | Titik masuk: memanggil `UserSeeder` lalu `KostSeeder` |
| `database/seeders/UserSeeder.php` | Membuat 2 akun login (**admin** dan **penyewa**) |
| `database/seeders/KostSeeder.php` | Membuat 3 kost, 7 kamar, dan 1 booking contoh |

### 2.2 Data yang dihasilkan

**Akun** (`UserSeeder`, login memakai **email**):

| Role | Username | Email | Password default |
|---|---|---|---|
| `admin` | `admin` | `admin@tubesframework.test` | `password` |
| `penyewa` | `penyewa` | `penyewa@tubesframework.test` | `password` |

Password bisa dioverride lewat env `ADMIN_USERNAME`/`ADMIN_EMAIL`/`ADMIN_PASSWORD` dan `PENYEWA_USERNAME`/`PENYEWA_EMAIL`/`PENYEWA_PASSWORD`. **Ganti password default sebelum dipakai sungguhan.**

Alasan admin dibuat lewat seeder: proses registrasi publik (`RegisterController`) selalu menyimpan user baru dengan `role = 'penyewa'`, jadi tidak ada cara dari UI untuk menjadi admin — pilihan lain adalah update manual di database.

**Kost & kamar** (`KostSeeder`):

| Kost | Alamat | Kamar (harga/bulan) |
|---|---|---|
| Kost Melati | Jl. Melati No. 10, Bandung | A1 Rp750rb (tersedia), A2 Rp750rb (**tidak tersedia**), A3 Rp950rb (tersedia) |
| Kost Anggrek | Jl. Anggrek No. 5, Jakarta Selatan | B1 Rp1.5jt, B2 Rp1.5jt (keduanya tersedia) |
| Kost Mawar | Jl. Mawar No. 21, Yogyakarta | C1 Rp500rb, C2 Rp600rb (keduanya tersedia) |

Seeder juga membuat **1 booking contoh** berstatus `confirmed` milik user penyewa demo pada kamar pertama (Kost Melati A1), dengan `booking_date` hari ini, mulai 7 hari lagi, selama 1 bulan. Booking ini baru data di database — belum ada halaman yang menampilkannya.

### 2.3 Kenapa seeder aman dijalankan berulang kali

Seeder bersifat **idempotent**, karena entrypoint Docker menjalankannya di setiap container start:

- User: `User::firstOrCreate` berdasarkan email — tidak dibuat ganda dan **password yang sudah diganti tidak akan direset**.
- Kost: `Kost::updateOrCreate` berdasarkan nama.
- Kamar: `Room::updateOrCreate` berdasarkan `kost_id` + `room_name`.
- Booking: `updateOrCreate` berdasarkan kamar + user + tanggal booking.

### 2.4 Menjalankan seeder secara manual

```bash
docker compose exec app php artisan db:seed                 # tambah data demo (tidak menghapus yang lama)
docker compose exec app php artisan migrate:fresh --seed    # kosongkan DB, migrate, lalu seed dari nol
docker compose exec app php artisan db:seed --class=KostSeeder   # hanya satu seeder
```

Di luar Docker sama saja tanpa awalan `docker compose exec app`: `php artisan db:seed` (butuh PostgreSQL lokal sesuai `.env`).

---

## 3. Alur Aplikasi

### 3.1 Peta route & aktor

| Route / nama | Aktor | Fungsi |
|---|---|---|
| `GET /` | semua | Halaman depan (`homee.blade.php`) |
| `GET /homee` (nama `home`) | semua | Sama seperti `/`, lewat `HomeeController` |
| `GET/POST /register`, `/login` (`Auth::routes()`) | guest | Daftar & masuk |
| `GET /home` | user login (`auth`) | Dashboard bawaan `laravel/ui` (`HomeController`) — legacy, bukan dashboard utama |
| `Route::resource('dashboard-admin', AdminController)` + `exportPdf{id}`, `daftarUser`, `exportUser` | `role:admin` | Kelola kost/kamar, daftar user, export PDF |
| `Route::resource('dashboard-penyewa', PenyewaController)` | `role:penyewa` | Halaman penyewa; saat ini baru `index` yang berfungsi |
| `GET /api/user` | token Sanctum | Satu-satunya API; praktis belum dipakai |

### 3.2 Alur request (dari browser sampai database)

```mermaid
flowchart TD
    A["Browser"] --> B["nginx (web)<br/>public/ + try_files"]
    B -->|"file .php"| C["php-fpm (app)<br/>public/index.php"]
    B -->|"statis: build Vite, /storage"| static_out["File statis ke browser"]
    C --> D["Kernel: middleware web<br/>(session, CSRF, cookie)"]
    D --> E["routes/web.php + RoleMiddleware"]
    E --> F["Controller"]
    F --> G[("PostgreSQL via Eloquent")]
    F --> H["Blade view + @vite<br/>+ SweetAlert alert"]
    H --> A
```

### 3.3 Alur autentikasi & peran (role)

```mermaid
flowchart TD
    G["Guest buka /"] --> L["Login (/login, pakai email)"]
    G --> R["Register (/register:<br/>username, email, password)"]
    R -->|"role dipaksa 'penyewa'"| Hp["Redirect /homee"]
    L --> Auth{"LoginController::<br/>authenticated() cek role"}
    Auth -->|"admin"| DA["dashboard-admin.index"]
    Auth -->|"penyewa"| DP["dashboard-penyewa.index"]
    DA --> RM_admin{"RoleMiddleware<br/>role:admin"}
    DP --> RM_pen{"RoleMiddleware<br/>role:penyewa"}
    RM_admin -->|"tidak cocok"| redir1["Redirect /"]
    RM_pen -->|"tidak cocok"| redir1
    RM_admin -->|"guest"| redir2["Redirect /login"]
```

Catatan perilaku yang tidak biasa:

- `RoleMiddleware` (alias `role` di `App\Http\Kernel`): belum login → redirect **`/login`**; sudah login tapi role salah → redirect **`/`** (bukan halaman 403).
- Login memakai field **email** (default trait `AuthenticatesUsers`), walaupun registrasi juga meminta `username`.
- Nama route **`home` dipakai dua kali** (`/homee` dan `/home`), jadi jangan mengandalkannya di kode baru.
- Route export PDF kost tertulis `exportPdf{id}` tanpa garis miring.

### 3.4 Alur fitur admin (mengelola kost)

1. Admin membuka `dashboard-admin` → `AdminController@index` memuat `Kost::with('rooms')` ke tabel DataTables di `admin/index.blade.php` (foto ditampilkan hanya jika `encrypted_photoname` terisi).
2. **Tambah** (`store`): form divalidasi (pesan error berbahasa Indonesia). File gambar disimpan **dua kali**: via `store('public/files/DocumentPhotoKost')` (yang nanti diserve lewat symlink `public/storage`) dan via `move('resources/images/photoKost', nama_asli)`. Lalu dibuat `Kost`, dan dari form yang sama dibuat satu `Room` pertama miliknya. Berhasil → flash SweetAlert → redirect `dashboard-admin.index`.
3. **Edit** (`update`): memperbarui kost, mengganti foto bila ada file baru, dan memperbarui kamar pertamanya (`Room::where('kost_id', ...)->first()`, dibuat baru bila belum ada).
4. **Hapus** (`destroy`): menghapus kost (cascade di level database ikut menghapus kamar, booking, dll. yang bergantung).
5. **Export PDF**: `downloadPDF` dan `exportUser` memakai facade `PDF` (DomPDF) untuk me-render view `admin/pdf` dan `admin/exportUserPdf` menjadi file yang diunduh (`kost_details.pdf` / `user.pdf`).
6. **Daftar user** (`showUser`): tabel semua user di `admin/daftarUser`.

### 3.5 Alur sisi penyewa

`PenyewaController@index` memuat kost beserta kamarnya ke `penyewa/index.blade.php`: nama & alamat kost, deskripsi, harga kamar, status ketersediaan ("Tersedia"/"Tidak Tersedia"), deskripsi kamar, dan foto bila ada. Method resource lain (`create`, `store`, `show`, `edit`, `update`, `destroy`) masih stub kosong — jadi penyewa saat ini hanya bisa melihat daftar, belum bisa booking dari UI.

### 3.6 Model data & relasinya

```mermaid
erDiagram
    User ||--o{ Booking : "membuat (penyewa)"
    User ||--o{ Report : "menulis (admin_id)"
    Kost ||--o{ Room : "memiliki"
    Room ||--o{ Booking : "dipesan"
    Room ||--o{ Wishlist : "disukai"
    Booking ||--o{ Payment : "dibayar"
    Payment ||--o{ Invoice : "berinvoice"
    User ||--o{ Wishlist : "menyimpan"
```

| Model | Tabel | Kolom penting | Relasi |
|---|---|---|---|
| `User` | `users` | `username`, `email`, `role` (`admin`/`penyewa`) | `hasMany` Booking, Wishlist, Report (`admin_id`) |
| `Kost` | `kosts` | `name`, `address`, `description`, `original_photoname`, `encrypted_photoname` | `hasMany` Room |
| `Room` | `rooms` | `kost_id`, `room_name`, `price`, `availability`, `description` | `belongsTo` Kost; `hasMany` Booking, Wishlist |
| `Booking` | `bookings` | `room_id`, `user_id`, tanggal-tanggal, `status` (`pending`/`confirmed`/`cancelled`) | `belongsTo` Room & User; `hasMany` Payment |
| `Payment` | `payments` | `booking_id`, `amount`, `payment_date`, `status` | `belongsTo` Booking; `hasOne` Invoice |
| `Invoice` | `invoices` | `payment_id`, `invoice_date`, `amount`, `status` | `belongsTo` Payment |
| `Wishlist` | `wishlist` (singular!) | `user_id`, `room_id` | `belongsTo` User & Room |
| `Report` | `reports` | `admin_id`, `report_data` | `belongsTo` User sebagai admin |

Hanya `User`, `Kost`, dan `Room` yang benar-benar dipakai alur UI saat ini (ditambah `Booking` oleh seeder). Sisanya fondasi untuk fitur lanjutan: booking oleh penyewa → pembayaran → invoice, wishlist, dan laporan admin.

---

## 4. Ringkasan file penting

| File | Fungsi |
|---|---|
| `Dockerfile`, `docker-compose.yml`, `docker/entrypoint.sh`, `docker/nginx/default.conf` | Infrastruktur Docker (lihat bagian 1) |
| `database/seeders/*.php` | Data demo & akun awal (lihat bagian 2) |
| `routes/web.php` | Peta route utama (lihat 3.1) |
| `app/Http/Controllers/AdminController.php` / `PenyewaController.php` | Logika dua dashboard |
| `app/Http/Controllers/Auth/*.php` | Login/register bawaan `laravel/ui` + redirect per role |
| `app/Http/Middleware/RoleMiddleware.php` | Penjaga route `role:admin` & `role:penyewa` |
| `app/Models/*.php` | Model Eloquent (lihat 3.6) |
| `config/database.php` | Konfigurasi PostgreSQL (default sekarang `pgsql`) |
| `docs/AGENTS.md` | Panduan agen: gotcha, perintah, dan hal yang harus dihindari |
