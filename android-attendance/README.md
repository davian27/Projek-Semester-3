# SIFARA Absensi Android

Aplikasi Android ini menggunakan ESP32 + RC522 yang sudah terpasang untuk membaca RFID. Aplikasi membuka kamera depan setelah Laravel menerima tap RFID, lalu mengirim foto ke Laravel. Laravel tetap meneruskan verifikasi ke Python dan menyimpan absensi di database server.

## Menjalankan server agar bisa diakses HP

1. Hubungkan PC dan HP ke jaringan Wi-Fi yang sama.
2. Cari alamat IPv4 PC di jaringan Wi-Fi, misalnya `192.168.1.20`.
3. Dari folder Laravel, jalankan:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

4. Pastikan Windows Firewall mengizinkan koneksi masuk ke port `8000`.
5. Jalankan layanan Python seperti biasa di PC. Laravel tetap menghubungi Python melalui URL service yang ada di `.env`.
6. Buka aplikasi Android, isi alamat server dengan `http://192.168.1.20:8000`, lalu tekan **Simpan**.

Jangan isi `localhost` atau `127.0.0.1` di HP; alamat itu menunjuk ke HP sendiri. Konfigurasi HTTP pada aplikasi ditujukan untuk jaringan lokal. Untuk penggunaan melalui internet atau jaringan publik, gunakan HTTPS dan jangan membuka service Python langsung ke internet.

## Membuka proyek Android

Buka folder `android-attendance` dengan Android Studio. Proyek memakai Android Gradle Plugin 9.3.0, JDK 17, Android SDK 36, dan CameraX 1.6.2. Izinkan Android Studio mengunduh komponen Gradle/SDK yang diminta, lalu jalankan konfigurasi `app` ke perangkat Android.

Endpoint aplikasi berada di `routes/api.php`:

- `GET /api/attendance/active-session`
- `POST /api/attendance/verify-face`

Endpoint `active-session` memerlukan query `station_id` berbentuk UUID. Aplikasi membuat ID unik dan menyimpannya di perangkat. Satu perangkat akan mengklaim sesi RFID; perangkat lain tidak membuka kamera selama sesi tersebut aktif. Request `verify-face` juga harus mengirim `station_id` yang sama.

Kedua endpoint memakai logika token dan verifikasi absensi yang sama dengan kiosk web. Batas tiga percobaan wajah tetap diperiksa oleh Laravel.

## Mode uji pengenalan wajah

Admin dapat mengaktifkan **Uji pengenalan wajah melalui Android** di menu **Perangkat Scanner RFID** pada web. Setelah mode aktif, tempelkan kartu RFID yang wajahnya sudah terdaftar. Aplikasi Android akan menampilkan kamera seperti biasa, tetapi tombol hasil menyediakan **Tes Lagi** dan tidak ada catatan presensi yang dibuat. Satu token uji berlaku 30 menit; token presensi biasa tetap berlaku tiga menit dan tidak terpengaruh.

Matikan mode uji dari web untuk menghentikan pengujian. Sesi uji yang sudah dibuat tidak akan dialihkan menjadi presensi. Aplikasi Android perlu dibuild dan dipasang ulang setelah mengubah kode Android untuk mendukung tombol tes berulang.

Setelah menambahkan dukungan klaim perangkat, jalankan migrasi Laravel:

```powershell
php artisan migrate
```

Build dan pasang ulang APK Android agar perangkat mengirim `station_id`.
