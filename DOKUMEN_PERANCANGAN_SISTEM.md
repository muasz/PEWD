# Dokumen Perancangan Sistem - Room Reservation System

## 📌 Topik yang Dipilih
**Sistem Reservasi Ruangan (Room Reservation System)**

---

## 1. Identifikasi Kebutuhan

### Kebutuhan Fungsional:
1. **Autentikasi & Otorisasi**
   - User dapat register dan login
   - Sistem membedakan role: Admin dan User
   - Session management untuk keamanan

2. **Manajemen Ruangan (Admin)**
   - Admin dapat menambah ruangan baru
   - Admin dapat mengedit data ruangan (nama, deskripsi, kapasitas, status)
   - Admin dapat menghapus ruangan
   - Admin dapat melihat daftar semua ruangan

3. **Manajemen Reservasi (Admin)**
   - Admin dapat melihat semua reservasi
   - Admin dapat menyetujui (approve) reservasi
   - Admin dapat menolak (reject) reservasi
   - Admin dapat menghapus reservasi

4. **Reservasi Ruangan (User)**
   - User dapat melihat daftar ruangan yang tersedia
   - User dapat membuat reservasi dengan memilih tanggal, waktu, dan keperluan
   - Sistem mencegah double booking (konflik jadwal)
   - User dapat melihat status reservasi mereka
   - User dapat membatalkan reservasi yang masih pending

5. **Dashboard & Statistik**
   - Admin melihat statistik: total ruangan, ruangan tersedia, reservasi pending/approved
   - User melihat ruangan tersedia dan reservasi mereka

6. **Landing Page Public**
   - Menampilkan informasi sistem
   - Preview ruangan tersedia (tanpa login)
   - Call-to-action untuk registrasi/login

### Kebutuhan Non-Fungsional:

1. **Keamanan:**
   - Password di-hash menggunakan `password_hash()` PHP
   - Prepared statements untuk mencegah SQL Injection
   - Session-based authentication
   - Role-based access control (RBAC)

2. **Kecepatan:**
   - Response time < 2 detik untuk setiap operasi
   - Query database dioptimasi dengan indexing
   - Pagination untuk data besar

3. **Usability:**
   - UI responsif (mobile-friendly)
   - Navigasi intuitif
   - Feedback real-time untuk setiap aksi
   - Validasi form di client-side dan server-side

4. **Reliability:**
   - Validasi data di backend
   - Error handling yang baik
   - Database backup

5. **Maintainability:**
   - Kode terstruktur dan modular
   - Pemisahan concerns (MVC-like pattern)
   - Dokumentasi kode yang jelas

---

## 2. Arsitektur Sistem

### Arsitektur yang Dipilih: **Multi-Page Application (MPA)**

#### Justifikasi:
1. **Sederhana dan Mudah Dipelajari**
   - MPA cocok untuk aplikasi PHP native
   - Tidak memerlukan framework JavaScript kompleks
   - SEO-friendly karena server-side rendering

2. **Sesuai dengan Tech Stack**
   - PHP native lebih natural dengan MPA
   - Setiap halaman di-render di server
   - Tidak memerlukan API terpisah

3. **Performance yang Baik**
   - Caching di server-side
   - Tidak perlu loading JavaScript framework besar
   - First page load cepat

4. **Maintenance Mudah**
   - Debugging lebih mudah
   - Setiap halaman independent
   - Tidak ada kompleksitas state management

### Alasan Tidak Memilih SPA/Headless API:
- Overhead terlalu besar untuk aplikasi sederhana
- Memerlukan pembelajaran JavaScript framework (React/Vue)
- Kompleksitas deployment lebih tinggi
- Tidak diperlukan untuk kasus penggunaan ini

---

## 3. Tech Stack

### Server-side: **PHP Native**

#### Justifikasi:
1. **Sesuai Requirement**
   - Tugas meminta PHP native (bukan framework)
   - Mudah di-deploy di XAMPP
   - Tidak memerlukan dependency manager kompleks

2. **Keuntungan:**
   - Lightweight dan cepat
   - Kontrol penuh terhadap kode
   - Cocok untuk pembelajaran
   - Kompatibilitas tinggi

3. **Alasan Tidak Pakai Framework (Laravel/CodeIgniter):**
   - Requirement explicitly meminta PHP native
   - Overhead framework tidak diperlukan untuk aplikasi sederhana
   - Lebih mudah dipahami logika dasarnya

### Database: **MySQL (Relational Database)**

