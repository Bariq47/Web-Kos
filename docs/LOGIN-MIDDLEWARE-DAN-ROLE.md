# Login, Middleware, dan Rancangan Role Pemilik Kost

> Dokumen ini menjelaskan (1) cara login & middleware bekerja **saat ini**,
> dan (2) apa saja yang perlu ditambah/diubah untuk menambah role **pemilik kost**,
> dengan target: admin = akses penuh, penyewa = booking, pemilik = hanya kost miliknya.

---

## Bagian 1 — Login & middleware saat ini

### 1.1 Fondasi autentikasi

| Komponen | Lokasi | Keterangan |
|---|---|---|
| Guard | `config/auth.php` → `web` (session) | Satu-satunya guard; provider Eloquent ke `App\Models\User` |
| Route auth | `Auth::routes()` di `routes/web.php` | Dari `laravel/ui`: login, logout, register, reset password, verifikasi email |
| Login | `AuthenticatesUsers` trait + `LoginController` | Field login adalah **email** (default trait), bukan username |
| Register | `RegistersUsers` trait + `RegisterController` | `username` + `email` + password terkonfirmasi; **role selalu dipaksa `'penyewa'`** di `create()` — form register tidak punya input role |
| Password reset | `config/auth.php` (`password_reset_tokens`) | Bawaan Laravel, tidak perlu diubah untuk role baru |
| Kolom role | `users.role` enum `['admin', 'penyewa']` (migration 2024) | Disimpan sebagai string; dicek langsung (`$user->role === 'admin'`) di mana-mana |

### 1.2 Alur login sampai redirect

```mermaid
flowchart TD
    A["POST /login (email + password)"] --> B["AuthenticatesUsers::login()<br/>guard web, session dibuat"]
    B --> C["LoginController::authenticated()"]
    C -->|"role = admin"| D["redirect route dashboard-admin.index"]
    C -->|"role = penyewa"| E["redirect route dashboard-penyewa.index"]
    C -->|"role lain/kosong"| F["redirect /"]
```

Catatan:

- Cabang redirect ada di `LoginController::authenticated()` (override trait), bukan di `$redirectTo` (`'/home'` properti itu praktis tidak dipakai karena ada override).
- Setelah register, user diarahkan ke `/homee` (`$redirectTo` di `RegisterController`), bukan ke dashboard penyewa.
- User yang sudah login lalu membuka `/login`/`/register` akan dilempar middleware `guest` ke `RouteServiceProvider::HOME` = **`/home`** (dashboard legacy `HomeController`) — bukan ke dashboard sesuai role. Ini inkonsistensi lama yang perlu disadari (lihat Bagian 2.3).

### 1.3 Middleware yang terlibat (alias di `App\Http\Kernel`)

String middleware group `web` selalu jalan lebih dulu: session, cookie, CSRF, substitute bindings. Di atasnya, per-route:

| Alias | Class | Perilaku |
|---|---|---|
| `guest` | `RedirectIfAuthenticated` | Sudah login → redirect `HOME` (`/home`); belum login → lanjut |
| `auth` | `Authenticate` | Belum login → redirect route `login`; sudah login → lanjut |
| `role` | `App\Http\Middleware\RoleMiddleware` | Belum login → redirect `/login`; sudah login tapi **role tidak cocok → redirect `/`** (bukan 403). Mendukung banyak role sekaligus: `role:admin,pemilik` |

Di controller: `LoginController` memakai `guest` (kecuali logout) + `auth` khusus logout; `RegisterController` memakai `guest`; `HomeController` memakai `auth` di constructor.

### 1.4 Route yang terproteksi saat ini

| Route | Middleware | Siapa yang masuk |
|---|---|---|
| `/home` | `auth` | Semua user login (legacy) |
| `dashboard-admin.*` + export PDF + `daftarUser`/`exportUser` | `role:admin` | Admin — saat ini **hanya melihat daftar user**, belum ada CRUD user |
| `dashboard-penyewa.*` | `role:penyewa` | Penyewa — saat ini hanya `index` (daftar kost) yang jalan |

### 1.5 Risiko yang relevan untuk pengembangan berikutnya

- `role` ada di `$fillable` model `User`. Aman selama tidak ada controller yang `User::create($request->all())` — registrasi saat ini mengisi role secara eksplisit. CRUD user baru oleh admin **wajib** memvalidasi role dari daftar yang diizinkan, tidak langsung dari input bebas.
- Pengecekan role tersebar sebagai string literal (`'admin'`, `'penyewa'`) di controller. Tambah role baru = tambah cabang di semua tempat itu; pertimbangkan helper/konstanta bila ingin rapi.

