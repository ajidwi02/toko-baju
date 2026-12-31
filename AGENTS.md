# AGENTS.md

## Stack (terverifikasi)
- PHP runtime 7.4.33; `composer.json` mengizinkan `^7.3|^8.0`
- Laravel Framework 8.83.29 (`laravel/framework ^8.75`)
- Auth: Laravel Breeze Blade `^1.10` (dev) + Sanctum `^2.11`
- DB: MySQL via `.env`; tes SQLite in-memory (`phpunit.xml`)
- View: Blade; "enum" `final class` + `const` (bukan native enum)
- Storefront: CSS/JS statis di `public/` tanpa build tool; Tailwind 3.1, Alpine 3.4, Laravel Mix 6 (`package.json`) — tanpa compiled Tailwind CSS
- Testing: PHPUnit `^9.5.10`
- Midtrans: BELUM terpasang

## Perintah verifikasi tunggal
- `./scripts/check.sh`: BELUM ADA (folder `scripts/` tidak ada)
- Manual terbukti: `php artisan test` (155 passed); `node --check <file>` sintaks JS manual

## Folder penting dan fungsinya
- `app/Http/Controllers/` + `Admin/`: controller customer dan admin
- `app/Http/Requests/`: validasi Form Request
- `app/Models/`: Eloquent, relasi, cast, accessor
- `app/Services/`: logika bisnis (`CartService`, `CheckoutService`, `OrderService`)
- `app/Enums/`: konstanta status/role (`OrderStatus`, `PaymentStatus`, `UserRole`)
- `app/Exceptions/`: exception domain
- `app/Http/Middleware/EnsureUserIsAdmin.php`: alias middleware `admin`
- `routes/web.php`: semua route web; `routes/auth.php`: route Breeze
- `resources/views/`: `layouts/shop.blade.php`, `products/`, `cart/`, `checkout/`, `orders/`, `addresses/`, `admin/`, `auth/`
- `public/css/`, `public/js/`: aset statis
- `config/shop.php`: ongkir flat + batas waktu bayar
- `database/migrations|seeders|factories`; `tests/Feature/`

## Konvensi kode (1 contoh bersih per jenis)
- Controller: `app/Http/Controllers/CheckoutController.php`
- Service: `app/Services/CheckoutService.php`
- Model: `app/Models/Order.php`
- Form Request: `app/Http/Requests/StoreCheckoutRequest.php`
- Enum: `app/Enums/OrderStatus.php`
- Middleware: `app/Http/Middleware/EnsureUserIsAdmin.php`
- Blade partial: `resources/views/products/_price.blade.php`
- Blade layout: `resources/views/layouts/shop.blade.php`
- JS: `public/js/retro.js`
- Test: `tests/Feature/CheckoutTest.php`
- Migration: `database/migrations/2026_12_13_000006_create_cart_items_table.php`

## Tabel larangan
| larangan | penegak |
| Jangan percaya harga/total dari input client | TEST (tes harga dari DB di keranjang); BELUM ADA lint/global |
| Perubahan stok hanya via `UPDATE` atomik di `DB::transaction` | TEST (`CheckoutService`, `OrderService`); BELUM ADA lint |
| Jangan edit migration lama; buat migration baru | BELUM ADA |
| Keranjang guest tidak didukung; route cart wajib login | TEST (middleware `auth` + tes guest dialihkan) |
| Route `/admin/*` wajib `auth` + `admin` | TEST (`AdminAccessTest`) + middleware route |
| `payment_notifications` hanya INSERT (append-only, rencana) | BELUM ADA |
| Jangan menambah package tanpa konfirmasi (`plans/PLANNING.md`) | BELUM ADA |
| Jangan ubah `base.css`, `retro.js`, CSS katalog/beranda, build tool | BELUM ADA |
| Jangan commit `.env`/secret | BELUM ADA (`.env` sudah di `.gitignore`) |
| Jangan ubah file di luar scope dokumen fase | BELUM ADA |
