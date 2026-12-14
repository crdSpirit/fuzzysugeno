# Changelog

## Versi 2.0 - Desember 2026

### Bug yang diperbaiki

1. `UserSeeder` memakai variabel `$toko4` yang tidak ada. Seeder sekarang
   mencari `TOKO-004` dengan benar.
2. `OrderController::removeItem` tidak ada meskipun route dan tombol hapus
   memanggilnya. Method ditambahkan dan hanya boleh menghapus item dari draft
   milik toko sendiri.
3. Route `orders.checkout` yang tidak dipakai dihapus.
4. `RoleMiddleware` memakai `next($request)` untuk superadmin. Diperbaiki
   menjadi `$next($request)`.
5. Route `POST /supplier/shipments/{order}/ship` berada di luar grup supplier.
   Semua route kirim barang sekarang hanya untuk supplier.
6. `addItem`, `previewCheckout`, `finalCheckout`, `edit`, dan `removeItem`
   sekarang memakai satu pemeriksaan pemilik dan status draft.
7. `finalCheckout` dapat dipanggil dua kali dan membuat stok minus. Sekarang
   memakai transaksi, row lock, wajib draft, wajib ada item, dan wajib stok
   cukup. Waktu submit disimpan di `submitted_at`.
8. Supplier dapat menghitung fuzzy pada draft order. Sekarang hanya order
   submitted dan processed yang diproses.
9. `ShipmentController::ship` menulis `shipped_at` yang tidak ada. Kolom
   `shipped_at` dan `delivered_at` ditambahkan, diisi saat kirim, dan supplier
   dapat menandai order selesai.
10. Status `shipped` tidak ada di filter dan badge. Sekarang ada, dan status
    `completed` dapat dicapai.
11. Kartu "selesai" di dashboard supplier menghitung order milik supplier
    sendiri. Sekarang menghitung semua order.
12. Hapus sparepart yang dipakai order menyebabkan error foreign key. Sekarang
    ditangkap dan memberi pesan jelas.
13. Formula fuzzy yang disalin di dua controller diganti satu service.
14. Tombol "proses semua" yang mengklik tombol satu per satu dengan jeda dan
    `sessionStorage` diganti satu endpoint batch di server.
15. `Store` tidak menyimpan `city`, `province_name`, `city_name`,
    `district_name`, dan `subdistrict_name`. Kolom itu sekarang fillable.
16. Pendaftaran toko tanpa koordinat langsung gagal di langkah ongkir. Sekarang
    customer diarahkan ke halaman profil toko dengan pesan jelas.
17. Nilai fuzzy lama memiliki lubang jarak 10-20 km dan skor cadangan 60 tanpa
    dasar. Diganti model baru yang derajat keanggotaannya selalu berjumlah 1.
18. Data pesanan dummy lama berada di luar jangkauan. StoreSeeder sekarang
    hanya menyimpan satu toko di luar 100 km sebagai kasus uji validasi.

### Fitur baru

1. Mesin Fuzzy Sugeno orde nol tiga variabel: jarak, beban, dan waktu tunggu.
   Semua parameter ada di `config/fuzzy.php`.
2. 27 rule lengkap, bobot 0,60/0,25/0,15, label Tinggi/Sedang/Rendah, dan
   label Mendesak untuk waktu tunggu 72 jam atau lebih.
3. Setiap perhitungan menyimpan `fuzzy_detail` (JSON) dan `calculated_at`.
   Halaman detail order punya panel "Lihat Perhitungan" langkah demi langkah.
4. Endpoint batch "Hitung Prioritas Semua" menghitung ulang semua order
   submitted/processed yang belum dikirim dalam satu transaksi.
5. Volume ban dihitung otomatis dari ukuran `lebar/rasio-rim` lewat observer.
   Kolom `fuzzy_weight_value` dihapus.
6. Beban order memakai nilai terbesar antara berat aktual dan berat
   volumetrik (densitas 250 kg/m3). `total_volume` dan `total_load` disimpan
   di order.
7. Ongkir dipindah ke `config/shipping.php`: Rp 2.500/km, dibulatkan ke atas
   per Rp 100, batas layanan 100 km, dan ongkir minimum yang dapat diatur.
8. Zona pengiriman Z1 sampai Z6 berdasarkan jarak dan bearing, lengkap dengan
   halaman "Zona Toko" untuk override supplier.
9. Halaman "Rencana Pengiriman": pilih tanggal, kapasitas, dan jumlah
   kendaraan. Sistem membentuk trip per zona, memecah zona yang melebihi
   kapasitas, menunda order yang tidak muat, dan menyusun henti dari terdekat.
10. Lembar kurir siap cetak (A4 landscape) berisi trip, zona, urutan henti,
    toko, alamat, telepon, item, beban, dan label prioritas.
11. Daftar order supplier diurutkan Mendesak dulu, lalu skor, lalu order
    terlama, dan menampilkan label, skor, waktu tunggu, serta zona.
12. Nilai enum lama Cepat/Normal/Lambat dimigrasikan ke label baru lewat
    migration yang berjalan di MySQL.
13. Seeder baru: zona, 17 customer dummy Semarang, dan 30 order demo dengan
    sebaran waktu tunggu empat hari, termasuk satu order jauh-berat yang
    menunggu lebih dari 72 jam dan satu order dekat-ringan yang baru masuk.

### Perubahan data

- Tabel `zones` dan `delivery_trips`.
- Kolom `zone_id` di `stores`.
- Kolom `submitted_at`, `total_volume`, `total_load` di `orders`.
- Kolom dimensi ban dan `volume_m3` di `spareparts`.
- Kolom `unit_volume` dan `total_volume` di `order_items`.
- Kolom prioritas, detail fuzzy, `calculated_at`, `shipped_at`,
  `delivered_at`, `delivery_trip_id`, dan `stop_sequence` di `shipments`.
- Tabel `distances` dan model `Distance` dihapus karena tidak dipakai.

### Kode mati yang dihapus

- `ShipmentController::show` dan view `shipments/show`.
- `resources/views/dashboard.blade.php`.
- `resources/views/supplier/orders.blade.php`.
- Blok komentar di `SupplierDashboardController`.
- `Order::scopeFilter`.
- Model `Distance` dan migration `distances`.

### Pengujian

- 4 nilai acuan fuzzy, jumlah keanggotaan = 1, dan aturan 72 jam.
- Resolver zona untuk semua sektor.
- Parser ukuran ban dan volume.
- Algoritma perencanaan (urutan zona, pemecahan kapasitas, henti terdekat,
  order yang tidak muat).
- Siklus order: draft, tambah item, hapus item, ongkir, checkout, checkout
  ganda ditolak, order kosong ditolak, order milik toko lain ditolak, kirim
  hanya oleh supplier, dan alur prioritas sampai selesai.
- Registrasi langsung login dan diarahkan ke profil toko.

Total: 28 test lulus.
