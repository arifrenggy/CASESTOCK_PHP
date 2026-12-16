# CASESTOCK - PHP Native + MySQL

Aplikasi web inventori casing HP (PHP native + MySQL/MariaDB) untuk login admin, kelola produk, barang masuk/keluar, peringatan ROP, dan laporan.

## Persyaratan
- XAMPP (Apache + MySQL/MariaDB)
- Browser (Chrome/Edge/Firefox)
- VS Code (opsional, untuk edit kode)

## Struktur Project
Project ini berada di folder:
- `C:\xampp\htdocs\casestock\CASESTOCK_PHP`

File penting:
- `login.php` : halaman login admin
- `index.php` : dashboard
- `products.php` : kelola produk casing
- `stock.php` : catat stok masuk dan stok keluar (menu Catat Stok)
- `stock_in.php` / `sales.php` : alamat lama, otomatis diarahkan ke `stock.php`
- `reports.php` : laporan/riwayat
- `config/database.php` : koneksi database (PDO)
- `database.sql` : struktur database + data awal (admin demo)

## Cara Cepat Tanpa MySQL (SQLite)
Butuh PHP saja. Dari folder project jalankan:

```bash
CASESTOCK_SQLITE=1 php -S localhost:8080
```

Lalu buka `http://localhost:8080/login.php` dan login `admin` / `admin123`.
Database SQLite dibuat otomatis di `data/casestock.sqlite` beserta data contoh.

Di Windows PowerShell:

```powershell
$env:CASESTOCK_SQLITE=1; php -S localhost:8080
```

## Langkah-langkah Penggunaan (XAMPP)

### 1. Siapkan folder project
1. Pastikan folder project ada di: `C:\xampp\htdocs\casestock\CASESTOCK_PHP`
2. Jika Anda memindahkan project, letakkan di dalam folder `htdocs` XAMPP.

### 2. Jalankan Apache dan MySQL
1. Buka **XAMPP Control Panel**.
2. Klik **Start** pada **Apache**.
3. Klik **Start** pada **MySQL**.
4. Pastikan status keduanya berjalan (Running).

### 3. Buat/import database
1. Buka browser dan masuk ke `http://localhost/phpmyadmin`.
2. Klik tab **Import**.
3. Klik **Choose File** lalu pilih file `database.sql` dari folder project:
   - `C:\xampp\htdocs\casestock\CASESTOCK_PHP\database.sql`
4. Klik **Go** / **Import**.
5. Jika berhasil, database `casestock` akan dibuat beserta tabel:
   - `admins`
   - `products`
   - `stock_movements`

Alternatif (tab SQL): buka tab **SQL** di phpMyAdmin, paste isi `database.sql`, lalu jalankan.

### 4. Cek konfigurasi koneksi database (jika perlu)
Konfigurasi default ada di `config/database.php`:
- host: `localhost`
- database: `casestock`
- user: `root`
- password: `` (kosong, default XAMPP)

Ubah nilai tersebut jika pengaturan MySQL Anda berbeda.

### 5. Buka website
Buka URL berikut di browser:
- `http://localhost/casestock/CASESTOCK_PHP/login.php`

### 6. Login admin demo
Gunakan akun demo bawaan:
- Username: `admin`
- Password: `admin123`

Setelah login berhasil, Anda akan diarahkan ke dashboard.

## Cara Menggunakan Fitur

Tombol aksi utama dan label **Admin Konter** selalu berada di kanan atas
setiap halaman. Notifikasi berhasil/gagal (tambah, ubah, hapus, catat
stok) tampil sebagai pop-up di kanan atas selama 2 detik lalu hilang
sendiri.

### Dashboard (`index.php`)
- Kartu ringkasan: jenis casing, total unit stok, stok minimum, dan
  stok habis.
- Panel **Perlu dipesan ulang** untuk casing yang mencapai batas ROP,
  dan panel **Aktivitas stok terbaru**.
- Tidak ada tombol Catat stok di dashboard; pencatatan lewat menu
  **Catat Stok** di sidebar.