---

## Bagian 2 — Menambah role pemilik kost

### 2.1 Keputusan desain yang diambil dokumen ini

| Keputusan | Pilihan | Alasan |
|---|---|---|
| Nilai enum role | `'pemilik'` | Konsisten satu kata seperti `admin`/`penyewa`; label tampilan "Pemilik Kost" |
| Nama route | `dashboard-pemilik` | Konsisten dengan `dashboard-admin`/`dashboard-penyewa` |
| Kepemilikan data | Kolom baru `kosts.owner_id` (FK ke `users.id`) | Pemilik hanya mengelola kost yang `owner_id`-nya = dirinya |
| Pembuatan akun pemilik | Oleh **admin** (CRUD user) atau seeder — **bukan** registrasi publik | Registrasi publik tetap selalu menjadi penyewa; pengguna tidak bisa memilih role sendiri |
| Penjaga kepemilikan | Query ter-scope per pemilik **dan** `KostPolicy` | Defense in depth: menu hanya menampilkan miliknya, policy menolak akses langsung by-ID ke kost orang lain |

### 2.2 Matriks izin target

| Aksi | Admin | Pemilik | Penyewa |
|---|---|---|---|
| CRUD semua kost & kamar | ✅ semua kost | ✅ hanya kost miliknya | ❌ |
| CRUD user (buat/edit/hapus, atur role) | ✅ | ❌ | ❌ |
| Export PDF kost / user | ✅ semua | ✅ hanya kost miliknya | ❌ |
| Melihat daftar semua kost/kamar | ✅ | ✅ (halaman publik penyewa juga boleh) | ✅ |
| Membuat booking | ❌ (melihat & mengonfirmasi) | ❌ (melihat booking kamarnya) | ✅ |
| Membatalkan booking | ✅ | ❌ | ✅ hanya booking sendiri |
| Melihat booking | ✅ semua | ✅ booking untuk kamarnya saja | ✅ hanya miliknya |
| Wishlist | — | — | ✅ miliknya |

### 2.3 Perubahan per lapisan

#### A. Database (migrations)

1. **Enum role** — dua cara tergantung kondisi DB:
   - *DB bisa di-reset (tahap dev saat ini):* cukup tambahkan `'pemilik'` ke enum di migration users 2024 yang sudah ada, lalu `migrate:fresh --seed`.
   - *Data harus dipertahankan:* migration baru berisi
     `DB::statement("ALTER TYPE users_role_enum ADD VALUE IF NOT EXISTS 'pemilik'")`
     (sesuaikan nama type dari `\d users` di psql). Perhatian PostgreSQL: `ALTER TYPE ... ADD VALUE` tidak boleh di dalam transaction block — buat migration-nya non-transactional.
2. **Migration baru `add_owner_id_to_kosts_table`**: `$table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();` + index. Alasan:
   - `nullable` — kost lama / kost buatan admin belum tentu punya pemilik;
   - `nullOnDelete` — bila akun pemilik dihapus, kost tidak ikut terhapus, melainkan menjadi "tidak dimiliki" (hanya admin yang bisa mengelolanya). Alternatif `cascadeOnDelete` bila bisnisnya ingin kost ikut terhapus — putuskan sebelum implementasi.
3. Tidak ada perubahan skema untuk booking: `bookings` sudah punya `room_id`, `user_id`, tanggal, dan enum `status` (`pending`/`confirmed`/`cancelled`).

#### B. Model

- `Kost`: tambah `'owner_id'` ke `$fillable`, relasi `owner(): BelongsTo` ke `User`.
- `User`: relasi `ownedKosts(): HasMany` (`Kost::class`, `'owner_id'`); opsional helper `isAdmin()/isPenyewa()/isPemilik()` untuk menghindari string literal berulang.
- Hardening: pertimbangkan **mengeluarkan `'role'` dari `$fillable`** dan selalu mengisi role secara eksplisit di controller.

#### C. Login & redirect

1. `LoginController::authenticated()`: tambah cabang
   `elseif ($user->role === 'pemilik') return redirect()->route('dashboard-pemilik.index');`
2. `RedirectIfAuthenticated`: saat ini semua user login dilempar ke `/home`. Ubah agar memakai logika redirect yang sama dengan login (mis. satu method bersama `User::dashboardRoute()` / di class ini) supaya pemilik/admin/penyewa yang membuka `/login` sampai di dashboardnya masing-masing, bukan `/home`.
3. `RegisterController`: **tidak diubah** — registrasi publik tetap selalu `penyewa`, tanpa input role di form.

#### D. Middleware