#### Justifikasi:
1. **Struktur Data Terstruktur**
   - Data memiliki relasi jelas (users → reservations ← rooms)
   - ACID compliance untuk konsistensi data
   - Foreign key constraints untuk integritas data

2. **Query Kompleks**
   - JOIN untuk menggabungkan data user, room, dan reservation
   - Aggregation untuk statistik dashboard
   - Transaction support untuk operasi kritis

3. **Mature & Reliable**
   - Dokumentasi lengkap
   - Tools pendukung (phpMyAdmin)
   - Terintegrasi baik dengan XAMPP

4. **Alasan Tidak Pakai MongoDB (NoSQL):**
   - Struktur data relasional, bukan document-based
   - Tidak ada kebutuhan untuk schema flexibility
   - MySQL lebih familiar untuk PHP developers
   - Tidak ada kebutuhan untuk horizontal scaling

### Frontend: **Bootstrap 5 + Vanilla JavaScript**

#### Justifikasi:
1. **Responsive & Modern**
   - Mobile-first design
   - Component library lengkap
   - Grid system yang powerful

2. **Development Speed**
   - Pre-built components (navbar, cards, modals, forms)
   - Consistent design language
   - Minimal custom CSS

3. **Browser Compatibility**
   - Support semua browser modern
   - Fallback untuk browser lama

---

## 4. Entity Relationship Diagram (ERD)

```
┌─────────────────────┐
│       USERS         │
├─────────────────────┤
│ PK  id              │
│     name            │
│     email (UNIQUE)  │
│     password        │
│     role (ENUM)     │
│     created_at      │
└─────────────────────┘
          │
          │ 1
          │
          │ N
          ▼
┌─────────────────────┐         ┌─────────────────────┐
│   RESERVATIONS      │         │       ROOMS         │
├─────────────────────┤         ├─────────────────────┤
│ PK  id              │         │ PK  id              │
│ FK  user_id         │─────────│     name            │
│ FK  room_id         │    N:1  │     description     │
│     date            │         │     capacity        │
│     start_time      │         │     image           │
│     end_time        │         │     status (ENUM)   │
│     purpose         │         │     created_at      │
│     status (ENUM)   │         └─────────────────────┘
│     created_at      │
└─────────────────────┘
```

### Relasi:
- **Users (1) → (N) Reservations**: Satu user dapat memiliki banyak reservasi
- **Rooms (1) → (N) Reservations**: Satu ruangan dapat direservasi banyak kali
- **Users → Reservations**: ON DELETE CASCADE (hapus user, hapus reservasinya)
- **Rooms → Reservations**: ON DELETE CASCADE (hapus ruangan, hapus reservasinya)

### Tabel Detail:

#### Table: users
| Field      | Type         | Constraint      | Description                    |
|------------|--------------|-----------------|--------------------------------|
| id         | INT          | PK, AUTO_INC    | Primary key                    |
| name       | VARCHAR(100) | NOT NULL        | Nama lengkap user              |
| email      | VARCHAR(100) | UNIQUE, NOT NULL| Email untuk login              |
| password   | VARCHAR(255) | NOT NULL        | Password (hashed)              |
| role       | ENUM         | DEFAULT 'user'  | 'admin' atau 'user'            |
| created_at | TIMESTAMP    | DEFAULT NOW     | Tanggal registrasi             |

#### Table: rooms
| Field       | Type         | Constraint      | Description                    |
|-------------|--------------|-----------------|--------------------------------|
| id          | INT          | PK, AUTO_INC    | Primary key                    |
| name        | VARCHAR(100) | NOT NULL        | Nama ruangan                   |
| description | TEXT         |                 | Deskripsi ruangan              |
| capacity    | INT          | NOT NULL        | Kapasitas orang                |
| image       | VARCHAR(255) |                 | Path ke gambar ruangan         |
| status      | ENUM         | DEFAULT 'available' | 'available' atau 'unavailable' |
| created_at  | TIMESTAMP    | DEFAULT NOW     | Tanggal dibuat                 |

