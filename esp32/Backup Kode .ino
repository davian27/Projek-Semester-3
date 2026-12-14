/*
 * =================================================================================
 * SIFARA - ESP32 RFID RC522 + LCD I2C + HEARTBEAT
 * =================================================================================
 * Perangkat  : ESP32 Dev Module
 * Sensor     : RFID MFRC522 (SPI)
 * Display    : LCD I2C 16x2
 * Indikator  : Buzzer (GPIO 4)
 *
 * RC522:
 * SDA/SS -> GPIO 5
 * SCK    -> GPIO 18
 * MISO   -> GPIO 19
 * MOSI   -> GPIO 23
 * RST    -> GPIO 27
 *
 * LCD I2C:
 * SDA    -> GPIO 21
 * SCL    -> GPIO 22
 * =================================================================================
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <SPI.h>
#include <MFRC522.h>
#include <ArduinoJson.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>

// ---------------------------------------------------------------------------------
// 1. KONFIGURASI WI-FI & SERVER LARAVEL
// ---------------------------------------------------------------------------------

const char* WIFI_SSID = "My hospot";
const char* WIFI_PASSWORD = "anantaganteng";

const char* SERVER_BASE_URL = "http://10.146.71.52:8000";
const char* DEVICE_CODE = "ABSEN-01";

// ---------------------------------------------------------------------------------
// 2. PIN HARDWARE
// ---------------------------------------------------------------------------------

// RC522
#define SS_PIN      5
#define RST_PIN     27

// Buzzer
#define BUZZER_PIN  4

// LCD I2C
#define LCD_SDA     21
#define LCD_SCL     22

// ---------------------------------------------------------------------------------
// 3. INISIALISASI HARDWARE
// ---------------------------------------------------------------------------------

MFRC522 rfid(SS_PIN, RST_PIN);

// LCD alamat 0x27, ukuran 16 kolom x 2 baris
LiquidCrystal_I2C lcd(0x27, 16, 2);

// ---------------------------------------------------------------------------------
// 4. VARIABEL WAKTU
// ---------------------------------------------------------------------------------

unsigned long lastHeartbeatTime = 0;

const unsigned long HEARTBEAT_INTERVAL = 30000;

String lastScannedUid = "";

unsigned long lastScanTime = 0;

// ---------------------------------------------------------------------------------
// SETUP
// ---------------------------------------------------------------------------------

void setup() {

  Serial.begin(115200);

  delay(1000);

  Serial.println();
  Serial.println("=================================");
  Serial.println(" SIFARA RFID ATTENDANCE SYSTEM");
  Serial.println("=================================");

  // -------------------------------------------------------------------------------
  // Inisialisasi Buzzer
  // -------------------------------------------------------------------------------

  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, LOW);

  // -------------------------------------------------------------------------------
  // Inisialisasi LCD I2C
  // -------------------------------------------------------------------------------

  Wire.begin(LCD_SDA, LCD_SCL);

  lcd.init();
  lcd.backlight();

  lcd.clear();

  lcd.setCursor(0, 0);
  lcd.print("SIFARA");

  lcd.setCursor(0, 1);
  lcd.print("Starting...");

  delay(1500);

  // -------------------------------------------------------------------------------
  // Inisialisasi SPI & RFID
  // -------------------------------------------------------------------------------

  SPI.begin(18, 19, 23, SS_PIN);

  rfid.PCD_Init();

  Serial.println("RFID MFRC522 Initialized.");

  lcd.clear();

  lcd.setCursor(0, 0);
  lcd.print("RFID Ready");

  lcd.setCursor(0, 1);
  lcd.print("Connecting WiFi");

  // -------------------------------------------------------------------------------
  // Bip startup
  // -------------------------------------------------------------------------------

  beepBuzzer(80);

  delay(80);

  beepBuzzer(80);

  // -------------------------------------------------------------------------------
  // Connect WiFi
  // -------------------------------------------------------------------------------

  connectToWiFi();

  // -------------------------------------------------------------------------------
  // Heartbeat awal
  // -------------------------------------------------------------------------------

  sendHeartbeat();

  // -------------------------------------------------------------------------------
  // Tampilan standby
  // -------------------------------------------------------------------------------

  showWaitingRFID();
}

// ---------------------------------------------------------------------------------
// LOOP
// ---------------------------------------------------------------------------------

void loop() {

  // -------------------------------------------------------------------------------
  // Cek koneksi Wi-Fi
  // -------------------------------------------------------------------------------

  if (WiFi.status() != WL_CONNECTED) {

    lcd.clear();

    lcd.setCursor(0, 0);
    lcd.print("WiFi Terputus");

    lcd.setCursor(0, 1);
    lcd.print("Reconnecting...");

    connectToWiFi();

    showWaitingRFID();
  }

  // -------------------------------------------------------------------------------
  // Heartbeat setiap 30 detik
  // -------------------------------------------------------------------------------

  if (millis() - lastHeartbeatTime >= HEARTBEAT_INTERVAL) {

    sendHeartbeat();

    lastHeartbeatTime = millis();
  }

  // -------------------------------------------------------------------------------
  // Cek kartu RFID
  // -------------------------------------------------------------------------------

  if (!rfid.PICC_IsNewCardPresent()) {
    return;
  }

  if (!rfid.PICC_ReadCardSerial()) {
    return;
  }

  // -------------------------------------------------------------------------------
  // Baca UID
  // -------------------------------------------------------------------------------

  String currentUid = getCardUidString();

  Serial.println();
  Serial.println("[RFID DETECTED] UID: " + currentUid);

  // -------------------------------------------------------------------------------
  // Debounce RFID
  // -------------------------------------------------------------------------------

  if (currentUid == lastScannedUid &&
      (millis() - lastScanTime < 2500)) {

    rfid.PICC_HaltA();
    rfid.PCD_StopCrypto1();

    return;
  }

  lastScannedUid = currentUid;
  lastScanTime = millis();

  // -------------------------------------------------------------------------------
  // Tampilkan RFID terdeteksi
  // -------------------------------------------------------------------------------

  lcd.clear();

  lcd.setCursor(0, 0);
  lcd.print("RFID Terdeteksi");

  lcd.setCursor(0, 1);

  // LCD 16 karakter, UID dipotong jika terlalu panjang
  if (currentUid.length() > 16) {
    lcd.print(currentUid.substring(0, 16));
  } else {
    lcd.print(currentUid);
  }

  // -------------------------------------------------------------------------------
  // Bip kartu terbaca
  // -------------------------------------------------------------------------------

  beepBuzzer(80);

  // -------------------------------------------------------------------------------
  // Kirim ke Laravel
  // -------------------------------------------------------------------------------

  sendRfidScanToServer(currentUid);

  // -------------------------------------------------------------------------------
  // Stop komunikasi RFID
  // -------------------------------------------------------------------------------

  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();
}

// =================================================================================
// FUNGSI KIRIM RFID KE SERVER
// =================================================================================

void sendRfidScanToServer(String uid) {

  HTTPClient http;

  String apiUrl = String(SERVER_BASE_URL) + "/api/rfid/scan";

  Serial.println("API URL: " + apiUrl);

  http.begin(apiUrl);

  http.addHeader("Content-Type", "application/json");

  // -------------------------------------------------------------------------------
  // JSON
  // -------------------------------------------------------------------------------

  StaticJsonDocument<200> doc;

  doc["uid"] = uid;
  doc["device_code"] = DEVICE_CODE;

  String jsonPayload;

  serializeJson(doc, jsonPayload);

  Serial.println("Sending API Request:");
  Serial.println(jsonPayload);

  // -------------------------------------------------------------------------------
  // POST
  // -------------------------------------------------------------------------------

  int httpCode = http.POST(jsonPayload);

  if (httpCode > 0) {

    String response = http.getString();

    Serial.printf("[HTTP] Response Code: %d\n", httpCode);

    Serial.println("[HTTP] Response:");
    Serial.println(response);

    // ---------------------------------------------------------------------------
    // SUCCESS
    // ---------------------------------------------------------------------------

    if (httpCode == 200) {

      lcd.clear();

      lcd.setCursor(0, 0);
      lcd.print("RFID Berhasil");

      lcd.setCursor(0, 1);
      lcd.print("Lanjut Verifikasi");

      // Bip 2x
      beepBuzzer(100);

      delay(80);

      beepBuzzer(100);

      delay(1500);

      showWaitingRFID();
    }

    // ---------------------------------------------------------------------------
    // RFID TIDAK TERDAFTAR / SERVER MENOLAK
    // ---------------------------------------------------------------------------

    else {

      lcd.clear();

      lcd.setCursor(0, 0);
      lcd.print("RFID Ditolak");

      lcd.setCursor(0, 1);
      lcd.print("Tidak Terdaftar");

      // Bip panjang
      beepBuzzer(500);

      delay(1500);

      showWaitingRFID();
    }
  }

  // -------------------------------------------------------------------------------
  // ERROR KONEKSI
  // -------------------------------------------------------------------------------

  else {

    Serial.printf(
      "[HTTP] Failed, Error: %s\n",
      http.errorToString(httpCode).c_str()
    );

    lcd.clear();

    lcd.setCursor(0, 0);
    lcd.print("Server Error");

    lcd.setCursor(0, 1);
    lcd.print("Cek Koneksi");

    // Bip 3x
    for (int i = 0; i < 3; i++) {

      beepBuzzer(60);

      delay(60);
    }

    delay(1500);

    showWaitingRFID();
  }

  http.end();
}

// =================================================================================
// HEARTBEAT
// =================================================================================

void sendHeartbeat() {

  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  HTTPClient http;

  String apiUrl =
    String(SERVER_BASE_URL) + "/api/device/heartbeat";

  http.begin(apiUrl);

  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<150> doc;

  doc["device_code"] = DEVICE_CODE;

  String jsonPayload;

  serializeJson(doc, jsonPayload);

  int httpCode = http.POST(jsonPayload);

  if (httpCode == 200) {

    Serial.println("[HEARTBEAT] Sent to Server.");

  } else {

    Serial.printf(
      "[HEARTBEAT] Failed: %d\n",
      httpCode
    );
  }

  http.end();
}

// =================================================================================
// CONNECT WI-FI
// =================================================================================

void connectToWiFi() {

  Serial.print("Connecting to Wi-Fi: ");
  Serial.println(WIFI_SSID);

  lcd.clear();

  lcd.setCursor(0, 0);
  lcd.print("Connecting WiFi");

  lcd.setCursor(0, 1);
  lcd.print("Please Wait...");

  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  int attempts = 0;

  while (WiFi.status() != WL_CONNECTED &&
         attempts < 20) {

    delay(500);

    Serial.print(".");

    attempts++;
  }

  // -------------------------------------------------------------------------------
  // BERHASIL
  // -------------------------------------------------------------------------------

  if (WiFi.status() == WL_CONNECTED) {

    Serial.println();

    Serial.println(
      "[WiFi] Connected! IP: " +
      WiFi.localIP().toString()
    );

    lcd.clear();

    lcd.setCursor(0, 0);
    lcd.print("WiFi Connected");

    lcd.setCursor(0, 1);

    String ip = WiFi.localIP().toString();

    if (ip.length() > 16) {
      lcd.print(ip.substring(0, 16));
    } else {
      lcd.print(ip);
    }

    delay(1500);
  }

  // -------------------------------------------------------------------------------
  // GAGAL
  // -------------------------------------------------------------------------------

  else {

    Serial.println();

    Serial.println("[WiFi] Connection Failed.");

    lcd.clear();

    lcd.setCursor(0, 0);
    lcd.print("WiFi Failed");

    lcd.setCursor(0, 1);
    lcd.print("Check Network");

    delay(1500);
  }
}

// =================================================================================
// TAMPILAN MENUNGGU RFID
// =================================================================================

void showWaitingRFID() {

  lcd.clear();

  lcd.setCursor(0, 0);
  lcd.print("SIFARA ABSENSI");

  lcd.setCursor(0, 1);
  lcd.print("Tempelkan RFID");
}

// =================================================================================
// BACA UID RFID
// =================================================================================

String getCardUidString() {

  String uidStr = "";

  for (byte i = 0; i < rfid.uid.size; i++) {

    if (rfid.uid.uidByte[i] < 0x10) {

      uidStr += "0";
    }

    uidStr += String(
      rfid.uid.uidByte[i],
      HEX
    );
  }

  uidStr.toUpperCase();

  return uidStr;
}

// =================================================================================
// BUZZER
// =================================================================================

void beepBuzzer(int durationMs) {

  tone(
    BUZZER_PIN,
    2500,
    durationMs
  );

  digitalWrite(
    BUZZER_PIN,
    HIGH
  );

  delay(durationMs);

  noTone(BUZZER_PIN);

  digitalWrite(
    BUZZER_PIN,
    LOW
  );
}