- `RoleMiddleware` dan alias `role` di `Kernel`: **tidak perlu diubah** — `handle(..., ...$roles)` sudah mendukung banyak role.
- Cukup pakai di route baru: `['middleware' => 'role:pemilik']`.
- `auth`, `guest`, `config/auth.php`: tidak berubah.

#### E. Routes (`routes/web.php`)

Baru:

```php
Route::group(['middleware' => 'role:pemilik'], function () {
    Route::resource('dashboard-pemilik', PemilikKostController::class);
    Route::get('exportPdf{id}', [PemilikKostController::class, 'downloadPDF'])
         ->name('dashboard-pemilik.exportPdf'); // pola mengikuti admin
});
```

Di grup `role:penyewa`, tambahkan rute booking (controller baru, lihat G):

```php
Route::resource('booking', BookingController::class);          // CRUD booking milik sendiri
Route::post('wishlist/{room}', [WishlistController::class, 'toggle'])->name('wishlist.toggle'); // opsional
```

Di grup `role:admin`, tambahkan CRUD user dan (opsional) manajemen booking — saat ini hanya ada `daftarUser`/`exportUser`:

```php
Route::resource('dashboard-admin-users', UserController::class); // atau method di AdminController
Route::get('daftarBooking', [AdminController::class, 'showBooking'])->name('dashboard-admin.daftarBooking');
Route::post('booking/{id}/confirm', ...)->name('dashboard-admin.bookingConfirm'); // opsional
```

#### F. Controller pemilik (`PemilikKostController`, baru)

Meniru `AdminController`, tetapi **semua query ter-scope**:

- `index`: `Kost::where('owner_id', auth()->id())->with('rooms')->get()`
- `store`: validasi sama seperti admin; `owner_id` **selalu dari `auth()->id()`**, abaikan bila ada `owner_id` di input.
- `edit/update/destroy/downloadPDF`: ambil dengan scope yang sama (`->where('owner_id', auth()->id())->findOrFail($id)`) — kost orang lain akan 404.
- Foto: pakai pola yang sama seperti admin (dual-store di `storage/...` + `resources/images/photoKost`).

#### G. Policy (`app/Policies/KostPolicy.php`, baru + daftarkan di `AuthServiceProvider::$policies`)

- `before()`: admin selalu boleh (akses seluruhnya).
- `view/update/delete(User $user, Kost $kost)`: `$user->id === $kost->owner_id`.
- Controller pemilik memakai `authorizeResource` / `$this->authorize(...)` sebagai lapis kedua di belakang query ter-scope.
- Policy ini yang memungkinkan URL ditebak (ganti ID kost) tetap aman.

#### H. Perubahan `AdminController`

- `index/create/edit` tetap melihat **semua** kost (tanpa scope pemilik).
- Form kost admin: tambah dropdown **pemilik** (daftar user ber-role `pemilik`, opsional/bisa kosong) — validasi `exists:users,id` + cek role-nya pemilik. Karena view admin memakai nama route `dashboard-admin.*` hard-coded, tetap pakai itu.
- **CRUD user** (baru, saat ini belum ada): buat/edit/hapus user dengan
  - validasi `username`/`email` unique (kecuali record sendiri saat edit),
  - `role` hanya dari `['admin','pemilik','penyewa']`,
  - password wajib saat create (min 8, confirmed, di-hash); saat edit kosong = password lama tetap,
  - larangan menghapus akun sendiri dan menghapus/menurunkan admin terakhir.

#### I. Booking untuk penyewa (baru — prasyarat "penyewa bisa booking")

Modelnya sudah ada, yang belum ada adalah controller/route/view:

1. `BookingController` di grup `role:penyewa`:
   - `index`: booking milik sendiri (`where('user_id', auth()->id())`) beserta relasi room→kost.
   - `create/store`: terima `room_id` (dari tombol Booking di halaman penyewa), validasi kamar ada & `availability = true`, `end_date > start_date`, isi `user_id` dari auth, `booking_date` hari ini (server), `status = 'pending'`.
   - `update`/cancel: hanya booking sendiri; ubah status ke `cancelled`. Booking orang lain → 404/403 lewat scope/policy.
2. View: tombol/form booking di `penyewa/index` (per kamar), halaman "Booking Saya", dan (opsional) wishlist toggle.
3. Admin meneruskan booking: daftar booking + aksi confirm (`pending → confirmed`) — opsional tapi disarankan agar status tidak menggantung.
4. Pembayaran (`Payment` → `Invoice`) adalah **tahap 2**: model & skema sudah siap, belum ada UI. Jangan dicampur ke implementasi role ini.
5. Catatan keterbatasan: `rooms.availability` adalah flag boolean sederhana — tidak ada proteksi bentrok tanggal/race antar-booking. Di luar scope role; dokumentasikan saja.