#### Table: reservations
| Field      | Type      | Constraint      | Description                         |
|------------|-----------|-----------------|-------------------------------------|
| id         | INT       | PK, AUTO_INC    | Primary key                         |
| user_id    | INT       | FK, NOT NULL    | Foreign key ke users.id             |
| room_id    | INT       | FK, NOT NULL    | Foreign key ke rooms.id             |
| date       | DATE      | NOT NULL        | Tanggal reservasi                   |
| start_time | TIME      | NOT NULL        | Jam mulai                           |
| end_time   | TIME      | NOT NULL        | Jam selesai                         |
| purpose    | TEXT      |                 | Keperluan/alasan reservasi          |
| status     | ENUM      | DEFAULT 'pending' | 'pending', 'approved', 'rejected' |
| created_at | TIMESTAMP | DEFAULT NOW     | Tanggal booking dibuat              |

---

## 5. Wireframe (Sketsa UI)

### A. Landing Page (Public)
```
┌─────────────────────────────────────────────────────────┐
│  [Logo] Room Reservation     [Ruangan] [Tentang] [Login]│
├─────────────────────────────────────────────────────────┤
│                                                          │
│         RESERVASI RUANGAN MUDAH & CEPAT                 │
│         Sistem booking online yang memudahkan...         │
│         [Daftar Sekarang]  [Lihat Ruangan]              │
│                                                          │
├─────────────────────────────────────────────────────────┤
│  [4+ Ruangan]  [24/7 Booking]  [100% Aman]              │
├─────────────────────────────────────────────────────────┤
│                  RUANGAN TERSEDIA                        │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐              │
│  │ Ruang A  │  │ Ruang B  │  │ Ruang C  │              │
│  │ 50 orang │  │ 20 orang │  │ 100 orang│              │
│  │ [Book]   │  │ [Book]   │  │ [Book]   │              │
│  └──────────┘  └──────────┘  └──────────┘              │
└─────────────────────────────────────────────────────────┘
```

### B. Login Page
```
┌─────────────────────────────────────┐
│        Room Reservation             │
│     Silakan login untuk melanjutkan │
│                                     │
│     Email:    [____________]        │
│     Password: [____________]        │
│                                     │
│           [LOGIN]                   │
│                                     │
│     Belum punya akun? [Register]    │
│                                     │
│     Demo: admin@room.com/password   │
└─────────────────────────────────────┘
```

### C. Admin Dashboard
```
┌─────────────────────────────────────────────────────────┐
│  [Logo]  Dashboard  |  Kelola Ruangan  |  Reservasi  [👤]│
├─────────────────────────────────────────────────────────┤
│  DASHBOARD ADMIN                                         │
│  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐  │
│  │ Total    │ │ Tersedia │ │ Pending  │ │ Approved │  │
│  │ Ruangan  │ │ 4        │ │ 3        │ │ 10       │  │
│  │ 4        │ │          │ │          │ │          │  │
│  └──────────┘ └──────────┘ └──────────┘ └──────────┘  │
│                                                          │
│  RESERVASI TERBARU                                       │
│  ┌────────────────────────────────────────────────────┐ │
│  │ User     │ Ruangan  │ Tanggal │ Status  │ [Aksi] │ │
│  │ John Doe │ Ruang A  │ 25/11   │ Pending │ [✓][✗]│ │
│  │ Jane     │ Ruang B  │ 26/11   │ Pending │ [✓][✗]│ │
│  └────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────┘
```

### D. User - Browse & Book Ruangan
```
┌─────────────────────────────────────────────────────────┐
│  [Logo]  Home  |  Reservasi Saya                    [👤]│
├─────────────────────────────────────────────────────────┤
│  Selamat Datang, John Doe!                              │
│  Silakan pilih ruangan yang ingin Anda booking.         │
│                                                          │
│  RUANGAN TERSEDIA                                        │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  │
│  │ Ruang Rapat A│  │ Ruang Rapat B│  │ Ruang Seminar│  │
│  │ Ruang besar..│  │ Ruang medium.│  │ Dengan sound │  │
│  │ 👥 50 orang  │  │ 👥 20 orang  │  │ 👥 100 orang │  │
│  │ [Book]       │  │ [Book]       │  │ [Book]       │  │
│  └──────────────┘  └──────────────┘  └──────────────┘  │
│                                                          │
│  [Modal: Book Ruangan]                                   │
│  ┌─────────────────────────────────┐                    │
│  │ Ruang Rapat A (50 orang)        │                    │
│  │ Tanggal:     [DD/MM/YYYY]       │                    │
│  │ Waktu Mulai: [HH:MM]            │                    │
│  │ Waktu Selesai:[HH:MM]           │                    │
│  │ Keperluan:   [____________]     │                    │
│  │        [Batal]  [Kirim]         │                    │
│  └─────────────────────────────────┘                    │
└─────────────────────────────────────────────────────────┘
```

