# Rencana Pengembangan Sistem Ongkir Berdasarkan Jarak (Per KM) - IDEW BAKERY

## 1. Latar Belakang Masalah
Pada sistem checkout saat ini, pesanan online yang diantar ke lokasi pelanggan belum memperhitungkan biaya transportasi (ongkos kirim). Hal ini berisiko mengurangi margin keuntungan toko bahkan menyebabkan kerugian, terutama jika:
- Jarak pengantaran cukup jauh.
- Nilai belanja pelanggan relatif kecil dibandingkan biaya bensin/ongkos kurir.

Oleh karena itu, diperlukan sistem perhitungan ongkir otomatis berbasis jarak (per kilometer) dari lokasi toko ke lokasi pelanggan.

---

## 2. Opsi Metode Pengiriman untuk Pelanggan
Di halaman checkout, pelanggan akan diberikan 2 pilihan:
1. **Ambil di Toko (Self Pick-up):**
   - Pelanggan mengambil pesanan langsung di outlet Idew Bakery.
   - Biaya ongkir: **Rp 0 (Gratis)**.
2. **Pesan Antar (Delivery):**
   - Pesanan diantar oleh kurir toko ke alamat pelanggan.
   - Biaya ongkir dihitung otomatis berdasarkan jarak tempuh (KM).

---

## 3. Opsi Pendekatan Teknis Menentukan Jarak (KM)

| No | Pendekatan | Deskripsi | Kelebihan | Kekurangan |
|:---|:---|:---|:---|:---|
| **A** | **Leaflet.js + OpenStreetMap (Rekomendasi Utama)** | Menggunakan peta open-source dengan tombol "Gunakan Lokasi Saya" (GPS Browser) & pin point lokasi di peta. Jarak dihitung via formula koordinat (Haversine / OSRM API). | **100% Gratis**, tanpa perlu kartu kredit/API key berbayar, mudah dipasang di PHP/JS. | Memerlukan izin akses lokasi dari browser pelanggan. |
| **B** | **Google Maps Distance Matrix API** | Menggunakan layanan peta resmi Google Maps untuk menghitung jarak rute jalan raya secara presisi. | Sangat akurat mengikuti rute jalan & kondisi lalu lintas. | Memerlukan akun Google Cloud Platform, billing kartu kredit, dan kuota berbayar jika limit habis. |
| **C** | **Zona / Radius Kecamatan (Tanpa Peta)** | Pelanggan memilih kecamatan/kelurahan pengiriman yang tarifnya sudah ditentukan sebelumnya oleh admin. | Paling sederhana, tanpa perlu GPS atau peta. | Kurang presisi jika dalam satu kecamatan jaraknya bervariasi jauh. |

---

## 4. Skema Rumus Perhitungan Biaya Ongkir
Format tarif fleksibel yang dapat dikonfigurasi melalui menu Pengaturan Admin:
- **Tarif Dasar (Minimum Fare):** Contoh: Rp 5.000 untuk 1 - 2 km pertama.
- **Tarif per KM Berikutnya:** Contoh: Rp 2.500 / km.
- **Batas Radius Maksimal:** Contoh: Maksimal 15 km. Jika melebihi batas, pesanan antar ditolak atau dialihkan ke opsi ambil sendiri (mencegah kue rusak di jalan).
- **Gratis Ongkir Bersyarat (Opsional):** Gratis ongkir jika total belanja mencapai nominal tertentu (misal: > Rp 150.000 dalam radius < 5 km).

---

## 5. Rencana Perubahan Sistem & File Terkait

### A. Database (`katalog_kue`)
Penambahan kolom pada tabel `orders`:
- `delivery_type` : `ENUM('pickup', 'delivery') DEFAULT 'pickup'`
- `distance_km` : `DECIMAL(6,2) DEFAULT 0.00`
- `shipping_cost` : `INT(11) DEFAULT 0`
- `customer_lat` : `DECIMAL(10,8) NULL`
- `customer_lng` : `DECIMAL(11,8) NULL`

Tabel pengaturan (`settings` atau tabel baru `delivery_settings`):
- `store_lat`, `store_lng` (koordinat toko)
- `store_address` (alamat toko)
- `base_shipping_cost` (ongkir dasar)
- `base_distance_km` (jarak dasar)
- `per_km_cost` (tarif per km)
- `max_delivery_distance` (jarak maksimal pengantaran)

