# TubesFramework2 — Ringkasan & Panduan Agen

## Ringkasan project

Aplikasi web **kost (boarding house)** untuk tugas framework: Laravel 10 (PHP 8.2 di Docker), Blade + Vite/Bootstrap 5, auth `laravel/ui`. Domain: `User` (`role`: `admin`|`penyewa`) → `Kost` → `Room` → `Booking` → `Payment` → `Invoice`, plus `Wishlist` dan `Report`.

Yang benar-benar jalan hanya:

- `AdminController` (`role:admin`): CRUD kost + kamar pertama dari satu form, upload foto, export PDF via DomPDF (`dashboard-admin.exportPdf`, `dashboard-admin.exportUser`), daftar user.
- `PenyewaController` (`role:penyewa`): hanya `index` yang jalan; method resource lain stub kosong.
- `/` → `homee.blade.php`; `Auth::routes()` bawaan.
- Model/migration `Booking`, `Payment`, `Invoice`, `Wishlist`, `Report` ada tapi **belum ada controller/route/view** yang memakainya.
- `routes/api.php` hanya `GET /user` (Sanctum); praktis belum dipakai.

## Database: PostgreSQL (bukan MySQL lagi)

- Driver aktif `pgsql`: `.env.example`, `.env`, dan default `config/database.php`. Image Docker memakai `pdo_pgsql` (host lokal juga butuh ekstensi itu).
- Di Docker host-nya `db:5432`; dari host mesin, Postgres terpublish di `5440` (`DB_FORWARD_PORT`). DB/role default: `tubesframework` / `postgres` / `secret` (override lewat env di `docker-compose.yml`).
- `phpunit.xml` memakai sqlite `:memory:` untuk test. Jangan kembalikan ke MySQL.
- **Jangan tambah migration users ke-3:** file duplikat `2014_10_12_000000_create_users_table.php` sudah dihapus karena tabrakan dengan skema kanonis `2024_06_11_050327_create_users_table.php` (`username`, `role` enum, `email_verified_at`, `remember_token`). Fresh install hanya memakai yang 2024.
- Migration `...161521_change_rooms_id_foreign_key...` punya guard driver: di sqlite FK tidak bisa di-drop. `migrate:fresh --seed` sudah terverifikasi di PostgreSQL 16 **dan** sqlite.

## Docker (cara utama menjalankan)

Ada 3 service: `web` (nginx, `target: web`, port `8060` / `APP_PORT`), `app` (php-fpm 8.2, `target: app`), `db` (postgres:16-alpine).

```bash
docker compose up --build -d   # pertama kali / setelah ubah Dockerfile & kode
docker compose ps
docker compose logs -f app
docker compose down            # data DB tetap di volume pgdata
docker compose down -v         # HAPUS total data DB + storage (mulai dari nol)
```

- Entrypoint `app` (`docker/entrypoint.sh`) otomatis: buat `.env` bila belum ada, `key:generate` bila `APP_KEY` kosong, tunggu Postgres, `migrate --force`, `db:seed`, `storage:link`. Semua idempotent.
- Kode dibakar ke image (**tidak** di-bind-mount): setelah mengubah kode PHP/Blade jalankan `docker compose up --build` lagi, jangan mengira edit di host langsung ter-reflect.
- Volume `app_storage` dipakai bersama `app`+`web` agar foto upload (`storage/app/public/files/DocumentPhotoKost`) bisa diserve nginx lewat symlink `public/storage`.

Verifikasi cepat:

```bash
docker compose exec app php artisan test
docker compose exec app php artisan migrate:fresh --seed
curl -I http://localhost:8060/
```

## Seeder & akun demo

`DatabaseSeeder` memanggil `UserSeeder` + `KostSeeder`, keduanya idempotent (`firstOrCreate`/`updateOrCreate`):

- Admin: `admin@tubesframework.test` / `password` (username `admin`, override `ADMIN_*`)
- Penyewa: `penyewa@tubesframework.test` / `password` (override `PENYEWA_*`)
- 3 kost demo, 7 kamar, 1 booking `confirmed` milik penyewa demo.

Registrasi publik selalu menjadi `penyewa` (`RegisterController::create`), jadi admin **hanya** bisa datang dari seeder atau update DB manual. Ganti password default sebelum dipakai sungguhan.

## Perilaku auth & routing yang tidak intuitif

- Setelah login, `LoginController::authenticated()` mengarahkan admin → `dashboard-admin.index`, penyewa → `dashboard-penyewa.index`.
- `RoleMiddleware` (alias `role` di `App\Http\Kernel`): guest → redirect `/login`, role salah → redirect `/` (bukan 403).
- Nama route `home` dipakai dua kali (`homee` dan `/home`); jangan mengandalkannya.
- Route PDF kost ditulis `exportPdf{id}` tanpa slash.
- Login memakai `email` (bukan `username`) meskipun registrasi meminta keduanya.

## Frontend & frontend build

- Semua view penting memakai `@vite(...)` → butuh `public/build`. Di Docker otomatis dibangun dari stage `assets` (Node 20). Di luar Docker: `npm ci && npm run build`, atau `npm run dev` saat development.
- DataTables di-load lewat npm (`datatables.net-bs5`) dan di-init dari Blade (`admin/index`, `admin/daftarUser`); package PHP `yajra/laravel-datatables-oracle` terinstall tapi tidak dipakai kode.
- Quirk upload di `AdminController::store/update`: file disimpan **dua kali** — `store('public/files/DocumentPhotoKost')` dan `move('resources/images/photoKost', nama_asli)`. View membaca dari `storage/files/DocumentPhotoKost/{encrypted_photoname}`. Hati-hati saat refactoring jalur ini.

## Test & style

- Hanya ada `ExampleTest` (Unit + Feature). Feature test memanggil `/` sehingga butuh Vite manifest: jalankan di dalam container Docker, atau `npm run build` dulu di host.
- Satu test: `php artisan test --filter=test_the_application_returns_a_successful_response`.
- `./vendor/bin/pint --test` **gagal pada file model lama** (8 isu style pra-eksisting di `app/Models/*`). Jangan format massal seluruh repo tanpa diminta; format hanya file yang diubah.

## Gotcha lain

- Host lokal mungkin PHP 8.5; `composer.lock` adalah era Laravel 10/PHP 8.1–8.2. Gunakan Docker (PHP 8.2), jangan debug kegagalan versi di host.
- Isi README bawaan Laravel ada di `docs/README.md`; sumber kebenaran project ini adalah `docs/AGENTS.md`, `docs/DOCKER-SEEDER-ALUR-APLIKASI.md`, dan `docker-compose.yml`. Semua file `.md` project dipusatkan di folder `docs/` — file di root hanya penunjuk agar OpenCode/GitHub tetap menemukannya.
- `.env` asli berisi `APP_KEY`: jangan pernah menempelkannya ke chat/commit.