### E. User - Reservasi Saya
```
┌─────────────────────────────────────────────────────────┐
│  [Logo]  Home  |  Reservasi Saya                    [👤]│
├─────────────────────────────────────────────────────────┤
│  RESERVASI SAYA                                          │
│                                                          │
│  ┌────────────────────────────────────────────────────┐ │
│  │ Ruang Rapat A                      [✓ Disetujui]  │ │
│  │ Ruang rapat dengan kapasitas besar...              │ │
│  │ 📅 25/11/2025  ⏰ 09:00 - 12:00                    │ │
│  │ 💬 Keperluan: Meeting Tim                          │ │
│  │ ℹ️  Dibuat: 20/11/2025 10:30                       │ │
│  └────────────────────────────────────────────────────┘ │
│                                                          │
│  ┌────────────────────────────────────────────────────┐ │
│  │ Ruang Seminar                      [⏳ Menunggu]  │ │
│  │ Ruang seminar dengan sound system                  │ │
│  │ 📅 30/11/2025  ⏰ 14:00 - 16:00                    │ │
│  │ 💬 Keperluan: Presentasi Proyek                    │ │
│  │ ℹ️  Dibuat: 24/11/2025 15:00      [Batalkan]      │ │
│  └────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────┘
```

### F. Admin - Kelola Ruangan
```
┌─────────────────────────────────────────────────────────┐
│  Dashboard  |  Kelola Ruangan  |  Reservasi         [👤]│
├─────────────────────────────────────────────────────────┤
│  KELOLA RUANGAN                    [+ Tambah Ruangan]   │
│                                                          │
│  ┌────────────────────────────────────────────────────┐ │
│  │ Nama     │ Deskripsi   │ Kapasitas│ Status │ Aksi │ │
│  │ Ruang A  │ Ruang besar │ 50       │ ✓      │[✎][🗑]│ │
│  │ Ruang B  │ Ruang medium│ 20       │ ✓      │[✎][🗑]│ │
│  │ Seminar  │ Sound system│ 100      │ ✓      │[✎][🗑]│ │
│  └────────────────────────────────────────────────────┘ │
│                                                          │
│  [Modal: Tambah/Edit Ruangan]                            │
│  ┌─────────────────────────────────┐                    │
│  │ Nama Ruangan: [____________]    │                    │
│  │ Deskripsi:    [____________]    │                    │
│  │ Kapasitas:    [____]            │                    │
│  │ Status: [Available ▼]           │                    │
│  │       [Batal]  [Simpan]         │                    │
│  └─────────────────────────────────┘                    │
└─────────────────────────────────────────────────────────┘
```

### G. Admin - Kelola Reservasi
```
┌─────────────────────────────────────────────────────────┐
│  Dashboard  |  Kelola Ruangan  |  Reservasi         [👤]│
├─────────────────────────────────────────────────────────┤
│  KELOLA RESERVASI                                        │
│                                                          │
│  ┌────────────────────────────────────────────────────┐ │
│  │ User  │ Ruangan │ Tanggal│ Waktu │ Status │ Aksi  │ │
│  │ John  │ Ruang A │ 25/11  │09-12  │Pending │[✓][✗]│ │
│  │ Jane  │ Ruang B │ 26/11  │14-16  │Pending │[✓][✗]│ │
│  │ Bob   │ Seminar │ 27/11  │10-15  │Approved│  [🗑] │ │
│  │ Alice │ Ruang A │ 28/11  │08-10  │Rejected│  [🗑] │ │
│  └────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────┘
```

---

## 6. Struktur Folder Project

```
room-reservation/
├── admin/                      # Halaman khusus admin
│   ├── index.php              # Dashboard admin
│   ├── rooms.php              # CRUD ruangan
│   └── reservations.php       # Kelola reservasi
│
├── user/                       # Halaman khusus user
│   ├── index.php              # Browse & book ruangan
│   └── reservations.php       # Lihat reservasi user
│
├── config/                     # Konfigurasi sistem
│   ├── database.php           # Koneksi database
│   └── auth.php               # Authentication helper
│
├── includes/                   # Template components
│   ├── header.php             # HTML head & CSS
│   ├── footer.php             # Footer & scripts
│   └── navbar.php             # Navigation bar
│
├── assets/                     # Static files
│   ├── css/
│   │   └── style.css          # Custom CSS
│   ├── js/
│   │   └── script.js          # Custom JavaScript
│   └── images/                # Uploaded images
│
├── index.php                   # Landing page public
├── login.php                   # Halaman login
├── register.php                # Halaman registrasi
├── logout.php                  # Logout handler
├── database.sql                # Database schema & seed data
└── README.md                   # Dokumentasi
```

