# 🏟️ SportBook — PHP Murni (Tanpa Framework)
**Kelompok 7 | Pemrograman Web 2**

---

## 📁 Struktur Folder
```
sportbook/                       ← Letakkan di htdocs/sportbook/
├── index.php                    ← Landing Page
├── config/
│   └── db.php                   ← Koneksi DB + Google OAuth config
├── includes/
│   └── auth.php                 ← Session, helper functions
├── assets/css/
│   └── style.css                ← Global CSS
├── auth/
│   ├── login.php                ← Halaman login
│   ├── register.php             ← Halaman register
│   ├── google_redirect.php      ← Redirect ke Google
│   ├── google_callback.php      ← Callback dari Google
│   └── logout.php
├── pages/
│   ├── user/
│   │   ├── dashboard.php
│   │   ├── lapangan.php
│   │   ├── booking_form.php
│   │   ├── booking.php
│   │   ├── booking_detail.php
│   │   └── pembayaran.php
│   └── admin/
│       ├── dashboard.php
│       ├── booking.php
│       ├── booking_detail.php
│       ├── pembayaran.php
│       ├── lapangan.php
│       └── users.php
├── uploads/
│   └── bukti_pembayaran/        ← Upload bukti bayar user
└── database.sql                 ← Import ke phpMyAdmin
```

---

## 🚀 Cara Menjalankan

### Step 1 — Install XAMPP
Download: https://www.apachefriends.org
Jalankan **Apache** + **MySQL**

### Step 2 — Copy Project
Salin folder `sportbook` ke:
```
C:\xampp\htdocs\sportbook\
```

### Step 3 — Import Database
1. Buka: http://localhost/phpmyadmin
2. Klik **New** → buat database: `sportbook`
3. Klik database `sportbook` → tab **Import**
4. Pilih file `database.sql` → klik **Go**

### Step 4 — Jalankan
Buka browser: **http://localhost/sportbook**

---

## 🔐 Akun Default

| Role  | Email                  | Password  |
|-------|------------------------|-----------|
| Admin | admin@sportbook.com    | password  |
| User  | (daftar sendiri)       | —         |

> Catatan: Password admin di database.sql menggunakan hash Laravel.
> Jalankan query ini di phpMyAdmin untuk reset password admin:
> ```sql
> UPDATE users SET password='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE email='admin@sportbook.com';
> ```
> Password setelah reset: **password**

---

## 🔑 Setup Google Login (Opsional)

1. Buka: https://console.cloud.google.com
2. Buat Project → APIs & Services → Credentials
3. Create Credentials → OAuth Client ID → Web Application
4. Authorized redirect URIs:
   ```
   http://localhost/sportbook/auth/google_callback.php
   ```
5. Copy Client ID & Secret ke `config/db.php`:
   ```php
   define('GOOGLE_CLIENT_ID',     'xxxx.apps.googleusercontent.com');
   define('GOOGLE_CLIENT_SECRET', 'GOCSPX-xxxx');
   ```

---

## 📱 Fitur Lengkap

### 👤 User
- ✅ Register & Login Email
- ✅ Login dengan Google
- ✅ Lihat & filter lapangan
- ✅ Booking lapangan (cek konflik otomatis)
- ✅ Kalkulasi harga otomatis
- ✅ Upload bukti pembayaran
- ✅ Riwayat booking & tracking status
- ✅ Batalkan booking

### 🛡️ Admin
- ✅ Dashboard statistik
- ✅ Konfirmasi / tolak booking
- ✅ Verifikasi pembayaran (lihat foto bukti)
- ✅ CRUD Lapangan (tambah/edit/hapus)
- ✅ Manajemen User (lihat/hapus/reset password)

---

## 🌐 Akses dari Laptop Lain (Satu WiFi)

1. Cari IP laptop kamu: `ipconfig` (Windows) → cari IPv4
2. Buka dari laptop lain: `http://192.168.x.x/sportbook`
3. Pastikan firewall Windows mengizinkan koneksi masuk

---

*Dibuat untuk Tugas Presentasi Pemrograman Web 2 — Kelompok 7*
