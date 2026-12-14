# SIFARA Face Service

Layanan Flask ini membuat embedding wajah saat registrasi dan memverifikasi wajah pengguna yang berasal dari kartu RFID menggunakan beberapa frame kamera berurutan.

## Metode

Pustaka `face_recognition` membuat encoding wajah 128 dimensi. Saat registrasi, 1–3 encoding dirata-ratakan dan disimpan sebagai:

```text
embeddings/user_{user_id}.npy
```

Saat absensi, layanan memeriksa urutan mata terbuka, tertutup, lalu terbuka pada semua frame kamera untuk mendeteksi kedipan. Setelah liveness dasar tersebut lolos, embedding identitas hanya dihitung untuk maksimal dua frame mata terbuka dengan rasio mata terbaik, lalu dirata-ratakan dan dibandingkan dengan embedding pengguna pada kartu RFID. Ini mengurangi ekstraksi embedding berulang tanpa mengurangi pemeriksaan liveness per frame. Tidak ada pencarian wajah ke seluruh pengguna.

Ambang jarak yang digunakan adalah `0.40`. Nilai `1 - distance` hanya skor jarak terbalik, bukan probabilitas atau jaminan akurasi. Liveness kedipan membantu menolak foto diam, tetapi tidak tahan terhadap replay video atau serangan presentasi yang lebih canggih.

## Instalasi dan menjalankan

```powershell
cd face-service
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
python app.py
```

Service tersedia di `http://127.0.0.1:5000` dan hanya dapat diakses dari PC server. Laravel menggunakan nilai `PYTHON_FACE_SERVICE_URL` pada `.env`, dengan default yang sama.

## Endpoint

| Method | Endpoint | Payload | Fungsi |
| --- | --- | --- | --- |
| `GET` | `/health` | — | Mengecek status service. |
| `POST` | `/register` | `user_id`, `images` | Membuat atau memperbarui embedding dari 1–3 foto. |
| `POST` | `/verify` | `user_id`, `images` (6-10 frame) | Memeriksa kedipan, lalu membandingkan wajah dengan embedding pengguna. |
| `POST` | `/reset` | `user_id` | Menghapus embedding dan foto referensi pengguna. |

Foto harus berupa Base64. Layanan menerima gambar maksimal 1,5 MB dan membatasi resolusi agar penggunaan memori terkendali.
