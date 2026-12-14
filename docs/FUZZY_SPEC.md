# Spesifikasi Sistem Pendukung Keputusan Prioritas Pengiriman (Fuzzy Sugeno)

Dokumen ini menjelaskan model yang dipakai aplikasi. Semua angka ada di
`config/fuzzy.php`, `config/shipping.php`, dan `config/zones.php` sehingga dapat
diubah tanpa mengubah kode. Dokumen ini boleh dikutip untuk Bab II dan Bab III.

## 1. Variabel Input

| Simbol | Variabel | Satuan | Rentang | Sumber data |
| --- | --- | --- | --- | --- |
| J | Jarak | km | 0 - 100 | Haversine supplier (PT Jateng Top) ke koordinat toko |
| B | Beban | kg-ekuivalen | 0 - tak terbatas | `max(berat aktual, berat volumetrik)` |
| W | Waktu tunggu | jam | 0 - tak terbatas | Selisih `submitted_at` dengan waktu perhitungan |

Catatan:

- Jarak dihitung dengan rumus Haversine memakai radius bumi 6371 km.
- Berat volumetrik = total volume ban (m3) x densitas 250 kg/m3.
- Volume ban dihitung dari ukuran ban (lihat bagian 6).
- Waktu tunggu dihitung terus-menerus melintasi hari. Order yang tidak
  terkirim tetap menunggu dan nilainya bertambah.

## 2. Fungsi Keanggotaan

Setiap variabel memakai tiga himpunan. Untuk setiap nilai input, jumlah
ketiga derajat keanggotaan selalu sama dengan 1.

### 2.1 Jarak (J, km)

```
Dekat(J)  = 1                                  , J <= 10
          = (35 - J) / 25                      , 10 < J < 35
          = 0                                  , J >= 35

Sedang(J) = 0                                  , J <= 10
          = (J - 10) / 25                      , 10 < J < 35
          = 1                                  , J = 35
          = (60 - J) / 25                      , 35 < J < 60
          = 0                                  , J >= 60

Jauh(J)   = 0                                  , J <= 35
          = (J - 35) / 25                      , 35 < J < 60
          = 1                                  , J >= 60
```

### 2.2 Beban (B, kg-ekuivalen)

```
Ringan(B) = 1                                  , B <= 100
          = (250 - B) / 150                    , 100 < B < 250
          = 0                                  , B >= 250

Sedang(B) = 0                                  , B <= 100
          = (B - 100) / 150                    , 100 < B < 250
          = 1                                  , B = 250
          = (400 - B) / 150                    , 250 < B < 400
          = 0                                  , B >= 400

Berat(B)  = 0                                  , B <= 250
          = (B - 250) / 150                    , 250 < B < 400
          = 1                                  , B >= 400
```

### 2.3 Waktu Tunggu (W, jam)

```
Baru(W)   = 1                                  , W <= 8
          = (24 - W) / 16                      , 8 < W < 24
          = 0                                  , W >= 24

Sedang(W) = 0                                  , W <= 8
          = (W - 8) / 16                       , 8 < W < 24
          = 1                                  , W = 24
          = (48 - W) / 24                      , 24 < W < 48
          = 0                                  , W >= 48

Lama(W)   = 0                                  , W <= 24
          = (W - 24) / 24                      , 24 < W < 48
          = 1                                  , W >= 48
```

## 3. Rule Base (27 Rule)

Bentuk setiap rule:

```
IF Waktu = <himpunan> AND Jarak = <himpunan> AND Beban = <himpunan>
THEN z = 100 x (0,60 x W' + 0,25 x J' + 0,15 x B')
```

dengan nilai crisp:

| Himpunan | Waktu (W') | Jarak (J') | Beban (B') |
| --- | --- | --- | --- |
| Pertama (Baru / Dekat / Ringan) | 0 | 1 | 1 |
| Kedua (Sedang / Sedang / Sedang) | 0,5 | 0,5 | 0,5 |
| Ketiga (Lama / Jauh / Berat) | 1 | 0 | 0 |

Bobot 0,60 untuk waktu tunggu, 0,25 untuk jarak, dan 0,15 untuk beban. Bobot
ini menyatakan bahwa waktu tunggu paling penting agar tidak ada order yang
kelaparan (starvation), lalu jarak, lalu beban.

Derajat aktivasi setiap rule adalah nilai minimum dari tiga derajat
keanggotaan:

```
alpha_i = min(mu_W, mu_J, mu_B)
```

Tabel lengkap 27 rule dan nilai z:

| No | Waktu | Jarak | Beban | z |
| --- | --- | --- | --- | --- |
| 1 | Baru | Dekat | Ringan | 40,0 |
| 2 | Baru | Dekat | Sedang | 32,5 |
| 3 | Baru | Dekat | Berat | 25,0 |
| 4 | Baru | Sedang | Ringan | 27,5 |
| 5 | Baru | Sedang | Sedang | 20,0 |
| 6 | Baru | Sedang | Berat | 12,5 |
| 7 | Baru | Jauh | Ringan | 15,0 |
| 8 | Baru | Jauh | Sedang | 7,5 |
| 9 | Baru | Jauh | Berat | 0,0 |
| 10 | Sedang | Dekat | Ringan | 70,0 |
| 11 | Sedang | Dekat | Sedang | 62,5 |
| 12 | Sedang | Dekat | Berat | 55,0 |
| 13 | Sedang | Sedang | Ringan | 57,5 |
| 14 | Sedang | Sedang | Sedang | 50,0 |
| 15 | Sedang | Sedang | Berat | 42,5 |
| 16 | Sedang | Jauh | Ringan | 45,0 |
| 17 | Sedang | Jauh | Sedang | 37,5 |
| 18 | Sedang | Jauh | Berat | 30,0 |
| 19 | Lama | Dekat | Ringan | 100,0 |
| 20 | Lama | Dekat | Sedang | 92,5 |
| 21 | Lama | Dekat | Berat | 85,0 |
| 22 | Lama | Sedang | Ringan | 87,5 |
| 23 | Lama | Sedang | Sedang | 80,0 |
| 24 | Lama | Sedang | Berat | 72,5 |
| 25 | Lama | Jauh | Ringan | 75,0 |
| 26 | Lama | Jauh | Sedang | 67,5 |
| 27 | Lama | Jauh | Berat | 60,0 |

## 4. Defuzzifikasi

Metode Sugeno orde nol memakai rata-rata berbobot:

```
Skor = sum(alpha_i x z_i) / sum(alpha_i)
```

Hasil dibulatkan dua angka di belakang koma. Jika total alpha nol, skor
ditetapkan 0.

## 5. Label Prioritas

| Label | Syarat |
| --- | --- |
| Mendesak | Waktu tunggu >= 72 jam (mengalahkan semua label lain) |
| Tinggi | Skor >= 60 |
| Sedang | 35 <= Skor < 60 |
| Rendah | Skor < 35 |

Order berlabel Mendesak selalu diurutkan paling atas, berapa pun skornya.
Label dan skor dihitung ulang setiap kali supplier menekan
"Hitung Prioritas Semua", karena waktu tunggu berubah setiap jam.

## 6. Volume dan Beban Ban

Ukuran ban ditulis `lebar/rasio-rim`, contoh `80/90-14`.

```
Diameter luar (mm) = rim x 25,4 + 2 x lebar x rasio / 100
Radius (m)         = diameter luar / 2 / 1000
Volume (m3)        = pi x radius^2 x (lebar / 1000)
Berat volumetrik   = Volume x 250 kg/m3
Beban order        = max(total berat aktual, total berat volumetrik)
```

Contoh `80/90-14`: diameter luar 499,6 mm, volume 0,015683 m3, berat
volumetrik 3,92 kg.

## 7. Ongkos Kirim

```
Ongkir = max(ongkir minimum, ceil((jarak x 2.500) / 100) x 100)
```

Tarif Rp 2.500/km adalah asumsi simulasi yang dijustifikasi dengan studi biaya
operasional kendaraan. Ongkir dibulatkan ke atas per Rp 100 dan tidak dipakai
dalam perhitungan fuzzy. Jarak di atas 100 km ditolak.

## 8. Zona Pengiriman

Zona ditentukan dari jarak dan bearing (arah kompas) supplier ke toko.
Bearing 0 derajat = utara, 90 = timur.

| Zona | Nama | Syarat |
| --- | --- | --- |
| Z1 | Semarang Kota | jarak < 10 km |
| Z3 | Timur (Pantura) | bearing 40 - < 85 |
| Z4 | Tenggara (Purwodadi) | bearing 85 - < 150 |
| Z2 | Selatan | bearing 150 - < 215 |
| Z5 | Barat | bearing 215 - < 330 |
| Z6 | Utara | bearing 330 - < 360 dan 0 - < 40 |

Zona dihitung ulang saat koordinat toko berubah. Supplier dapat mengubah zona
secara manual dari halaman "Zona Toko".

## 9. Algoritma Perencanaan Pengiriman

Masukan: kapasitas kendaraan (default 1500 kg-ekuivalen), jumlah kendaraan per
hari (default 1), dan daftar order submitted/processed yang belum dikirim.

Langkah:

1. Kelompokkan order per zona.
2. Skor zona = skor order tertinggi di zona tersebut.
3. Zona yang memiliki order Mendesak dikerjakan paling awal.
4. Urutkan zona lain menurut skor zona menurun.
5. Isi trip berurutan. Satu order tidak boleh dipecah.
6. Jika satu zona lebih besar dari kapasitas, zona dipecah menjadi beberapa
   trip menurut prioritas order.
7. Order yang tidak muat atau tidak mendapat kendaraan ditunda ke hari
   berikutnya; waktu tunggunya tetap bertambah.
8. Di dalam setiap trip, urutan henti disusun dari jarak terdekat ke terjauh.
9. Order yang bebannya melebihi kapasitas kendaraan tidak pernah diangkut dan
   dilaporkan sebagai order tertunda.

## 10. Contoh Perhitungan

Contoh: jarak 22,5 km, beban 175 kg, waktu tunggu 16 jam.

Derajat keanggotaan:
- Jarak: Dekat 0,5; Sedang 0,5; Jauh 0.
- Beban: Ringan 0,5; Sedang 0,5; Berat 0.
- Waktu: Baru 0,5; Sedang 0,5; Lama 0.

Ada 8 rule aktif, masing-masing alpha 0,5. Nilai z yang aktif: 40; 32,5; 27,5;
20; 70; 62,5; 57,5; 50. Jumlah alpha 4.

```
Skor = 0,5 x (40 + 32,5 + 27,5 + 20 + 70 + 62,5 + 57,5 + 50) / 4
     = 180 / 4 = 45,00
```

Skor 45,00 berarti label "Sedang".

## 11. Nilai Acuan Pengujian

| Jarak (km) | Beban (kg) | Waktu (jam) | Skor |
| --- | --- | --- | --- |
| 5,0 | 80 | 0 | 40,00 |
| 91,3 | 400 | 50 | 60,00 |
| 35,0 | 250 | 24 | 50,00 |
| 22,5 | 175 | 16 | 45,00 |

Keempat nilai ini diuji otomatis di
`tests/Unit/FuzzySugenoServiceTest.php`.
