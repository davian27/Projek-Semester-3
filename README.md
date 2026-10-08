# SIFARA — Sistem Informasi Absensi RFID dan Verifikasi Wajah

SIFARA adalah sistem absensi sekolah yang menggabungkan pembaca kartu RFID ESP32, aplikasi Android atau halaman kiosk sebagai kamera, Laravel sebagai server utama, dan Python untuk verifikasi wajah.

## Arsitektur

```text
ESP32 + RC522
      │ RFID UID
      ▼
Laravel API ── mencari users.rfid_uid ──► verification_tokens
      │                                          │
      │                                          ▼
      │                                  Android/kiosk mengklaim sesi
      │                                          │ foto wajah
      ▼                                          ▼
Face service Python ◄── user_id + foto ── Laravel
      │
      ▼
embeddings/user_{user_id}.npy ──► cocok/tidak cocok ──► attendance
```

RFID menentukan identitas terlebih dahulu. Python hanya membandingkan wajah kamera dengan satu embedding milik pengguna tersebut. Sistem tidak mencari identitas wajah dari seluruh database.

## Fitur

- Login admin menggunakan Laravel UI.
- Manajemen pengguna, foto profil, kartu RFID, perangkat scanner, jadwal, dan informasi sekolah.
- Registrasi wajah 1–3 foto dari kamera atau berkas JPG/JPEG, PNG, atau WebP.
- Embedding gabungan per pengguna pada `face-service/embeddings/user_{id}.npy`.
- Verifikasi RFID → user → satu embedding wajah dengan maksimal tiga percobaan.
- Absensi hanya disimpan setelah RFID dan wajah tervalidasi.
- Status `hadir` atau `terlambat` berdasarkan jadwal dan toleransi admin.
- Halaman kiosk dan aplikasi Android dengan informasi sekolah serta pengumuman.
- Satu perangkat kamera mengklaim satu sesi RFID; perangkat lain tidak membuka kamera pada sesi yang sama.

## Kebutuhan

- PHP 8.1 atau lebih baru dan Composer.
- MySQL atau MariaDB.
- Node.js dan npm untuk aset frontend Laravel.
- Python 3.10 atau lebih baru untuk face service.
- ESP32 Dev Module, RC522, buzzer, dan Arduino IDE.
- Android Studio dengan JDK 17 untuk membangun aplikasi Android.

## Menjalankan server web

1. Salin konfigurasi lingkungan dan isi pengaturan database.

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

2. Atur nilai database pada `.env`, lalu instal dependensi dan struktur database.

   ```powershell
   composer install
   npm install
   php artisan migrate
   php artisan storage:link
   npm run build
   ```

3. Jalankan Laravel agar dapat diakses oleh ESP32 dan Android di Wi-Fi yang sama.

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

4. Jalankan face service pada PC server dalam terminal terpisah.

   ```powershell
   cd face-service
   python -m venv .venv
   .\.venv\Scripts\Activate.ps1
   pip install -r requirements.txt
   python app.py
   ```

Tambahkan alamat face service pada `.env` Laravel jika diperlukan:

```env
PYTHON_FACE_SERVICE_URL=http://127.0.0.1:5000
```

Setelah memperbarui `.env`, jalankan `php artisan config:clear`.

## Konfigurasi awal admin

1. Buka `http://localhost:8000/register` untuk membuat akun pengguna, atau jalankan seeder yang tersedia.
2. Masuk sebagai admin dan buka **Data Pengguna** untuk membuat atau mengubah data siswa.
3. Buka **Registrasi Kartu RFID** untuk memasangkan UID kartu dengan siswa.
4. Buka **Registrasi Wajah**, pilih siswa, lalu daftarkan 1–3 foto dengan wajah tunggal yang jelas.
5. Atur jam masuk, istirahat, pulang, toleransi keterlambatan, tampilan attendance, dan informasi sekolah melalui menu pengaturan.

## Endpoint perangkat

| Method | Endpoint | Pemanggil | Fungsi |
| --- | --- | --- | --- |
| `POST` | `/api/rfid/scan` | ESP32 | Mengirim UID kartu dan membuat sesi verifikasi. |
| `POST` | `/api/device/heartbeat` | ESP32 | Memperbarui status live perangkat. |
| `GET` | `/api/attendance/mobile-settings` | Android | Mengambil nama sekolah, latar, dan pengumuman. |
| `GET` | `/api/attendance/active-session?station_id={uuid}` | Android | Mengklaim sesi RFID untuk satu perangkat kamera. |
| `POST` | `/api/attendance/verify-face` | Android/kiosk | Mengirim foto dan memverifikasi wajah pada sesi yang diklaim. |

Endpoint pemindaian RFID dan heartbeat dibatasi laju request. Jalankan sistem pada jaringan sekolah yang tepercaya. Face service Python hanya mendengarkan `127.0.0.1`, sehingga Laravel di PC yang sama dapat mengaksesnya tanpa membuka port tersebut ke perangkat lain.

## Dokumen komponen

- [Aplikasi Android](android-attendance/README.md)
- [ESP32 dan RC522](esp32/README.md)
- [Face service Python](face-service/README.md)

## Alur absensi

1. ESP32 membaca kartu dan mengirim UID ke Laravel.
2. Laravel menemukan pengguna dari `users.rfid_uid` lalu membuat token sesi selama tiga menit.
3. Android atau kiosk pertama yang memeriksa token mengklaim sesi melalui `station_id`.
4. Perangkat pemilik sesi mengambil foto wajah dan mengirimnya bersama token serta `station_id`.
5. Laravel meneruskan `user_id` dan foto ke Python.
6. Python membaca satu embedding `user_{id}.npy`, menghitung jarak, lalu mengembalikan hasil kecocokan.
7. Laravel mencatat absensi jika verifikasi sesuai dan confidence memenuhi batas 60%.

## Catatan operasional

- Gunakan alamat IPv4 PC, misalnya `http://192.168.1.20:8000`, pada ESP32 dan Android. Jangan gunakan `localhost` di perangkat lain.
- Jalankan `php artisan migrate` setelah mengambil perubahan yang memiliki migration baru.
- Jalankan ulang Python face service setelah mengubah kode pada folder `face-service`.
- Pastikan Windows Firewall mengizinkan koneksi masuk ke port Laravel `8000` dari jaringan lokal.
