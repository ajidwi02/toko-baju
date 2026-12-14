# FASE 2: Autentikasi & Role — Toko Baju Online

Sumber: `PLANNING.md` (versi 2), bagian 7 Roadmap Pengerjaan, Fase 2.

Dokumen ini adalah panduan eksekusi bertahap untuk **junior programmer** dan **model agent AI**. Kerjakan satu task per satu waktu, berurutan. Jangan menambah fitur di luar dokumen ini tanpa konfirmasi.

---

## Tujuan Fase 2

Membuat pembagian akses dua role:

1. Hanya user `admin` yang boleh masuk area `/admin/*`; customer ditolak dengan **403**.
2. Setelah login: admin diarahkan ke `/admin`, customer ke `/`.
3. Registrasi publik **selalu** membuat role `customer` (tidak bisa diakali dari form).

## Definisi Selesai (DoD)

- [ ] Customer (sudah login) yang membuka `/admin` mendapat **HTTP 403**.
- [ ] Admin bisa masuk ke `/admin` (HTTP 200).
- [ ] Setelah login: admin → `/admin`, customer → `/`.
- [ ] Registrasi selalu menghasilkan role `customer`, walaupun request mengirim `role=admin`.
- [ ] Semua tes otomatis hijau (`php artisan test`).

---

## Prasyarat

- Fase 1 selesai: tabel `users` punya kolom `role`, enum `App\Enums\UserRole`, `User::isAdmin()` tersedia.
- Seeder Fase 1 sudah jalan: akun `admin@example.com` / `customer@example.com`, password keduanya `password`.
- Breeze Blade (v1.10) terpasang: route login/register tersedia di `routes/auth.php`.

---

## Catatan Lingkungan (WAJIB DIBACA)

Proyek ini memakai **Laravel 8.83 + PHP 7.4 + Breeze 1.10**. Perbedaan dengan `PLANNING.md` (Laravel terbaru):

| Topik | Laravel 9+ / terbaru | Di proyek ini |
|-------|----------------------|---------------|
| Daftar alias middleware | `$middlewareAliases` / `bootstrap/app.php` | `protected $routeMiddleware` di `app/Http/Kernel.php` |
| Direktif aset di Blade | `@vite` (Laravel 9+) | Sama-sama tertulis `@vite` dari scaffold, tetapi build aset sedang bermasalah (Node 24 vs Laravel Mix). **Bukan bagian DoD Fase 2** — halaman tetap HTTP 200 walau tampil tanpa CSS. |
| Redirect bawaan Breeze | `RouteServiceProvider::HOME` = `/dashboard` | sama; kita ubah ke redirect berbasis role |

**Penting — isolasi database test:** `phpunit.xml` saat ini **belum** memakai SQLite (baris `DB_CONNECTION`/`DB_DATABASE` masih dikomentari). Artinya tes akan memakai database MySQL dev `toko_baju` dan `RefreshDatabase` akan **menghapus data seed**. Task 0 memperbaiki ini sebelum tes dijalankan.

---

## Peta File yang Dibuat/Diubah

| Aksi | File |
|------|------|
| Ubah | `phpunit.xml` (aktifkan SQLite in-memory untuk test) |
| Buat | `app/Http/Middleware/EnsureUserIsAdmin.php` |
| Ubah | `app/Http/Kernel.php` (daftarkan alias `admin`) |
| Buat | `app/Http/Controllers/Admin/DashboardController.php` |
| Buat | `resources/views/admin/dashboard.blade.php` |
| Ubah | `routes/web.php` (grup `/admin` + redirect `/dashboard` berbasis role) |
| Ubah | `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (redirect login) |
| Ubah | `app/Http/Middleware/RedirectIfAuthenticated.php` (redirect guest berbasis role) |
| Ubah | `app/Http/Controllers/Auth/RegisteredUserController.php` (role customer + redirect `/`) |
| Ubah | `tests/Feature/Auth/AuthenticationTest.php` |
| Ubah | `tests/Feature/Auth/RegistrationTest.php` |
| Buat | `tests/Feature/AdminAccessTest.php` |

---

## Task 0 — Isolasi database untuk test

**Mengapa:** tanpa ini, `php artisan test` memakai MySQL `toko_baju` dan `RefreshDatabase` akan mengosongkan data dev (admin, kategori, produk).

**File:** `phpunit.xml`

Ubah bagian `<php>`: hapus komentar pada dua baris `DB_CONNECTION` dan `DB_DATABASE` sehingga menjadi:

```xml
    <php>
        <server name="APP_ENV" value="testing"/>
        <server name="BCRYPT_ROUNDS" value="4"/>
        <server name="CACHE_DRIVER" value="array"/>
        <server name="DB_CONNECTION" value="sqlite"/>
        <server name="DB_DATABASE" value=":memory:"/>
        <server name="MAIL_MAILER" value="array"/>
        <server name="QUEUE_CONNECTION" value="sync"/>
        <server name="SESSION_DRIVER" value="array"/>
        <server name="TELESCOPE_ENABLED" value="false"/>
    </php>
