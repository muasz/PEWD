# Room Reservation System - PHP Native

Sistem reservasi ruangan berbasis PHP native dengan panel admin dan user.

## 📋 Fitur

### Admin
- Dashboard dengan statistik
- Kelola ruangan (CRUD)
- Kelola reservasi (approve/reject)
- Lihat semua booking

### User
- Browse ruangan tersedia
- Booking ruangan
- Lihat status reservasi
- Batalkan reservasi (jika masih pending)

## 🚀 Instalasi

### 1. Requirements
- XAMPP (PHP 7.4+, MySQL)
- Web Browser

### 2. Setup Database

1. Buka phpMyAdmin (http://localhost/phpmyadmin)
2. Import file `database.sql`
3. Database `room_reservation` akan otomatis dibuat

### 3. Jalankan Aplikasi

1. Pastikan XAMPP Apache dan MySQL sudah running
2. Buka browser: `http://localhost/PEWD/room-reservation`

## 👤 Akun Default

**Admin:**
- Email: `admin@room.com`
- Password: `password`

## 📁 Struktur Folder

```
room-reservation/
├── admin/                  # Halaman admin
│   ├── index.php          # Dashboard
│   ├── rooms.php          # Kelola ruangan
│   └── reservations.php   # Kelola reservasi
├── user/                   # Halaman user
│   ├── index.php          # Home & booking
│   └── reservations.php   # Reservasi saya
├── config/                 # Konfigurasi
│   ├── database.php       # Koneksi database
│   └── auth.php           # Authentication
├── includes/               # File template
│   ├── header.php
│   ├── footer.php
│   └── navbar.php
├── assets/                 # Asset statis
│   ├── css/
│   └── js/
├── index.php              # Landing page
├── login.php              # Halaman login
├── register.php           # Halaman register
├── logout.php             # Logout
└── database.sql           # SQL schema & data
```

## 🎨 Teknologi

- **Backend:** PHP Native
- **Database:** MySQL
- **Frontend:** Bootstrap 5
- **Icons:** Bootstrap Icons
- **Session:** PHP Session

## 📝 Cara Penggunaan

### Sebagai User:
1. Register akun baru atau login
2. Pilih ruangan yang tersedia
3. Isi form booking (tanggal, waktu, keperluan)
4. Tunggu approval dari admin
5. Cek status di "Reservasi Saya"

### Sebagai Admin:
1. Login dengan akun admin
2. Kelola ruangan di menu "Kelola Ruangan"
3. Approve/reject reservasi di menu "Kelola Reservasi"
4. Monitor statistik di Dashboard

## 🔐 Keamanan

- Password di-hash dengan `password_hash()`
- Prepared statements untuk SQL injection prevention
- Session-based authentication
- Role-based access control

## 📌 Catatan

- Pastikan XAMPP running sebelum mengakses aplikasi
- Default timezone: Asia/Jakarta
- File upload untuk foto ruangan belum diimplementasi (optional)

## 🐛 Troubleshooting

**Database connection error:**
- Cek XAMPP MySQL sudah running
- Cek konfigurasi di `config/database.php`

**403 Forbidden:**
- Pastikan folder di dalam `htdocs`
- Cek permission folder

**Session tidak tersimpan:**
- Cek `php.ini` session.save_path
- Restart Apache

## 📧 Support

Untuk bantuan, silakan hubungi administrator sistem.
