SMART STUDY SPOT - STARTER WEBSITE (LOGIN USERNAME)

CARA MENJALANKAN:
1. Ekstrak folder proyek ke C:\xampp\htdocs\
2. Buka XAMPP Control Panel, jalankan Apache dan MySQL.
3. Buka http://localhost/phpmyadmin
4. Impor file database.sql melalui menu Import.
5. Buka http://localhost/Smart_Study_Spot_Starter/

PENDAFTARAN DAN LOGIN:
- Daftar menggunakan nama lengkap, username, password, dan jenis pengguna.
- Username 3–30 karakter, hanya huruf, angka, dan garis bawah (_).
- Password minimal 8 karakter.
- Login menggunakan username dan password. Email tidak digunakan.

PENTING JIKA DATABASE LAMA SUDAH DIIMPOR:
Jika belum ada data akun atau lokasi yang perlu disimpan, buka phpMyAdmin,
pilih database smart_study_spot, lalu hapus database tersebut (Drop).
Setelah itu impor kembali database.sql dari folder proyek versi ini.
Jangan hapus database jika sudah berisi data yang ingin dipertahankan.

AKUN ADMIN:
Setelah mendaftar, buka phpMyAdmin > database smart_study_spot > tab SQL.
Jalankan perintah berikut dan ganti username sesuai akun:
UPDATE users SET role='admin' WHERE username='username-kamu';

CATATAN:
- Fitur yang tersedia: daftar/login, pencarian & filter, detail lokasi, ulasan,
  favorit, pengajuan lokasi pemilik, dan persetujuan admin.
- Peta saat ini membuka OpenStreetMap jika koordinat lokasi sudah tersedia.
- Fasilitas untuk lokasi dapat ditambahkan langsung melalui tabel location_facilities.
- Ganti konfigurasi database di config/database.php jika MySQL memakai password.
- Ini starter untuk pengembangan dan pengujian lokal, belum untuk deployment publik.
