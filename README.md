# ElektroMart — Toko Elektronik CRUD Web Application

> Aplikasi web toko elektronik lengkap dengan fitur CRUD, autentikasi, dan e-commerce.

## 📋 Deskripsi

ElektroMart adalah aplikasi web toko elektronik yang dibangun menggunakan PHP, MySQL, HTML, CSS, dan JavaScript. Aplikasi ini mencakup fitur-fitur:

- **CRUD Operations**: Create, Read, Update, Delete produk elektronik
- **Authentication**: Login/Logout dengan role Admin dan User
- **E-Commerce**: Keranjang belanja, checkout, dan manajemen stok
- **Responsive Design**: Mendukung mobile, tablet, dan desktop
- **Modern UI**: Tema dark premium dengan glassmorphism dan animasi

## 🚀 Cara Instalasi

### Prasyarat
- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi

### Langkah Instalasi

1. **Clone/Copy** folder project ke `C:\xampp\htdocs\projek ikky`

2. **Jalankan XAMPP** — Start Apache dan MySQL

3. **Buat Database** — Buka phpMyAdmin (`http://localhost/phpmyadmin`), lalu:
   - Buat database baru: `toko_elektronik`
   - Import file: `sql/database.sql`
   - Atau jalankan command (setelah masuk ke MySQL CLI):
     ```sql
     SOURCE C:/xampp/htdocs/projek ikky/sql/database.sql;
     ```

4. **Akses Aplikasi** — Buka browser: `http://localhost/projek%20ikky/`

## 🔑 Akun Demo

| Role  | Username | Password  |
|-------|----------|-----------|
| Admin | `admin`  | `admin123`|
| User  | `user`   | `user123` |

- **Admin**: Bisa Create, Read, Update, Delete
- **User**: Hanya bisa Read (browse katalog)

## 📁 Struktur Project

```
projek ikky/
├── index.php              # Halaman utama (landing page)
├── login.php              # Halaman login
├── logout.php             # Handler logout
├── catalog.php            # Katalog produk lengkap
├── beli.php               # Keranjang belanja & checkout
├── config/
│   ├── database.php       # Koneksi database (PDO)
│   └── app.php            # Konfigurasi aplikasi
├── includes/
│   ├── header.php         # Header & navigasi
│   ├── footer.php         # Footer
│   ├── auth.php           # Middleware autentikasi
│   └── functions.php      # Fungsi helper (CRUD, dll)
├── admin/
│   ├── index.php          # Dashboard admin
│   ├── products.php       # Manajemen produk
│   ├── product_form.php   # Form tambah/edit produk
│   ├── product_action.php # Handler aksi produk
│   └── orders.php         # Manajemen pesanan
├── api/
│   └── cart.php           # API keranjang (AJAX)
├── assets/
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript
│   └── images/            # Gambar statis
├── uploads/               # Gambar produk (upload)
├── sql/
│   └── database.sql       # Schema & seed data
└── README.md              # Dokumentasi ini
```

## ⚙️ Teknologi

- **Backend**: PHP 7.4+ dengan PDO (prepared statements)
- **Database**: MySQL 5.7+ dengan InnoDB
- **Frontend**: HTML5, CSS3 (custom properties, grid, flexbox), JavaScript ES6+
- **Design**: Dark theme, glassmorphism, responsive, Google Fonts (Inter, Outfit)
- **Security**: Password hashing (bcrypt), CSRF protection, input sanitization, SQL injection prevention

## 🏗️ Fitur Utama

### CRUD Operations
- ✅ **Create**: Form tambah produk dengan validasi client & server-side, upload gambar
- ✅ **Read**: Katalog dengan search, filter kategori, sort, pagination
- ✅ **Update**: Edit produk dengan pre-filled form, konfirmasi dialog
- ✅ **Delete**: Soft delete dengan konfirmasi, fitur restore (undo)

### E-Commerce (Kategori 7)
- ✅ Halaman **Beli** di navbar
- ✅ Tabel harga produk
- ✅ Katalog dengan upload gambar
- ✅ Badge **"Stok Habis"** untuk barang kosong
- ✅ Pilih barang berdasarkan nama & jumlah, total harga ditampilkan

### Authentication (Kategori 8)
- ✅ Login/Logout dengan PHP sessions
- ✅ Admin: Full CRUD access
- ✅ User/Guest: Read only

## 📝 API Documentation

### Cart API (`api/cart.php`)

| Action   | Method | Parameters              | Description              |
|----------|--------|-------------------------|--------------------------|
| `add`    | POST   | `product_id`, `quantity` | Tambah produk ke cart   |
| `update` | POST   | `product_id`, `quantity` | Update jumlah di cart   |
| `remove` | POST   | `product_id`            | Hapus produk dari cart  |
| `get`    | GET    | -                       | Ambil isi keranjang     |

## 📄 License

Project ini dibuat untuk keperluan akademik / tugas kuliah.
# project-native-ikky