---

## 7. Alur Kerja Sistem (User Flow)

### Flow 1: User Registration & Login
```
Start → Landing Page → [Daftar] → Register Form → Submit
                                                     ↓
                                              Validasi Data
                                                     ↓
                                              Insert ke DB
                                                     ↓
                                         Redirect ke Login
                                                     ↓
                                              Login Form
                                                     ↓
                                         Cek Email & Password
                                                     ↓
                                         Create Session
                                                     ↓
                                    [Admin] → Admin Dashboard
                                    [User]  → User Home
```

### Flow 2: User Booking Ruangan
```
User Home → Lihat Ruangan → Pilih Ruangan → Klik [Book]
                                                  ↓
                                         Modal Form Booking
                                                  ↓
                                    Isi (Tanggal, Waktu, Keperluan)
                                                  ↓
                                              Submit
                                                  ↓
                                    Validasi (Tanggal, Waktu, Konflik)
                                                  ↓
                                    Insert Reservasi (status: pending)
                                                  ↓
                                    Success Message → Reservasi Saya
```

### Flow 3: Admin Approve Reservasi
```
Admin Login → Dashboard → Kelola Reservasi → Lihat Pending
                                                  ↓
                                         Pilih Reservasi
                                                  ↓
                                    [Approve] atau [Reject]
                                                  ↓
                                    Update status di database
                                                  ↓
                                    Success Message → Refresh List
```

### Flow 4: Admin Kelola Ruangan
```
Admin Dashboard → Kelola Ruangan → [+ Tambah Ruangan]
                                          ↓
                                   Modal Form Ruangan
                                          ↓
                             Isi (Nama, Deskripsi, Kapasitas, Status)
                                          ↓
                                       Submit
                                          ↓
                                Validasi & Insert DB
                                          ↓
                              Success Message → Refresh List

[Edit] → Modal dengan data existing → Update DB → Success
[Delete] → Konfirmasi → Delete dari DB → Success
```

---

## 8. Fitur Keamanan

1. **Password Hashing**
   - Menggunakan `password_hash()` dengan algoritma bcrypt
   - `password_verify()` untuk validasi login

2. **SQL Injection Prevention**
   - Menggunakan Prepared Statements
   - Parameter binding untuk semua query

3. **Session Management**
   - Session timeout
   - Session fixation prevention
   - Regenerate session ID setelah login

4. **Access Control**
   - Role-based authorization
   - Middleware untuk cek role sebelum akses halaman
   - Redirect otomatis jika unauthorized

5. **Input Validation**
   - Server-side validation
   - Client-side validation (HTML5 + JavaScript)
   - Sanitasi input untuk XSS prevention

6. **CSRF Protection**
   - Token validation untuk form submission (optional enhancement)

---

## 9. Teknologi & Library yang Digunakan

### Backend:
- **PHP 7.4+** - Server-side scripting
- **MySQL 5.7+** - Relational database
- **MySQLi** - Database driver (prepared statements)

### Frontend:
- **HTML5** - Markup language
- **CSS3** - Styling
- **Bootstrap 5.3** - CSS framework
- **Bootstrap Icons** - Icon library
- **Vanilla JavaScript** - Client-side scripting

### Development Tools:
- **XAMPP** - Local development environment
- **phpMyAdmin** - Database management
- **VS Code** - Code editor
- **Chrome DevTools** - Debugging

---

## 10. Kesimpulan

Sistem Room Reservation ini dirancang dengan arsitektur **Multi-Page Application (MPA)** menggunakan **PHP Native** dan **MySQL** sebagai tech stack utama. Pemilihan arsitektur dan teknologi ini didasarkan pada:

1. **Requirement tugas** yang meminta PHP native
2. **Kesederhanaan** untuk pembelajaran dan maintenance
3. **Performance** yang baik untuk aplikasi skala kecil-menengah
4. **Compatibility** dengan XAMPP dan tools standar

Database relasional (MySQL) dipilih karena struktur data yang terstruktur dan memerlukan relasi antar entitas (users, rooms, reservations).

Wireframe dan ERD telah dirancang untuk memberikan gambaran jelas tentang UI/UX dan struktur data sistem.

---

