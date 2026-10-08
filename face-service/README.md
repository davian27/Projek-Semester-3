# SIFARA Face Service

Layanan Flask ini membuat embedding wajah saat registrasi dan memverifikasi satu foto kamera terhadap embedding pengguna yang berasal dari kartu RFID.

## Metode

Pustaka `face_recognition` membuat encoding wajah 128 dimensi. Saat registrasi, 1–3 encoding dirata-ratakan dan disimpan sebagai:

```text
embeddings/user_{user_id}.npy
```

Saat absensi, layanan hanya membaca embedding pengguna yang diberikan Laravel. Tidak ada pencarian wajah ke seluruh pengguna.

Confidence dihitung dari `1 - distance`. Ambang yang digunakan adalah 60%, setara dengan distance maksimal `0.40`.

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
| `POST` | `/verify` | `user_id`, `image` | Membandingkan foto dengan satu embedding pengguna. |
| `POST` | `/reset` | `user_id` | Menghapus embedding dan foto referensi pengguna. |

Foto harus berupa Base64. Layanan menerima gambar maksimal 1,5 MB dan membatasi resolusi agar penggunaan memori terkendali.
