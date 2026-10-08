# ESP32 RFID Scanner SIFARA

Firmware ini membaca UID kartu RFID melalui RC522, mengirim hasil scan ke Laravel, dan memperbarui status live perangkat setiap 30 detik.

Source firmware: [esp32_sifara_scanner.ino](esp32_sifara_scanner.ino)

## Perangkat dan library

- ESP32 Dev Module.
- Modul RFID RC522.
- Buzzer aktif atau pasif.
- Arduino IDE dengan board package ESP32.
- Library ArduinoJson dan MFRC522.

Instal library melalui **Tools → Manage Libraries** di Arduino IDE:

1. `MFRC522` oleh GithubCommunity.
2. `ArduinoJson` oleh Benoit Blanchon.

## Kabel

| ESP32 | RC522 | Keterangan |
| --- | --- | --- |
| GPIO 5 | SDA/SS | Chip select |
| GPIO 18 | SCK | Clock SPI |
| GPIO 19 | MISO | Data dari RC522 |
| GPIO 23 | MOSI | Data ke RC522 |
| GPIO 22 | RST | Reset RC522 |
| 3.3V | 3.3V | Catu daya RC522 |
| GND | GND | Ground |

Hubungkan positif buzzer ke GPIO 4 dan negatifnya ke GND.

## Konfigurasi firmware

Ubah bagian berikut sebelum mengunggah sketch:

```cpp
const char* WIFI_SSID = "NAMA_WIFI_ANDA";
const char* WIFI_PASSWORD = "PASSWORD_WIFI_ANDA";
const char* SERVER_BASE_URL = "http://192.168.1.20:8000";
const char* DEVICE_CODE = "ABSEN-01";
```

`SERVER_BASE_URL` harus memakai IP LAN PC yang menjalankan Laravel. `DEVICE_CODE` harus unik untuk setiap scanner dan sebaiknya sama dengan perangkat yang dicatat pada menu **Perangkat Scanner RFID**.

## Unggah firmware

1. Buka file `esp32_sifara_scanner.ino` di Arduino IDE.
2. Pilih **Tools → Board → ESP32 Arduino → ESP32 Dev Module**.
3. Pilih port COM ESP32.
4. Klik **Upload**.
5. Buka Serial Monitor pada 115200 baud untuk melihat koneksi Wi-Fi, UID RFID, dan respons API.

## Alur kerja

1. Saat ESP32 hidup, perangkat terhubung ke Wi-Fi dan mengirim pembaruan status live.
2. Setiap 30 detik, ESP32 mengirim `POST /api/device/heartbeat` dengan `device_code`.
3. Saat kartu ditempelkan, UID dikonversi menjadi huruf kapital tanpa spasi.
4. ESP32 mengirim `POST /api/rfid/scan` dengan `uid` dan `device_code`.
5. Laravel membuat sesi verifikasi untuk aplikasi Android atau kiosk.

Satu kartu yang sama diabaikan selama 2,5 detik agar tidak tercatat berulang.

## Format request

### Scan RFID

```json
POST /api/rfid/scan
{
  "uid": "A37B219C",
  "device_code": "ABSEN-01"
}
```

### Pembaruan status live

```json
POST /api/device/heartbeat
{
  "device_code": "ABSEN-01"
}
```

## Pola bunyi buzzer

| Bunyi | Arti |
| --- | --- |
| Dua bunyi pendek saat menyala | ESP32 berhasil memulai. |
| Satu bunyi pendek saat kartu dibaca | Kartu terdeteksi. |
| Dua bunyi pendek setelah request | Server merespons request scan. |
| Satu bunyi panjang | Request scan mendapat respons selain `200`. |
| Tiga bunyi pendek | ESP32 gagal terhubung ke server. |

## Pemeriksaan masalah

- Pastikan PC, ESP32, dan perangkat Android memakai jaringan Wi-Fi yang sama.
- Jalankan Laravel dengan `--host=0.0.0.0` dan izinkan port 8000 pada Windows Firewall.
- Gunakan IP LAN PC, bukan `localhost`, pada `SERVER_BASE_URL`.
- Jika Serial Monitor menampilkan kegagalan HTTP, buka alamat server dari browser ponsel untuk memastikan jaringan dapat menjangkaunya.
