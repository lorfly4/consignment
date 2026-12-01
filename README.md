# Titipin — Sistem Konsinyasi

Web app Laravel + Blade untuk operasional supplier, katalog, penerimaan, persediaan, penjualan, retur, stock opname, settlement, pembayaran, dan laporan. Antarmuka mobile-first berbahasa Indonesia; uang disimpan sebagai integer rupiah dan stok berubah melalui ledger mutasi.

## Mulai lokal

Persyaratan: PHP 8.3+, Composer 2+, MySQL 8+, ekstensi PHP `pdo_mysql`, `mbstring`, `openssl`, dan `fileinfo`. Node.js tidak diperlukan untuk menjalankan aplikasi; CSS dan JavaScript disajikan langsung dari `public/`.

```powershell
cd C:\Users\LENOVO\OneDrive\Desktop\consignment\consignment-app
Copy-Item .env.example .env
composer install
# Atur DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Akun data demo

| Peran | Email | Kata sandi lokal |
|---|---|---|
| Admin | `admin@titipin.test` | `password` |
| Gudang | `gudang@titipin.test` | `password` |
| Kasir | `kasir@titipin.test` | `password` |
| Finance | `finance@titipin.test` | `password` |
| Manager | `manager@titipin.test` | `password` |
| Purchasing | `purchasing@titipin.test` | `password` |

Akun tersebut hanya untuk development/demo lokal. Ganti atau hapus sebelum deployment; jangan gunakan kata sandi demo di produksi.

## Alur kerja yang tersedia

1. Buat supplier dan barang dengan harga serta aturan komisi.
2. Buat penerimaan; stok barang berkondisi baik hanya bertambah setelah Admin/Manager menyetujui.
3. Proses penjualan; stok dikurangi atomik, harga/komisi dihitung server, dan stok negatif ditolak.
4. Catat retur atau stock opname; perubahan stok menunggu approval.
5. Buat settlement dari item penjualan yang belum pernah direkap, lalu minta approval.
6. Catat pembayaran parsial. Server menolak pembayaran yang melampaui sisa tagihan.
7. Pantau ringkasan dashboard, ledger mutasi, laporan, dan unduh laporan penjualan CSV.
8. Admin dapat mengelola akun pengguna/role dan lokasi melalui antarmuka.

Nomor dokumen diterbitkan server per jenis/periode. Permintaan transaksi offline memakai idempotency key; nomor resmi tetap dibuat oleh server saat sinkronisasi.

## PWA dan mode offline

- Manifest, ikon vektor, service worker versi `titipin-shell-v2`, halaman fallback offline, status koneksi, dan prompt pemasangan tersedia.
- Service worker hanya menyimpan app shell statis; halaman transaksi dan API selalu network-only.
- Master data terbatas (nama/kode supplier, barang, harga jual, saldo per lokasi) disimpan di IndexedDB, bukan Cache Storage. Data supplier keuangan/rekening tidak ikut disimpan.
- Antrean offline hanya menerima penjualan dan hasil stock opname. Sinkronisasi berurutan memakai idempotency key, backoff, validasi server, dan deteksi konflik harga/stok. Penerimaan, approval, retur, settlement, dan pembayaran tetap online.
- Logout menghapus antrean lokal dan referensi cache. Gunakan perangkat bersama dengan hati-hati.
- Service worker memerlukan HTTPS di deployment; `localhost` diperbolehkan browser untuk pengembangan. Hosting wajib memakai HTTPS.

## Perintah pengembangan

```powershell
php artisan migrate
php artisan db:seed
php artisan test
vendor\bin\pint
php artisan route:list
```

Tes alur inti meliputi approval penerimaan dan stock opname, komisi persentase/tetap, larangan stok negatif, idempotensi penjualan, penyesuaian retur pada settlement, approval pembayaran parsial, dan RBAC.

## Catatan deployment

Starter menggunakan MySQL. Atur kredensial melalui environment, `APP_ENV=production`, `APP_DEBUG=false`, session cookie `Secure`, backup, dan HTTPS. Jalankan migrasi melalui pipeline deployment; jangan menaruh `.env`, rekening supplier, atau data operasional di repository. Uji beban/konkurensi sebelum membuka akses kasir.

## Keputusan produk yang masih perlu dikonfirmasi

- Single-tenant atau multi-tenant, jumlah toko/lokasi, kebijakan komisi/diskon/pajak, dan tingkat approval.
- Kebijakan selisih stok, retur supplier, barang hilang/rusak, retensi data, RPO/RTO, serta volume pengguna.
- Integrasi POS, akuntansi, bank, dan kebutuhan ekspor Excel/PDF.
- Hosting produksi, browser/perangkat target, serta alur pemulihan saat sinkronisasi offline konflik.

Fitur portal supplier, ekspor Excel/PDF, integrasi eksternal, dan recovery password otomatis belum termasuk implementasi ini.
