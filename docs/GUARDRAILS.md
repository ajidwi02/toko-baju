# docs/GUARDRAILS.md

Aturan otomatis yang sudah ada di konfigurasi lint/CI/test. Format: aturan | penegak | alasan.

| aturan | penegak | alasan |
| `Model::preventLazyLoading` aktif di luar production | TEST/runtime (`AppServiceProvider::boot`) | mencegah N+1 query melalui lazy load |
| Route `/admin/*` butuh `auth` + middleware `admin` | TEST (`AdminAccessTest`) + middleware route (`routes/web.php`) | hanya admin akses area admin |
| Route cart/checkout/orders/addresses butuh login | TEST (`CartTest`, `CheckoutTest`, `OrderTest`, `AddressTest`: guest dialihkan ke login) | keranjang guest tidak didukung |
| Harga/total selalu diambil dari DB, bukan input klien | TEST (tes harga dari DB di keranjang/checkout) | cegah manipulasi harga dari klien |
| Stok decrement atomik (`UPDATE ... WHERE stock >= qty`) dalam satu transaksi | TEST (`CheckoutService`: stok kontestan/rollback) | cegah oversell dan konsisten order |
| Cancel order idempotent; stok dikembalikan sekali | TEST (`OrderService`: cancel dua kali mengembalikan stok sekali) | cegah pengembalian stok ganda |
| Kategori di-cache 1 jam; cache dihapus saat mutasi | TEST (`CatalogTest`: cache dibuat/dihapus) | konsensi cache kategori |
| Eager loading satu query per halaman | TEST (`CartPageFrontendTest`, `CatalogTest`: hitung query) | hindari N+1 |
| Validasi lewat Form Request dengan otorisasi di dalamnya | TEST (`AdminAccessTest`: registrasi tidak bisa eskalasi ke admin) | validasi terpusat, bukan controller |
| Rate limit login 5 percobaan | runtime (`LoginRequest` pakai `RateLimiter`) | cegah brute force login |
| PHPUnit pakai SQLite in-memory, env `testing` | `phpunit.xml` | tes terisolasi tanpa MySQL |
| StyleCI preset Laravel (PHP 8, nonaktifkan `no_unused_imports`) | `.styleci.yml` | standar gaya kode (tool lokal BELUM DIVERIFIKASI) |