### Data Casing (`products.php`)
- Tombol **+ Tambah casing** di kanan atas untuk menambah casing baru
  (kode, nama, tipe HP, varian, warna, harga, stok, parameter ROP).
- Pencarian kode/nama/tipe HP dan filter status.
- Status berwarna: **Aman** hijau, **Hampir habis** oranye,
  **Habis** merah.
- Tombol aksi **Ubah** dan **Hapus** sejajar rapi di kolom Aksi.
  Casing yang sudah punya riwayat stok tidak bisa dihapus.

### Catat Stok (`stock.php`)
- Tombol **+ Stok masuk** dan **Stok keluar** di kanan atas menuju
  kartu masing-masing di halaman yang sama.
- Stok masuk menambah stok; stok keluar (Terjual/Rusak/Hilang/Lainnya)
  menguranginya dan tidak boleh melebihi stok tersedia.
- Riwayat tercatat sebagai pergerakan stok `IN`/`OUT`.
- Alamat lama `stock_in.php` dan `sales.php` otomatis diarahkan ke
  halaman ini.

### Riwayat & Laporan (`reports.php`)
- Riwayat barang masuk dan keluar, terbaru di atas.
- Posisi stok dan ROP per casing, lengkap dengan status berwarna.
- Tombol **Cetak laporan** di kanan atas.

## Rumus ROP (Reorder Point)
Aplikasi menggunakan rumus:
- `ROP = (rata-rata permintaan per hari x lead time) + safety stock`

Produk dianggap perlu restock ketika:
- `stok <= ROP`

## Troubleshooting

### Tidak bisa login admin
Cek hal berikut:
1. **Apache dan MySQL aktif** di XAMPP.
2. Database `casestock` sudah di-import dari `database.sql`.
3. URL yang dibuka benar: `http://localhost/casestock/CASESTOCK_PHP/login.php`
4. Gunakan kredensial demo: `admin` / `admin123`.
5. Pastikan konfigurasi `config/database.php` sesuai (default XAMPP: user `root`, password kosong).

Jika muncul error koneksi database:
- Pastikan MySQL berjalan.
- Pastikan nama database adalah `casestock`.

Jika tabel rusak / muncul error seperti `Table ... doesn't exist in engine` (InnoDB rusak/orphan):
1. Backup dulu folder `C:\xampp\mysql\data\casestock\` (jika ada data penting).
2. Stop MySQL di XAMPP.
3. Hapus database `casestock` yang rusak, lalu start MySQL kembali.
4. Import ulang `database.sql` melalui phpMyAdmin.
5. Coba login kembali dengan akun demo.

### Halaman blank / error PHP
- Pastikan membuka melalui Apache (`http://localhost/...`), bukan double-click file PHP.
- Cek error log Apache/PHP di XAMPP jika masih bermasalah.

## Catatan Keamanan dan Logika Stok
Ini adalah prototipe/bahan pembelajaran. Sebelum digunakan produksi,
ganti password admin demo, gunakan akun database khusus (bukan `root`
tanpa password), dan aktifkan HTTPS.
- Login hanya menerima password yang cocok dengan hash di tabel `admins`.
  Ganti password demo `admin123` sebelum dipakai sungguhan, misalnya lewat
  phpMyAdmin dengan hash baru dari `password_hash()`.
- Semua form yang mengubah data dilindungi token CSRF; hapus casing dan
  keluar (logout) memakai POST, bukan tautan GET.
- Casing yang sudah punya riwayat stok masuk/keluar tidak bisa dihapus,
  agar riwayat laporan tidak hilang.
- Jumlah stok masuk/keluar harus bilangan bulat lebih dari 0, dan stok
  keluar tidak bisa melebihi sisa stok.
- Status Hampir habis memakai batas ROP yang dibulatkan ke atas, sama
  dengan kolom Min. yang ditampilkan: ROP = (D x L) + SS.
- Mode SQLite: folder `data/` berisi file database dan dilengkapi
  `.htaccess` penolak akses web untuk Apache/XAMPP. Server bawaan PHP
  (`php -S`) mengabaikan `.htaccess`, jadi mode SQLite hanya untuk
  pemakaian lokal, bukan dipasang menghadap internet.