#### J. Views

- Baru: `resources/views/pemilik/index|create|edit.blade.php` (adaptasi dari view admin; ganti semua nama route menjadi `dashboard-pemilik.*`, tanpa tombol Daftar User), `admin/users/*` untuk CRUD user, `penyewa/booking/*`.
- Ubah: form kost admin (dropdown pemilik); navigasi di `homee.blade.php`/`layouts/app.blade.php` menampilkan link dashboard sesuai role user yang login.

#### K. Seeder & factory

- `UserSeeder`: tambah 2 akun pemilik demo, mis. `pemilik1@tubesframework.test` (env `PEMILIK1_*`) dan `pemilik2@tubesframework.test` (`PEMILIK2_*`, password `password`). Dua akun diperlukan agar pembatasan "hanya milikku" bisa dibuktikan.
- `KostSeeder`: tetapkan pemilik — mis. Kost Melati & Mawar → pemilik1, Kost Anggrek → pemilik2 (ambil user berdasarkan email, `UserSeeder` jalan lebih dulu di `DatabaseSeeder`). Booking demo tetap milik penyewa demo.
- `UserFactory`: tambah state `admin()`, `penyewa()`, `pemilik()` untuk test.

#### L. Test (Feature, `RefreshDatabase`)

1. Register dengan input `role=admin` tetap menghasilkan user `penyewa`.
2. Login sebagai pemilik → redirect `dashboard-pemilik.index`.
3. Pemilik hanya melihat kost miliknya di dashboard (kost pemilik lain tidak muncul).
4. Pemilik membuka edit / menghapus / export PDF kost milik orang lain → 403 atau 404.
5. `POST` tambah kost sebagai pemilik dengan `owner_id` palsu di input → tersimpan dengan `owner_id` dirinya.
6. Admin melihat semua kost, bisa CRUD user termasuk membuat akun pemilik; tidak bisa menghapus akunnya sendiri.
7. Penyewa membuat booking (status `pending`, `user_id` dirinya), melihat hanya bookingnya, membatalkan bookingnya; booking orang lain tidak bisa diakses.
8. Guest ke route mana pun yang terproteksi → redirect `/login`; role salah → redirect `/` (perilaku `RoleMiddleware` saat ini).

#### M. Dokumentasi yang ikut diperbarui

- `docs/DOCKER-SEEDER-ALUR-APLIKASI.md`: flowchart login (cabang pemilik), tabel route, ERD (+ relasi owner), daftar akun seeder.
- `docs/AGENTS.md`: akun demo pemilik, route baru, gotcha baru.

### 2.4 Urutan implementasi yang disarankan

1. **Database + model**: enum `pemilik`, kolom `kosts.owner_id`, relasi `Kost::owner()` / `User::ownedKosts()`, seeder pemilik + penetapan owner demo.
2. **Login & routing**: cabang redirect pemilik, route group `role:pemilik`, `RedirectIfAuthenticated` role-aware.
3. **Pemilik mengelola kostnya**: `PemilikKostController` ter-scope + `KostPolicy` + views pemilik.
4. **Admin lengkap**: dropdown pemilik di form kost + CRUD user.
5. **Penyewa booking**: `BookingController` + views (+ wishlist opsional, konfirmasi admin opsional).
6. **Test** pada tiap langkah; verifikasi akhir:

```bash
docker compose up --build -d
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan test
# manual: login sebagai admin, pemilik1, pemilik2, penyewa — cek menu & akses silang antar-role
```

### 2.5 Yang **tidak** perlu diubah

- `RoleMiddleware` & alias `role` di Kernel (sudah variadic).
- `config/auth.php`, guard/session, alur password reset.
- Form & controller register (selalu penyewa).
- Controller `AdminController` untuk daftar/export user yang sudah ada (CRUD user adalah tambahan terpisah).

### 2.6 Keputusan yang masih terbuka untuk pemilik project

1. Pemilik mendaftar sendiri (publik) atau hanya dibuat admin? — *Rekomendasi: dibuat admin.*
2. `owner_id` dihapus pemiliknya: kost ikut terhapus (`cascade`) atau jadi tanpa pemilik (`nullOnDelete`)? — *Rekomendasi: `nullOnDelete`.*
3. Booking dikonfirmasi admin saja, atau pemilik kamar juga boleh mengonfirmasi booking kamarnya? — *Rekomendasi awal: admin; pemilik hanya melihat.*
4. Pembayaran online (Payment/Invoice) masuk scope sekarang atau tahap 2? — *Rekomendasi: tahap 2.*
