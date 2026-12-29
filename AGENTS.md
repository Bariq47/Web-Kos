# AGENTS.md

Laravel 10.48 (kost/boarding-house) + PostgreSQL + Blade/Vite. **Docker adalah lingkungan utama** (PHP 8.2). Backend lengkap: REST API v1 (`/api/v1`, Sanctum token) + frontend baru (Tailwind via CDN, Stitch design, "Website Kos") yang mengonsumsi API lewat JS fetch.

## Komunikasi & prinsip kerja

- Jawab dalam **Bahasa Indonesia yang natural dan sederhana** (detail gaya: `docs/04-INSTRUCTIONS.md`). Mulai dari inti jawaban, jangan bertele-tele.
- Ikuti `docs/Development-Principle.md`: perubahan sekecil mungkin, ikuti arsitektur existing, verifikasi dengan test aktual sebelum mengklaim selesai.
- **Perubahan besar dikerjakan per kelompok/tahap dan berhenti untuk verifikasi user sebelum lanjut** — jangan langsung mengerjakan semua tahap sekaligus.
- Dokumentasi lengkap bernomor sesuai urutan dibuat di `docs/`: `01` README, `02` panduan agen, `03` Docker/seeder/alur, `04` gaya komunikasi, `05` login/middleware & rancangan role, `06` progress role pemilik, `07` kontrak API, `08` alur API, `09` prompt frontend (Stitch). Plus `docs/Development-Principle.md` (prinsip rekayasa).

## Menjalankan & memverifikasi

```bash
docker compose up --build -d        # code di-bake ke image (tanpa bind-mount): rebuild setiap ubah kode
# http://localhost:8060  (web) | Postgres dari host: localhost:5440 | internal: db:5432
docker compose exec app php artisan test
docker compose exec app php artisan test --filter=test_pemilik_only_sees_own_kosts
docker compose exec app php artisan migrate:fresh --seed   # RESET total DB dev
docker compose exec app php artisan route:list --path=api
```

- Entrypoint `app` otomatis `key:generate` (bila kosong) + `migrate` + `db:seed` + `storage:link`, semua idempotent. Volume `app_storage` dipakai bersama `app` & `web`.
- Format port compose adalah `host:container` — angka kanan tetap (`80` nginx, `5432` Postgres), hanya kiri yang boleh diganti.

## Jebakan yang paling sering kena

- **PHP host 8.5 tidak kompatibel** dengan `composer.lock` (package mengunci PHP <8.4): `composer install` di host *pasti gagal*. Jangan `composer update` atau `--ignore-platform-req` untuk mengatasinya. Kerjakan di Docker. Warning editor `Call to unknown method ...::middleware()` artinya `vendor/` tidak ada di host (hanya di container) — runtime terbukti benar (`/home` redirect `/login`), abaikan atau copy `vendor` dari container untuk indexing IDE.
- **`phpunit.xml` wajib mempertahankan `force="true"` + entri `<server>`** untuk `DB_CONNECTION`/`DB_DATABASE` (sqlite `:memory:`). Tanpa itu env `pgsql` dari compose menang di `$_SERVER` dan `RefreshDatabase` mengosongkan DB dev PostgreSQL.
- **Pint gagal pada file lama** (`app/Models/*`, `AdminController`, `User` — issue separasi atribut pra-eksisting). Format hanya file yang kamu ubah; jangan format massal.
- Semua view memakai `@vite` → butuh `public/build` (otomatis di stage Docker `assets`; di host: `npm ci && npm run build`).
- Upload foto kost disimpan **dua kali** di `AdminController`/`PemilikKostController` (`store('public/files/DocumentPhotoKost')` + `move('resources/images/photoKost', ...)`); view membaca `storage/files/DocumentPhotoKost/{encrypted_photoname}`.
- `.env` berisi `APP_KEY` asli: jangan pernah tempel ke chat/commit.

## Auth, role, dan data

- Role: `admin` | `penyewa` | `pemilik`. Registrasi publik **selalu** `penyewa` (`RegisterController::create` mengabaikan input role) — jangan pernah menerima role dari request publik. Akun admin/pemilik hanya dari seeder atau CRUD user oleh admin.
- Login memakai **email**. Redirect per role terpusat di `User::dashboardRouteName()` (dipakai `LoginController` & `RedirectIfAuthenticated`). `RoleMiddleware` sudah variadic: guest → `/login`, role salah → redirect `/` (bukan 403).
- Admin: akses penuh termasuk CRUD user. Pemilik: hanya kost miliknya — dijamin query ter-scope `kosts.owner_id` **dan** `KostPolicy` (admin bypass). Penyewa: booking/wishlist hanya miliknya sendiri.
- Jangan buat migration `create_users_table` baru: migration duplikat 2014 sudah dihapus. Skema kanonis migration 2024 (enum sekarang termasuk `pemilik`) + migration lanjutan `170000` (ganti check constraint `users_role_check` di PG untuk DB lama — enum PG di sini adalah varchar+check, bukan tipe native) dan `170001` (`owner_id` nullable, `nullOnDelete`).
- Seeder idempotent; akun demo (password `password`): `admin@`, `penyewa@`, `pemilik1@`, `pemilik2@tubesframework.test`. Kost Melati & Mawar milik pemilik1, Anggrek milik pemilik2.

## API & frontend baru

- **API v1 sudah lengkap** (`docs/07-API-CONTRACT.md` status ✅ semua kelompok). Auth Sanctum (login → token `role:*`), katalog, booking, wishlist, pemilik, admin, payment. Format: sukses `{data}`/`{data,meta}`, galat `{code,message,errors}` (code: `unauthenticated`/`forbidden`/`not_found`/`invalid_state`/`validation_failed`/`too_many_requests`).
- **Frontend baru** (`resources/views/frontend/*`) memakai Stitch HTML (Tailwind via CDN) dengan design system "Crisp Architectural". Token di `localStorage` (`kos_token`/`kos_user`); login di `/masuk`, register `/daftar`, dashboard `/penyewa` `/pemilik` `/admin`. Setiap halaman `<body data-page="...">` memicu API wiring lewat inline script.
- `resources/js/api.js` = klien API (base `/api/v1`, 401 otomatis redirect `/masuk`). Halaman Stitch memakai `fetch()` langsung ke API. Jangan buat fetch terpisah per halaman tanpa alasan.
- `layouts/stitch.blade.php` = layout Tailwind CDN + design system + dark mode. Semua halaman frontend memakai layout ini.
- UI lama (Blade server-rendered `homee`, `admin/*`, `penyewa/*`, `auth/*` + web controller session) **masih ada dan jalan** untuk kompatibilitas; jangan hapus. Frontend baru hidup berdampingan.
- `GET /admin/payments` adalah tambahan kecil di luar kontrak awal (dibutuhkan halaman admin untuk verifikasi pembayaran); tercatat di `docs/07-API-CONTRACT.md`.
- Folder `website-kos/` berisi mockup HTML Tailwind dari Stitch (referensi desain, gitignored, tidak dipakai runtime). Folder `docs/` dan `website-kos/` juga gitignored.
