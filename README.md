# PokéVault

Web app untuk koleksi kartu: simpan kartu di vault pribadi, pantau harganya, lalu jual, beli, atau tukar dengan kolektor lain.

- **Backend:** Laravel 12, Eloquent, MySQL
- **Tampilan:** Blade + `laravel/ui` (Bootstrap 5, Sass, Vite), tema di `public/css/pokevault.css`
- **Login:** login, register, dan reset password dari `laravel/ui`

---

## 1. Yang perlu ter-install

| Kebutuhan | Versi | Catatan |
|---|---|---|
| Laragon atau XAMPP | PHP 8.2 ke atas | MySQL sudah termasuk |
| Composer | 2.x | Hanya kalau folder `vendor` belum ada |
| Node.js + npm | 18 ke atas | Hanya kalau `public/build` belum ada, atau mau mengubah tema Sass |

Extension PHP yang harus aktif di `php.ini`: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `zip`.

## 2. Cara menjalankan

1. Buka Laragon, klik **Start All** (yang penting MySQL jalan).
2. Klik dua kali **`start.bat`**.

`start.bat` mengecek MySQL, membuat database `pokevault` kalau belum ada, mengisi data demo kalau masih kosong, lalu membuka http://127.0.0.1:8000. Data yang sudah ada tidak dihapus. Kalau folder `vendor` atau `public/build` belum ada, `start.bat` otomatis menjalankan `setup.bat` dulu untuk memasang paket (butuh internet).

**Manual lewat terminal:**

```
composer install
copy .env.example .env
php artisan app:setup
npm install
npm run build
php artisan serve
```

macOS / Linux: `./setup.sh`, lalu `php artisan serve`.