```

**Verifikasi:** jalankan tes bawaan Breeze. Semua harus hijau dan **jumlah data di database `toko_baju` tidak berubah**.

```powershell
php artisan test
```

> Catatan: pastikan ekstensi PHP `pdo_sqlite` aktif. Jika tidak, tanyakan ke pengguna — jangan mengganti ke MySQL dev.

---

## Task 1 — Middleware `EnsureUserIsAdmin` + alias `admin`

### 1.1 Buat `app/Http/Middleware/EnsureUserIsAdmin.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsAdmin
{
    /**
     * Tolak akses (403) jika user bukan admin.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            abort(403);
        }

        return $next($request);
    }
}
```

**Catatan:** `$request->user()` bisa null jika middleware `auth` lupa dipasang. Abort 403 tetap aman (fail-closed: menolak, bukan membuka akses).

### 1.2 Daftarkan alias di `app/Http/Kernel.php`

Di properti `protected $routeMiddleware`, tambahkan satu baris **di akhir array** (setelah `'verified'`):

```php
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
    ];
```

**Verifikasi:** `php artisan route:list` tidak error, dan `php artisan route:list --path=admin` menampilkan middleware `auth` dan `admin` (setelah Task 2).

---

## Task 2 — Halaman placeholder `/admin` (dilindungi)

Fase 3 akan mengisi dashboard admin. Untuk membuktikan DoD sekarang, buat halaman placeholder minimal.

### 2.1 Buat `app/Http/Controllers/Admin/DashboardController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard');
    }
}
```

### 2.2 Buat `resources/views/admin/dashboard.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Admin
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    Anda login sebagai admin.
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### 2.3 Ubah `routes/web.php`

Isi file menjadi:

```php
<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

// Breeze dashboard: arahkan sesuai role (sementara; digantikan fase katalog/admin)
Route::get('/dashboard', function () {
    return auth()->user()->isAdmin()
        ? redirect('/admin')
        : redirect('/');
})->middleware(['auth'])->name('dashboard');

// Area admin: SEMUA route di bawah prefix /admin wajib login + admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    });

require __DIR__.'/auth.php';
```

**Aturan:** urutan middleware `['auth', 'admin']` — `auth` dulu, baru `admin`. Kalau dibalik, tamu yang membuka `/admin` akan dapat 403, bukan diarahkan ke halaman login.

**Catatan:** route `/dashboard` bawaan Breeze tidak dihapus (masih dipakai link navigasi & tes), tetapi diubah menjadi redirect berbasis role. Ini bukan fitur baru; hanya mencegah halaman Breeze yatim.

---

## Task 3 — Redirect setelah login berbasis role

### 3.1 Ubah `app/Http/Controllers/Auth/AuthenticatedSessionController.php`

Ganti seluruh isi file menjadi:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     *
     * @param  \App\Http\Requests\Auth\LoginRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(LoginRequest $request)
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        return redirect($user->isAdmin() ? '/admin' : '/');
    }

    /**
     * Destroy an authenticated session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
```

**Perubahan kunci:** baris `return redirect()->intended(RouteServiceProvider::HOME);` diganti menjadi redirect berbasis role. Import `RouteServiceProvider` dihapus karena tidak terpakai.

**Kenapa tidak pakai `intended()`?** Spesifikasi Fase 2 tegas: admin → `/admin`, customer → `/`. `intended()` bisa membawa customer yang sempat membuka `/admin` kembali ke `/admin`. `intended()` bisa ditambahkan lagi di fase lain bila dibutuhkan.

### 3.2 Ubah `app/Http/Middleware/RedirectIfAuthenticated.php`

Ganti seluruh isi file menjadi:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  ...$guards
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();

                return redirect($user->isAdmin() ? '/admin' : '/');
            }
        }

        return $next($request);
    }
}
```

**Efek:** admin yang sudah login lalu membuka `/login` atau `/register` langsung dilempar ke `/admin`; customer ke `/`.

---

## Task 4 — Registrasi hanya membuat role `customer`

Ubah `app/Http/Controllers/Auth/RegisteredUserController.php` menjadi:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => UserRole::CUSTOMER, // registrasi publik SELALU customer
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect('/');
    }
}
```

**Kenapa aman dari kecurangan `role=admin` di request?**
- `$request->validate(...)` hanya mengambil `name`, `email`, `password` — field `role` tidak divalidasi.
- `User::create([...])` hanya memasukkan field yang ditulis eksplisit; `role` diisi konstanta `UserRole::CUSTOMER`, bukan dari input.
- Walau `role` ada di `$fillable` (untuk kebutuhan seeder), nilai dari request tidak pernah dipakai di sini.

---

## Task 5 — Perbarui tes & tambah tes DoD

### 5.1 Ubah `tests/Feature/Auth/AuthenticationTest.php`

Ganti seluruh isi file menjadi:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create(); // role default: customer

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }
}
```

### 5.2 Ubah `tests/Feature/Auth/RegistrationTest.php`

Ganti seluruh isi file menjadi:

```php
<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => UserRole::CUSTOMER,
        ]);
    }
}
```

### 5.3 Buat `tests/Feature/AdminAccessTest.php`

```php
<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_opening_admin_area()
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/login');
    }

    public function test_customer_gets_403_when_opening_admin_area()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $response = $this->actingAs($customer)->get('/admin');

        $response->assertForbidden();
    }

    public function test_admin_can_open_admin_area()
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertStatus(200);
    }

    public function test_admin_is_redirected_to_admin_area_after_login()
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/admin');
    }

    public function test_customer_is_redirected_to_home_after_login()
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $response = $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_registration_cannot_escalate_to_admin_via_request_payload()
    {
        $response = $this->post('/register', [
            'name' => 'Calon Admin',
            'email' => 'calon@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::ADMIN, // percobaan curang; harus diabaikan
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'calon@example.com',
            'role' => UserRole::CUSTOMER,
        ]);
    }
}
```

---

## Task 6 — Jalankan tes & verifikasi manual

### 6.1 Tes otomatis

```powershell
php artisan config:clear
php artisan route:clear
php artisan test
```

**Hasil yang diharapkan:**
- Seluruh tes hijau (tes Breeze + `AdminAccessTest`).
- 6 tes di `AdminAccessTest` lulus.

**Jika `php artisan test` error terkait SQLite**, baca Troubleshooting. Jangan mengembalikan phpunit.xml ke MySQL dev.

### 6.2 Cek daftar route

```powershell
php artisan route:list --path=admin
```

Harapan: route `GET /admin` (name `admin.dashboard`) dengan middleware `web`, `auth`, `admin`.

### 6.3 Verifikasi manual di browser

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000` lalu uji skenario berikut (password seeder: `password`):

| Skenario | Langkah | Hasil yang diharapkan |
|----------|---------|----------------------|
| Tamu buka /admin | buka `/admin` tanpa login | diarahkan ke `/login` |
| Login admin | login `admin@example.com` / `password` | diarahkan ke `/admin`, tampil "Dashboard Admin" |
| Login customer | login `customer@example.com` / `password` | diarahkan ke `/` |
| Customer buka /admin | (masih login customer) buka `/admin` | halaman **403 Forbidden** |
| Admin buka /login | (masih login admin) buka `/login` | diarahkan kembali ke `/admin` |
| Registrasi | daftar akun baru dari `/register` | masuk sebagai customer, diarahkan ke `/` |

Hentikan server dengan `Ctrl+C` setelah selesai.

> Halaman mungkin tampil tanpa CSS (build aset belum beres sejak Fase 0). Yang dinilai adalah status HTTP dan perilaku redirect, bukan tampilan.

---

## Task 7 — Commit

Jalankan satu per satu di PowerShell:

```powershell
git add phpunit.xml
git add app/Http/Middleware/EnsureUserIsAdmin.php app/Http/Middleware/RedirectIfAuthenticated.php app/Http/Kernel.php
git add app/Http/Controllers/Admin/DashboardController.php app/Http/Controllers/Auth/AuthenticatedSessionController.php app/Http/Controllers/Auth/RegisteredUserController.php
git add resources/views/admin/dashboard.blade.php routes/web.php
git add tests/Feature/Auth/AuthenticationTest.php tests/Feature/Auth/RegistrationTest.php tests/Feature/AdminAccessTest.php
git commit -m "feat: role-based auth, admin middleware, and admin area protection"
```

---

## Checklist Eksekusi Fase 2

- [ ] Task 0: `phpunit.xml` memakai SQLite in-memory; tes bawaan hijau; data `toko_baju` tidak berubah
- [ ] Task 1: `EnsureUserIsAdmin` dibuat dan alias `admin` terdaftar di `Kernel.php`
- [ ] Task 2: route grup `/admin` dengan middleware `['auth', 'admin']`, controller + view placeholder dibuat
- [ ] Task 3: login admin → `/admin`, customer → `/`; `RedirectIfAuthenticated` berbasis role
- [ ] Task 4: registrasi selalu `UserRole::CUSTOMER`; redirect ke `/`
- [ ] Task 5: tes Breeze diperbarui; `AdminAccessTest` (6 kasus) dibuat
- [ ] Task 6: `php artisan test` hijau; verifikasi manual 6 skenario sesuai tabel
- [ ] Task 7: commit berhasil
- [ ] **DoD tercapai**

---

## Troubleshooting

| Gejala | Penyebab umum | Solusi |
|--------|---------------|--------|
| `Target class [admin] does not exist` | alias belum didaftarkan | tambahkan `'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class` di `$routeMiddleware`, lalu `php artisan route:clear` |
| Tamu buka `/admin` dapat 403, bukan redirect login | urutan middleware dibalik | gunakan `['auth', 'admin']`, bukan `['admin', 'auth']` |
| Admin dapat 403 | nilai kolom `role` bukan `admin` | cek: `php artisan tinker` lalu `App\Models\User::where('email','admin@example.com')->value('role')`; harus `admin`. Jika bukan, jalankan `php artisan migrate:fresh --seed` |
| Login admin tetap ke `/` | controller login belum diubah / cache route | pastikan Task 3.1 diterapkan; `php artisan route:clear` dan `php artisan config:clear` |
| Tes menghapus data dev | `phpunit.xml` masih memakai MySQL | selesaikan Task 0 sebelum menjalankan tes |
| Tes gagal: `could not find driver (sqlite)` | ekstensi `pdo_sqlite` nonaktif | tanyakan ke pengguna; jangan pakai MySQL dev untuk tes |
| Registrasi mengembalikan 500 | import `App\Enums\UserRole` lupa ditambahkan | cek bagian `use` di `RegisteredUserController` |
| `Class "App\Enums\UserRole" not found` | typo namespace/nama file | cek file `app/Enums/UserRole.php` dan jalankan `composer dump-autoload` |

---

## Larangan Selama Fase 2

- Jangan membuat CRUD produk/kategori atau dashboard berisi statistik — itu Fase 3.
- Jangan mengubah struktur tabel atau menambah migration.
- Jangan menambah package baru.
- Jangan memakai `role` dari input request untuk keperluan apa pun.
- Jangan menghapus route `/dashboard` Breeze (masih dipakai tes & navigasi); cukup jadikan redirect berbasis role.
- Jangan menjalankan tes sebelum Task 0 selesai (risiko menghapus data dev).

---

## Struktur Akhir yang Diharapkan (file yang berubah)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   └── DashboardController.php
│   │   └── Auth/
│   │       ├── AuthenticatedSessionController.php   (diubah)
│   │       └── RegisteredUserController.php         (diubah)
│   ├── Kernel.php                                   (diubah: alias admin)
│   └── Middleware/
│       ├── EnsureUserIsAdmin.php                    (baru)
│       └── RedirectIfAuthenticated.php              (diubah)
resources/views/admin/dashboard.blade.php            (baru)
routes/web.php                                       (diubah)
tests/Feature/
├── AdminAccessTest.php                              (baru)
└── Auth/
    ├── AuthenticationTest.php                       (diubah)
    └── RegistrationTest.php                         (diubah)
phpunit.xml                                          (diubah: SQLite in-memory)
```

---

**Lokasi dokumen:** `/plans/FASE-2-AUTH-ROLE.md`

Setelah DoD terpenuhi, lanjut ke **Fase 3: Admin, CRUD Kategori & Produk** sesuai `PLANNING.md`.
