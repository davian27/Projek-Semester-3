/*
 * =================================================================================
 * SIFARA - ESP32 RFID RC522 SCANNER & HEARTBEAT SKETCH (TANPA LED)
 * =================================================================================
 * Perangkat  : ESP32 Dev Module
 * Sensor     : RFID MFRC522 (SPI)
 * Indikator  : Buzzer (GPIO 4)
 * =================================================================================
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <SPI.h>
#include <MFRC522.h>
#include <ArduinoJson.h>

// ---------------------------------------------------------------------------------
// 1. KONFIGURASI WI-FI & SERVER LARAVEL (SESUAIKAN DENGAN NETWORK ANDA)
// ---------------------------------------------------------------------------------
const char* WIFI_SSID = "NAMA_WIFI_ANDA";         // Ganti dengan SSID Wi-Fi Anda
const char* WIFI_PASSWORD = "PASSWORD_WIFI_ANDA"; // Ganti dengan Password Wi-Fi Anda

// Alamat IP Laptop Server Anda (Port 8000)
const char* SERVER_BASE_URL = "http://192.168.1.20:8000"; // Ganti dengan IP LAN PC server
const char* DEVICE_CODE = "ABSEN-01"; // Kode Perangkat ESP32

// ---------------------------------------------------------------------------------
// 2. PINOUT HARDWARE ESP32, RC522 & BUZZER
// ---------------------------------------------------------------------------------
#define SS_PIN    5   // Pin SDA (SS) MFRC522
#define RST_PIN   22  // Pin RST MFRC522
#define BUZZER_PIN 4  // Pin Buzzer (+)

// Inisialisasi MFRC522
MFRC522 rfid(SS_PIN, RST_PIN);

// Variabel Waktu & Debounce
unsigned long lastHeartbeatTime = 0;
const unsigned long HEARTBEAT_INTERVAL = 30000; // Heartbeat setiap 30 detik
String lastScannedUid = "";
unsigned long lastScanTime = 0;

void setup() {
  Serial.begin(115200);
  delay(1000);
  
  Serial.println("\n=== SIFARA ESP32 RFID SCANNER STARTING ===");

  // Inisialisasi Pin Buzzer
  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, LOW);

  // Inisialisasi SPI & RFID RC522
  SPI.begin(18, 19, 23, 5); // SCK=18, MISO=19, MOSI=23, SS=5
  rfid.PCD_Init();
  Serial.println("RFID MFRC522 Initialized.");

  // Bip 2x penanda startup
  beepBuzzer(80);
  delay(80);
  beepBuzzer(80);

  // Connect ke Wi-Fi
  connectToWiFi();

  // Kirim Heartbeat awal
  sendHeartbeat();
}

void loop() {
  // Auto reconnect Wi-Fi jika terputus
  if (WiFi.status() != WL_CONNECTED) {
    connectToWiFi();
  }

  // Periodic Heartbeat setiap 30 detik
  if (millis() - lastHeartbeatTime >= HEARTBEAT_INTERVAL) {
    sendHeartbeat();
    lastHeartbeatTime = millis();
  }

  // Cek apakah ada kartu RFID ditempelkan
  if (!rfid.PICC_IsNewCardPresent() || !rfid.PICC_ReadCardSerial()) {
    return;
  }

  // Baca UID Kartu RFID
  String currentUid = getCardUidString();
  Serial.println("\n[RFID DETECTED] UID: " + currentUid);

  // Mencegah pembacaan berulang dari kartu yang sama dalam 2.5 detik
  if (currentUid == lastScannedUid && (millis() - lastScanTime < 2500)) {
    rfid.PICC_HaltA();
    rfid.PCD_StopCrypto1();
    return;
  }

  lastScannedUid = currentUid;
  lastScanTime = millis();

  // Bunyi Bip Singkat indikasi kartu terbaca
  beepBuzzer(80);

  // Kirim Data RFID ke Server Laravel
  sendRfidScanToServer(currentUid);

  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();
}

// ---------------------------------------------------------------------------------
// FUNGSI UTAMA KOMUNIKASI API LARAVEL
// ---------------------------------------------------------------------------------

void sendRfidScanToServer(String uid) {
  HTTPClient http;
  String apiUrl = String(SERVER_BASE_URL) + "/api/rfid/scan";
  
  http.begin(apiUrl);
  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<200> doc;
  doc["uid"] = uid;
  doc["device_code"] = DEVICE_CODE;

  String jsonPayload;
  serializeJson(doc, jsonPayload);

  Serial.println("Sending API Request: " + jsonPayload);

  int httpCode = http.POST(jsonPayload);

  if (httpCode > 0) {
    String response = http.getString();
    Serial.printf("[HTTP] Response Code: %d\n", httpCode);
    Serial.println("[HTTP] Response: " + response);

    if (httpCode == 200) {
      // Sukses: Kartu Terdaftar (Bip 2x Singkat)
      beepBuzzer(100);
      delay(80);
      beepBuzzer(100);
    } else {
      // Gagal / RFID Tidak Terdaftar (Bip Panjang 1x)
      beepBuzzer(500);
    }
  } else {
    Serial.printf("[HTTP] Failed, Error: %s\n", http.errorToString(httpCode).c_str());
    // Error Koneksi (Bip 3x)
    for (int i = 0; i < 3; i++) {
      beepBuzzer(60);
      delay(60);
    }
  }

  http.end();
}

void sendHeartbeat() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  String apiUrl = String(SERVER_BASE_URL) + "/api/device/heartbeat";

  http.begin(apiUrl);
  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<150> doc;
  doc["device_code"] = DEVICE_CODE;

  String jsonPayload;
  serializeJson(doc, jsonPayload);

  int httpCode = http.POST(jsonPayload);
  if (httpCode == 200) {
    Serial.println("[HEARTBEAT] Sent to Server.");
  }
  http.end();
}

// ---------------------------------------------------------------------------------
// FUNGSI HELPER HARDWARE
// ---------------------------------------------------------------------------------

void connectToWiFi() {
  Serial.print("Connecting to Wi-Fi: ");
  Serial.println(WIFI_SSID);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 20) {
    delay(500);
    Serial.print(".");
    attempts++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\n[WiFi] Connected! IP: " + WiFi.localIP().toString());
  }
}

String getCardUidString() {
  String uidStr = "";
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) uidStr += "0";
    uidStr += String(rfid.uid.uidByte[i], HEX);
  }
  uidStr.toUpperCase();
  return uidStr;
}

void beepBuzzer(int durationMs) {
  // Tone 2500Hz agar berbunyi nyaring baik di Passive Buzzer maupun Active Buzzer
  tone(BUZZER_PIN, 2500, durationMs);
  digitalWrite(BUZZER_PIN, HIGH);
  delay(durationMs);
  noTone(BUZZER_PIN);
  digitalWrite(BUZZER_PIN, LOW);
}