### Pengaturan MySQL (`.env`)

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pokevault
DB_USERNAME=root
DB_PASSWORD=
```

Nilai di atas cocok untuk Laragon dan XAMPP bawaan. Kalau user `root` kamu punya password, isi `DB_PASSWORD`.

## 3. Akun demo

| Email | Password | Isi |
|---|---|---|
| `alex@pokevault.test` | `password` | Akun utama: 12 kartu, 2 tawaran masuk, 3 wishlist |
| `rio`, `mara`, `jun`, `sasha`, `dimas`, `ken` `@pokevault.test` | `password` | Kolektor lain (penjual di marketplace) |

Di halaman login ada tombol **Try the demo account** untuk langsung masuk sebagai Alex.

Yang bisa dicoba:

- **Tambah kartu:** Add a card, lalu isi cert PSA `90412233` (Articuno), PSA `70001234` (Pikachu), CGC `4120001122` (Umbreon ex), atau BGS `0012999001` (Gengar ex). Bisa juga cari kartunya dari katalog bergambar.
- **Jawab tawaran:** login sebagai Alex, buka Trade offers. Rio dan Mara menawar Mewtwo ex.
- **Beli atau tawar:** di Marketplace. Kartu yang dibeli langsung pindah ke vault pembeli.
- **Lihat dua sisi transaksi:** login sebagai Rio di mode incognito, sambil Alex tetap login di jendela biasa.

## 4. Peta halaman

| Halaman | URL | Controller | View |
|---|---|---|---|
| Landing page | `/` | `LandingController` | `landing` |
| Dashboard & vault | `/vault` | `VaultController@index` | `vault/index` |
| Detail kartu | `/vault/{item}` | `VaultController@show` | `vault/show` |
| Edit kartu | `/vault/{item}/edit` | `VaultController@edit` | `vault/edit` |
| Tambah kartu (4 langkah) | `/vault/add` | `CardWizardController@create` | `vault/create` |
| Marketplace & trade hub | `/marketplace` | `MarketplaceController@index` | `marketplace/index` |
| Price guide | `/prices` | `PriceGuideController@index` | `prices/index` |
| Riwayat harga kartu | `/prices/{card}` | `PriceGuideController@show` | `prices/show` |
| Profil publik kolektor | `/collectors/{user}` | `CollectorController@show` | `collectors/show` |
| Notifikasi | `/notifications` | `NotificationController@index` | `notifications/index` |
| Pengaturan akun | `/account` | `AccountController@edit` | `account/edit` |
| Bantuan | `/help` | view langsung | `help` |
| Login, register, reset password | `/login`, `/register`, `/password/reset` | `Auth\*Controller` | `auth/*` |

Landing, marketplace (tab Listings), price guide, profil kolektor, dan bantuan bisa dibuka tanpa login. Aksi simpan, ubah, hapus, beli, dan tawar semuanya butuh login. Daftar lengkap: `php artisan route:list --except-vendor`.

## 5. Struktur folder penting

```
routes/web.php                     Semua route
app/Http/Controllers/              Controller halaman + Auth (laravel/ui)
app/Models/                        User, Card, CardSet, VaultItem, PastHolding, Listing, Offer, Sale, PricePoint, Certification, WishlistItem
app/Services/Pricing.php           Harga pasar per kartu + grade (tabel price_points)
app/Services/Portfolio.php         Total nilai vault, profit, grafik nilai
app/Services/Trade.php             Memindahkan kartu saat dibeli / tawaran diterima
app/Services/Alerts.php            Notifikasi: tawaran, penjualan, price alert, wishlist
app/Notifications/VaultActivity    Isi notifikasi (channel database)
app/Console/Commands/SetupApp      php artisan app:setup
app/Support/                       Helper: Format (uang), Grading, Catalog, Chart (path SVG), Icon
database/migrations/               Struktur tabel MySQL
database/seeders/PokeVaultSeeder   Data demo (66 kartu)
resources/views/                   layouts, partials, components, dan halaman
resources/sass/                    Tema Bootstrap lewat variabel Sass
public/css/pokevault.css           Komponen custom: slab, chart, tile, wizard, marketplace
public/js/pokevault.js             Wizard, pencarian katalog, dialog konfirmasi, 3D view, modal tawaran
tests/Feature/                     Tes otomatis
```

## 6. Alur kode singkat (buat presentasi)

1. **Harga kartu:** tabel `price_points` menyimpan harga mingguan per kartu dan grade (`"PSA 10"`, `"RAW"`). `Pricing::value()` mengambil harga terbaru, `Pricing::change()` membandingkan dengan 30 hari lalu.
2. **Nilai vault:** `Portfolio::summary()` menjumlahkan nilai semua `VaultItem` milik user, menghitung profit dari harga beli + fee, dan membuat titik-titik grafik. Tiap kartu hanya dihitung selama dimiliki: mulai tanggal beli, sampai dijual atau ditukar (tabel `past_holdings`).
3. **Slab** digambar dengan CSS (`<x-card-visual>`), jadi bisa dipakai untuk kartu dan grade apa pun.
4. **Grafik** dibuat sebagai SVG di server (`App\Support\Chart`), tanpa library chart JS.
5. **Cert lookup** memanggil `GET /vault/lookup`, dan pencarian katalog memanggil `GET /vault/search`. Keduanya membalas JSON.
6. **Transaksi:** pembelian berjalan di dalam `DB::transaction()` dan baris listing dikunci dengan `lockForUpdate()`, supaya satu kartu tidak bisa terjual dua kali. `Trade::complete()` memindahkan kartu, menutup tawaran lain, mencatat penjualan ke tabel `sales`, lalu memperbarui price guide.
7. **Notifikasi:** penjual diberi tahu saat ada tawaran atau penjualan, pemilik kartu saat harga melewati price alert, dan kolektor saat kartu di wishlist-nya dijual sesuai harga yang dia set.
8. **Kartu yang dihapus** memakai soft delete, jadi riwayat jual beli lama tetap utuh.

## 7. Tes otomatis

Tes memakai database terpisah bernama `pokevault_test`, jadi data demo tidak tersentuh. Buat database itu sekali saja (lewat phpMyAdmin / HeidiSQL, atau `CREATE DATABASE pokevault_test;`), lalu:

```
php vendor/bin/phpunit
```

## 8. Kalau ada error

| Pesan | Solusi |
|---|---|
| `MySQL belum bisa dihubungi` | Buka Laragon, klik Start All, lalu jalankan `start.bat` lagi |
| `Access denied for user 'root'` | Isi `DB_USERNAME` dan `DB_PASSWORD` di `.env` |
| `could not find driver` | Aktifkan `extension=pdo_mysql` di `php.ini` |
| `Unable to guess the MIME type` saat upload foto | Aktifkan `extension=fileinfo` di `php.ini` |
| Foto yang di-upload tidak muncul | `php artisan storage:link` |
| Reset password: email tidak masuk | Di mode lokal email ditulis ke `storage/logs/laravel.log`. Buka link dari sana |
| Ingin mengulang data demo dari awal | `php artisan migrate:fresh --seed` (**menghapus semua data** di database `pokevault`) |

## Catatan

- Harga, cert number, populasi, dan nama penjual adalah **data contoh**. Tidak ada pembayaran sungguhan.
- Foto kartu berasal dari file yang disediakan pemilik projek. Hak cipta gambar milik pemiliknya. Projek ini dibuat untuk tugas kuliah dan tidak berafiliasi dengan Nintendo, Creatures Inc., atau The Pokémon Company.
- Ikon UI dari [Lucide](https://lucide.dev) (lisensi ISC).