### B. Antarmuka Checkout (`checkout.php`)
- Pilihan radio/card: "Ambil di Toko" vs "Pesan Antar".
- Container peta mini & tombol GPS saat opsi "Pesan Antar" dipilih.
- Input catatan patokan alamat (misal: "Depan pos ronda").
- Update real-time rincian total pembayaran:
  - Subtotal Pesanan
  - Biaya Pengiriman (Ongkir)
  - **Total Pembayaran Akhir**

### C. Backend Checkout (`proses_checkout.php`)
- Validasi tipe pengiriman.
- Validasi ulang jarak dan perhitungan ongkir di sisi server (mencegah manipulasi harga lewat browser console).
- Menyimpan data ongkir dan koordinat ke database `orders`.

### D. Panel Admin (`admin/`)
- **`admin/settings.php`**: Form untuk mengatur titik lokasi toko & tarif ongkir per km.
- **`admin/detail_pesanan.php`**: Menampilkan rincian ongkir, jenis pengiriman, serta tombol link ke Google Maps untuk memudahkan kurir mengantar pesanan.

---

## 6. Progres Pengerjaan Bertahap

- [x] **Tahap 1: Database & Panel Pengaturan Admin** (SELESAI)
  - Auto-migrasi kolom baru pada tabel `orders` (`delivery_type`, `distance_km`, `shipping_cost`, `customer_lat`, `customer_lng`) di [admin/config.php](file:///c:/xampp/htdocs/si/admin/config.php).
  - Penambahan default key-value pengiriman di tabel `settings`.
  - Tab baru **"Pengiriman & Ongkir"** di [admin/settings.php](file:///c:/xampp/htdocs/si/admin/settings.php) dilengkapi Leaflet.js map picker, tombol GPS, skema tarif ongkir, radius pengantaran maksimal, promo gratis ongkir, dan kalkulator simulasi live.
  - Handler penyimpanan form di [admin/process_settings.php](file:///c:/xampp/htdocs/si/admin/process_settings.php).
- [x] **Tahap 2: Frontend Checkout & Peta Interaktif Leaflet.js** (SELESAI)
  - Pilihan metode "Ambil di Toko" (Rp 0) vs "Pesan Antar (Delivery)".
  - Pin peta interaktif pelanggan (draggable pin), pin outlet toko Idew Bakery, dan garis rute pengantaran.
  - Tombol "📍 Gunakan Lokasi Saya" (GPS Browser).
  - Kalkulasi jarak tempuh (KM) dengan rumus Haversine terkalibrasi dan biaya ongkir real-time.
  - Deteksi batas maksimal radius pengantaran & banner promo gratis ongkir.
  - Rincian total pembayaran transparan di Mini Summary (Subtotal + Ongkir = Total).
- [x] **Tahap 3: Backend Checkout & Validasi Server-Side** (SELESAI)
  - Validasi ketat metode pengiriman dan kelengkapan koordinat/alamat pengantaran.
  - Verifikasi dan rekalkulasi jarak via rumus Haversine terkalibrasi di sisi server (mencegah manipulasi angka browser inspect).
  - Validasi batas radius jangkauan maksimal pengantaran toko.
  - Perhitungan ongkir final server-side (`subtotal + shipping_cost = total_amount`).
  - Penyimpanan data `delivery_type`, `distance_km`, `shipping_cost`, `customer_lat`, `customer_lng` ke tabel `orders`.
- [x] **Tahap 4: Tampilan Riwayat & Panel Kurir/Admin** (SELESAI)
  - Tampilan rincian subtotal, ongkir, dan total pembayaran di [tracking.php](file:///c:/xampp/htdocs/si/tracking.php).
  - Badge pengiriman (*Delivery* vs *Ambil di Toko*) di daftar riwayat pelanggan dan daftar pesanan admin [admin/pesanan.php](file:///c:/xampp/htdocs/si/admin/pesanan.php).
  - Tombol **"📍 Buka Rute di Google Maps"** pada [admin/detail_pesanan.php](file:///c:/xampp/htdocs/si/admin/detail_pesanan.php) untuk navigasi kurir langsung ke titik koordinat pelanggan.
  - Link WhatsApp langsung ke nomor pelanggan untuk kurir.

---

## 7. Kesimpulan & Panduan Singkat Penggunaan

1. **Pengaturan Tarif & Toko:**
   Buka panel admin menu **Pengaturan** -> Tab **Pengiriman & Ongkir** ([admin/settings.php](file:///c:/xampp/htdocs/si/admin/settings.php)). Admin dapat mengatur titik toko di peta, tarif dasar, tarif per km, batas radius maksimal, dan promo gratis ongkir.
2. **Pengalaman Belanja Pelanggan:**
   Di halaman [checkout.php](file:///c:/xampp/htdocs/si/checkout.php), pelanggan memilih **Ambil di Toko** (Rp 0) atau **Pesan Antar**. Jika memilih antar, pelanggan dapat menggunakan GPS atau menggeser pin di peta untuk melihat jarak & ongkir secara transparan.
3. **Pengantaran Kurir:**
   Admin / kurir membuka detail pesanan di [admin/detail_pesanan.php](file:///c:/xampp/htdocs/si/admin/detail_pesanan.php) dan cukup mengklik tombol **"Buka Rute di Google Maps"** untuk langsung bernavigasi ke rumah pelanggan.

---

### Update Revisi Lokasi Toko:
- **Titik Koordinat Akurat Toko IDEW BAKERY**: Telah disesuaikan ke lokasi outlet nyata di **Bandar Lampung**:
  - **Alamat**: *Jl. Merbau No.33, Tj. Gading, Kec. Kedamaian, Kota Bandar Lampung, Lampung 35128*
  - **Koordinat**: `Latitude: -5.425217`, `Longitude: 105.277040` (Sesuai titik pin Google Maps Idew Bakery).
- **Fitur Pencarian Alamat (Geocoding)**:
  - Di [admin/settings.php](file:///c:/xampp/htdocs/si/admin/settings.php): Ditambahkan kolom pencarian lokasi di peta (OpenStreetMap Nominatim), tombol instan *"Reset ke Idew Bakery"*, dan parser otomatis koordinat / link Google Maps.
  - Di [checkout.php](file:///c:/xampp/htdocs/si/checkout.php): Ditambahkan kolom pencarian alamat/kelurahan bagi pembeli untuk memudahkan pemosisian pin rumah tanpa harus geser peta jauh.

---

## 8. Revisi Sistem: Beralih ke 100% Ambil di Toko (Self Pick-up Only)

Sesuai evaluasi alur operasional IDEW BAKERY, fitur pesan antar (delivery) dan perhitungan ongkos kirim ditiadakan agar kualitas kue tetap terjaga dan alur pemesanan lebih sederhana:

- [x] **Penghapusan Fitur Antar & Ongkir**:
  - Di [checkout.php](file:///c:/xampp/htdocs/si/checkout.php) dan [proses_checkout.php](file:///c:/xampp/htdocs/si/proses_checkout.php): Opsi Pesan Antar, peta lokasi rumah pelanggan, dan perhitungan ongkir dihilangkan (ongkir selalu Rp 0).
  - Ditambahkan input **Rencana Tanggal & Jam Pengambilan** (`pickup_date`, `pickup_time`) serta informasi lokasi outlet + tombol Google Maps.
  - Metode pembayaran disederhanakan menjadi **QRIS** dan **Tunai (Bayar di Toko)**.
- [x] **Alur Status Bertahap Baru**:
  - Status `dikirim` diganti menjadi `siap_diambil` (**Siap Diambil**) pada database (`orders.status`), [tracking.php](file:///c:/xampp/htdocs/si/tracking.php), [profil.php](file:///c:/xampp/htdocs/si/profil.php), dan seluruh panel admin ([admin/pesanan.php](file:///c:/xampp/htdocs/si/admin/pesanan.php), [admin/detail_pesanan.php](file:///c:/xampp/htdocs/si/admin/detail_pesanan.php), [admin/update_status.php](file:///c:/xampp/htdocs/si/admin/update_status.php), [admin/index.php](file:///c:/xampp/htdocs/si/admin/index.php), [admin/api_laporan.php](file:///c:/xampp/htdocs/si/admin/api_laporan.php), [admin/export_laporan.php](file:///c:/xampp/htdocs/si/admin/export_laporan.php), [admin/laporan.php](file:///c:/xampp/htdocs/si/admin/laporan.php)).
  - Urutan tahap: **Menunggu Konfirmasi** → **Sedang Diproses** → **Siap Diambil** → **Selesai**.
- [x] **Penyederhanaan Pengaturan Admin**:
  - Tab **Pengiriman & Ongkir** pada [admin/settings.php](file:///c:/xampp/htdocs/si/admin/settings.php) & [admin/process_settings.php](file:///c:/xampp/htdocs/si/admin/process_settings.php) diubah menjadi **Outlet & Pengambilan** untuk mengelola titik peta outlet bagi pelanggan.



