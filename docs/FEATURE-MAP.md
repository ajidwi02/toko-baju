# docs/FEATURE-MAP.md

Peta fitur dari sudut pandang pengguna. Per entri: nama menu/layar (sebutan pengguna), route/URL, file utama, peran yang boleh mengakses.

| Menu/layar | Route/URL | File utama | Peran |
| Beranda | `/` | `app/Http/Controllers/HomeController.php`, `resources/views/home.blade.php` | semua |
| Katalog produk | `/products` (?category, ?q, ?page) | `app/Http/Controllers/ProductController.php`, `resources/views/products/index.blade.php` | semua |
| Detail produk | `/products/{slug}` (?size, ?color) | `app/Http/Controllers/ProductController.php`, `resources/views/products/show.blade.php` | semua (lihat); tambah ke keranjang hanya login |
| Masuk | `/login` | `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `resources/views/auth/login.blade.php` | guest |
| Daftar | `/register` | `app/Http/Controllers/Auth/RegisteredUserController.php`, `resources/views/auth/register.blade.php` | guest |
| Lupa kata sandi | `/forgot-password` | `app/Http/Controllers/Auth/PasswordResetLinkController.php`, `resources/views/auth/forgot-password.blade.php` | guest |
| Ubah kata sandi | `/reset-password/{token}` | `app/Http/Controllers/Auth/NewPasswordController.php`, `resources/views/auth/reset-password.blade.php` | guest |
| Verifikasi email | `/verify-email`, `/verify-email/{id}/{hash}` | `app/Http/Controllers/Auth/*` | guest/auth |
| Keluar | `/logout` | `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | login |
| Keranjang | `/cart` | `app/Http/Controllers/CartController.php`, `resources/views/cart/index.blade.php` | login |
| Item keranjang | `/cart/items` (POST/PATCH/DELETE) | `app/Http/Controllers/CartController.php` | login + milik sendiri |
| Alamat pengiriman | `/addresses` (index/create/store/edit/update/destroy) | `app/Http/Controllers/AddressController.php`, `resources/views/addresses/*` | login + milik sendiri |
| Checkout | `/checkout` (GET/POST) | `app/Http/Controllers/CheckoutController.php`, `app/Services/CheckoutService.php` | login |
| Pesanan saya | `/orders` | `app/Http/Controllers/OrderController.php`, `resources/views/orders/index.blade.php` | login |
| Detail pesanan | `/orders/{order_number}` | `app/Http/Controllers/OrderController.php`, `resources/views/orders/show.blade.php` | login + milik sendiri |
| Batalkan pesanan | `/orders/{order_number}/cancel` (POST) | `app/Http/Controllers/OrderController.php`, `app/Services/OrderService.php` | login + milik sendiri + `pending_payment` |
| Dashboard admin | `/admin` | `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php` | admin |
| Kelola kategori | `/admin/categories` | `app/Http/Controllers/Admin/CategoryController.php`, `resources/views/admin/categories/*` | admin |
| Kelola produk | `/admin/products` | `app/Http/Controllers/Admin/ProductController.php`, `resources/views/admin/products/*` | admin |
| Varian produk | `/admin/products/{product}/variants` | `app/Http/Controllers/Admin/ProductVariantController.php` | admin |
| Gambar produk | `/admin/products/{product}/images` | `app/Http/Controllers/Admin/ProductImageController.php` | admin |

Catatan: role admin juga bisa mengakses route customer (tanpa pembatasan role di sisi route); pembatasan ownership dilakukan di controller/Form Request.
