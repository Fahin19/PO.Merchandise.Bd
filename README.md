# Merchandise Badridduja - Pre Order Kaos

## Isi folder
- `index.html`, `style.css`, `script.js` : halaman web pemesanan
- `img/` : foto baju (`foto-baju.webp`), KOP (`kop.jpg`), foto desain
- `api/pesan.php` : menerima pesanan + upload bukti transfer DP
- `admin.php` : Katalog Pesanan (admin) - lihat pesanan, bukti DP, ubah status, unduh CSV
- `config.php` : password admin, jadwal PO, harga, DP
- `data/katalog.json` : catatan semua pesanan (dibuat otomatis)
- `uploads/bukti/` : gambar bukti transfer DP

## Cara menjalankan
Web ini butuh PHP (versi 7.4 ke atas) agar upload bukti & katalog berfungsi.

1. Lokal (XAMPP/Laragon): taruh folder di `htdocs`, buka `http://localhost/merchandise-bd/`
2. Atau lewat terminal di folder ini: `php -S localhost:8000` lalu buka `http://localhost:8000`
3. Hosting: upload semua isi folder ke public_html (hosting PHP biasa).

## WAJIB sebelum dipublikasikan
1. Buka `config.php`, ganti `admin_password`. Selama masih `GANTI_PASSWORD_INI`, login admin ditolak.
2. Buka `admin.php` di browser untuk melihat Katalog Pesanan.
3. Pastikan folder `data/` dan `uploads/` bisa ditulis oleh PHP (chmod 755 atau 775).
4. Jika memakai Nginx (bukan Apache), file `.htaccess` tidak berlaku. Tambahkan aturan
   `location ~ ^/(data|uploads)/ { deny all; }` agar data pesanan dan bukti transfer tidak bisa dibuka langsung.

## Jadwal PO
Diatur di dua tempat, samakan keduanya: `script.js` (BUKA, TUTUP) dan `config.php` (po_buka, po_tutup).
Saat ini: 20 Desember 2026 s.d. 13 Januari 2027 pukul 23.00 WIB (sesuai KOP).

## Sinkronisasi Google Spreadsheet
1. Buka Google Spreadsheet yang dituju.
2. Pilih **Extensions > Apps Script**, lalu tempel isi `google-apps-script.gs`.
3. Jalankan fungsi `buatStrukturAwal` sekali dan berikan izin yang diminta.
4. Pilih **Deploy > New deployment > Web app**, set **Who has access** menjadi **Anyone**.
5. Pastikan URL deployment dan token di `config.php` sudah sama dengan variabel pada Apps Script.
6. Pesanan baru dan perubahan status otomatis dikirim ke spreadsheet. Gunakan tombol **Sinkronkan Spreadsheet** di halaman admin untuk mengirim ulang seluruh katalog.

## Jika dibuka tanpa PHP
Form tetap berjalan dan struk tetap dibuat, tetapi pesanan TIDAK masuk katalog admin.
Struk akan menampilkan peringatan, dan bukti dikirim manual lewat WhatsApp.
