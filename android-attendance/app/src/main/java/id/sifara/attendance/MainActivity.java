package id.sifara.attendance;

import android.Manifest;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.Matrix;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.util.Base64;
import android.util.Log;
import android.view.View;
import android.view.Gravity;
import android.view.ViewGroup;
import android.view.animation.Animation;
import android.view.animation.ScaleAnimation;
import android.widget.Button;
import android.widget.EditText;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.camera.core.CameraSelector;
import androidx.camera.core.ImageCapture;
import androidx.camera.core.ImageCaptureException;
import androidx.camera.core.Preview;
import androidx.camera.lifecycle.ProcessCameraProvider;
import androidx.camera.view.PreviewView;
import androidx.core.content.ContextCompat;
import androidx.exifinterface.media.ExifInterface;

import com.google.common.util.concurrent.ListenableFuture;

import org.json.JSONObject;
import org.json.JSONArray;

import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.IOException;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;
import java.util.UUID;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class MainActivity extends AppCompatActivity {
    private static final String TAG = "SifaraAttendance";
    private static final String PREFS = "sifara_mobile";
    private static final String SERVER_URL_KEY = "server_url";
    private static final String STATION_ID_KEY = "station_id";
    private static final int MAX_ATTEMPTS = 3;

    private enum Screen { WAITING, CAMERA, PROCESSING, SUCCESS, FAILURE, FACE_ERROR, SERVER_ERROR }

    private final Handler mainHandler = new Handler(Looper.getMainLooper());
    private final ExecutorService worker = Executors.newSingleThreadExecutor();

    private EditText serverUrlInput;
    private TextView statusView;
    private TextView serverStatusText;
    private TextView serverAddressText;
    private TextView pageTitle;
    private TextView schoolNameView;
    private TextView schoolTaglineView;
    private TextView schoolSloganView;
    private TextView failureTitleView;
    private TextView failureMessageView;
    private TextView attemptCountView;
    private TextView faceErrorTitleView;
    private TextView faceErrorMessageView;
    private TextView faceErrorAttemptsView;
    private TextView resultNameView;
    private TextView resultClassView;
    private TextView resultNisView;
    private TextView resultSessionView;
    private TextView resultStatusView;
    private TextView resultDateTimeView;
    private LinearLayout announcementsList;
    private ImageView schoolLogoView;
    private ImageView schoolBackgroundView;
    private ImageView resultPhotoView;
    private ImageView toolbarBackView;
    private View serverStatusDot;
    private View configAction;
    private View serverConfigCard;
    private View waitingPanel;
    private View cameraPanel;
    private View processingPanel;
    private View successPanel;
    private View failurePanel;
    private View faceErrorPanel;
    private View serverErrorPanel;
    private View rfidPulse;
    private PreviewView previewView;
    private FrameLayout cameraContainer;
    private Button captureButton;
    private Button retryButton;
    private Button faceErrorRetryButton;
    private Button serverRetryButton;
    private LinearLayout pageContent;

    private String activeToken;
    private String stationId;
    private String ignoredToken;
    private String activeStudentName;
    private String activeStudentNis;
    private String activeStudentClass;
    private String schoolLogoPath;
    private String schoolBackgroundPath;
    private ProcessCameraProvider cameraProvider;
    private ImageCapture imageCapture;
    private ActivityResultLauncher<String> cameraPermissionRequest;
    private Screen currentScreen = Screen.WAITING;
    private boolean serverConnected;
    private boolean pollInProgress;
    private boolean sessionCleanupInProgress;
    private boolean configExpanded;
    private boolean activeTestMode;
    private Animation rfidPulseAnimation;

    private final Runnable pollRunnable = this::pollForRfidSession;
    private final Runnable resetResultRunnable = this::resetAfterResult;
    private final Runnable settingsRefreshRunnable = new Runnable() {
        @Override
        public void run() {
            loadSchoolSettings();
            mainHandler.postDelayed(this, 5 * 60 * 1000L);
        }
    };

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);
        bindViews();
        centerTabletContent();
        wireActions();

        SharedPreferences preferences = getSharedPreferences(PREFS, MODE_PRIVATE);
        String savedUrl = preferences.getString(SERVER_URL_KEY, "");
        stationId = preferences.getString(STATION_ID_KEY, null);
        if (stationId == null || stationId.trim().isEmpty()) {
            stationId = UUID.randomUUID().toString();
            preferences.edit().putString(STATION_ID_KEY, stationId).apply();
        }
        serverUrlInput.setText(savedUrl);
        serverAddressText.setText(savedUrl);

        cameraPermissionRequest = registerForActivityResult(
                new ActivityResultContracts.RequestPermission(), granted -> {
                    if (granted) {
                        Log.i(TAG, "Izin kamera diberikan");
                        initializeCamera();
                        if (activeToken != null) showCameraForSession();
                    } else {
                        Log.w(TAG, "Izin kamera ditolak");
                        showFaceError("Izin kamera diperlukan untuk verifikasi wajah.", 0, false);
                    }
                });

        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA)
                == PackageManager.PERMISSION_GRANTED) {
            initializeCamera();
        } else {
            cameraPermissionRequest.launch(Manifest.permission.CAMERA);
        }

        if (getServerUrl() == null) {
            configExpanded = true;
            serverConfigCard.setVisibility(View.VISIBLE);
            setServerConnection(false, "Server belum diatur");
            setWaitingMessage("Masukkan alamat server PC untuk memulai absensi.");
            showScreen(Screen.WAITING);
        } else {
            serverConfigCard.setVisibility(View.GONE);
            setServerConnection(false, "Menghubungkan ke server...");
            loadSchoolSettings();
            mainHandler.postDelayed(settingsRefreshRunnable, 5 * 60 * 1000L);
            showScreen(Screen.WAITING);
            closePreviousSessionsThenPoll();
        }
    }

    private void bindViews() {
        serverUrlInput = findViewById(R.id.serverUrl);
        statusView = findViewById(R.id.status);
        serverStatusText = findViewById(R.id.serverStatusText);
        serverAddressText = findViewById(R.id.serverAddressText);
        pageTitle = findViewById(R.id.pageTitle);
        schoolNameView = findViewById(R.id.schoolName);
        schoolTaglineView = findViewById(R.id.schoolTagline);
        schoolSloganView = findViewById(R.id.schoolSlogan);
        schoolLogoView = findViewById(R.id.schoolLogo);
        schoolBackgroundView = findViewById(R.id.appBackground);
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.S) {
            float blurRadius = 22f * getResources().getDisplayMetrics().density;
            schoolBackgroundView.setRenderEffect(android.graphics.RenderEffect.createBlurEffect(
                    blurRadius, blurRadius, android.graphics.Shader.TileMode.CLAMP));
        }
        resultPhotoView = findViewById(R.id.resultPhoto);
        resultNameView = findViewById(R.id.resultName);
        resultClassView = findViewById(R.id.resultClass);
        resultNisView = findViewById(R.id.resultNis);
        resultSessionView = findViewById(R.id.resultSession);
        resultStatusView = findViewById(R.id.resultStatus);
        resultDateTimeView = findViewById(R.id.resultDateTime);
        announcementsList = findViewById(R.id.announcementsList);
        failureTitleView = findViewById(R.id.failureTitle);
        failureMessageView = findViewById(R.id.failureMessage);
        attemptCountView = findViewById(R.id.attemptCount);
        faceErrorTitleView = findViewById(R.id.faceErrorTitle);
        faceErrorMessageView = findViewById(R.id.faceErrorMessage);
        faceErrorAttemptsView = findViewById(R.id.faceErrorAttempts);
        serverStatusDot = findViewById(R.id.serverStatusDot);
        configAction = findViewById(R.id.configAction);
        serverConfigCard = findViewById(R.id.serverConfigCard);
        waitingPanel = findViewById(R.id.waitingPanel);
        cameraPanel = findViewById(R.id.cameraPanel);
        processingPanel = findViewById(R.id.processingPanel);
        successPanel = findViewById(R.id.successPanel);
        failurePanel = findViewById(R.id.failurePanel);
        faceErrorPanel = findViewById(R.id.faceErrorPanel);
        serverErrorPanel = findViewById(R.id.serverErrorPanel);
        rfidPulse = findViewById(R.id.rfidPulse);
        toolbarBackView = findViewById(R.id.toolbarBack);
        previewView = findViewById(R.id.cameraPreview);
        cameraContainer = findViewById(R.id.cameraContainer);
        captureButton = findViewById(R.id.captureVerify);
        retryButton = findViewById(R.id.retryButton);
        faceErrorRetryButton = findViewById(R.id.faceErrorRetryButton);
        serverRetryButton = findViewById(R.id.serverRetryButton);
        pageContent = findViewById(R.id.pageContent);
    }

    private void wireActions() {
        findViewById(R.id.saveServer).setOnClickListener(view -> saveServerUrl());
        configAction.setOnClickListener(view -> {
            configExpanded = !configExpanded;
            serverConfigCard.setVisibility(configExpanded ? View.VISIBLE : View.GONE);
            ((TextView) configAction).setText(configExpanded ? "Tutup" : "Atur");
        });
        toolbarBackView.setOnClickListener(view -> cancelCurrentSession());
        captureButton.setOnClickListener(view -> captureAndVerify());
        retryButton.setOnClickListener(view -> showCameraForSession());
        faceErrorRetryButton.setOnClickListener(view -> showCameraForSession());
        findViewById(R.id.cancelButton).setOnClickListener(view -> cancelCurrentSession());
        findViewById(R.id.faceErrorCancelButton).setOnClickListener(view -> cancelCurrentSession());
        findViewById(R.id.serverRetryButton).setOnClickListener(view -> retryServerConnection());
        findViewById(R.id.serverExitButton).setOnClickListener(view -> finish());
        findViewById(R.id.successBackButton).setOnClickListener(view -> {
            if (activeTestMode) showCameraForSession();
            else resetAfterResult();
        });
    }

    private void centerTabletContent() {
        if (getResources().getConfiguration().smallestScreenWidthDp < 600) return;
        int densityWidth = (int) (680 * getResources().getDisplayMetrics().density);
        int availableWidth = getResources().getDisplayMetrics().widthPixels
                - (int) (32 * getResources().getDisplayMetrics().density);
        FrameLayout.LayoutParams params = (FrameLayout.LayoutParams) pageContent.getLayoutParams();
        params.width = Math.min(densityWidth, availableWidth);
        params.gravity = Gravity.TOP | Gravity.CENTER_HORIZONTAL;
        pageContent.setLayoutParams(params);
    }

    private void saveServerUrl() {
        String value = serverUrlInput.getText().toString().trim();
        while (value.endsWith("/")) value = value.substring(0, value.length() - 1);
        if (!(value.startsWith("http://") || value.startsWith("https://"))) {
            setWaitingMessage("Alamat server harus diawali http:// atau https://");
            return;
        }

        getSharedPreferences(PREFS, MODE_PRIVATE).edit().putString(SERVER_URL_KEY, value).apply();
        activeToken = null;
        ignoredToken = null;
        mainHandler.removeCallbacks(pollRunnable);
        hideCamera();
        serverAddressText.setText(value);
        configExpanded = false;
        serverConfigCard.setVisibility(View.GONE);
        ((TextView) configAction).setText("Atur");
        setServerConnection(false, "Menghubungkan ke server...");
        setWaitingMessage("Menunggu kartu RFID dari reader...");
        showScreen(Screen.WAITING);
        loadSchoolSettings();
        mainHandler.removeCallbacks(settingsRefreshRunnable);
        mainHandler.postDelayed(settingsRefreshRunnable, 5 * 60 * 1000L);
        closePreviousSessionsThenPoll();
    }

    private String getServerUrl() {
        String value = getSharedPreferences(PREFS, MODE_PRIVATE)
                .getString(SERVER_URL_KEY, "");
        return value == null || value.trim().isEmpty() ? null : value.trim().replaceAll("/+$", "");
    }

    private String getActiveSessionUrl(String baseUrl) {
        return baseUrl + "/api/attendance/active-session?station_id=" + stationId + "&client=android";
    }

    private void closePreviousSessionsThenPoll() {
        if (sessionCleanupInProgress) return;
        String baseUrl = getServerUrl();
        if (baseUrl == null) return;

        sessionCleanupInProgress = true;
        setWaitingMessage("Menutup sesi verifikasi sebelumnya...");
        worker.execute(() -> {
            JSONObject payload = new JSONObject();
            try {
                payload.put("station_id", stationId);
            } catch (Exception exception) {
                Log.e(TAG, "Gagal menyiapkan permintaan penutupan sesi", exception);
            }
            JSONObject response = request(baseUrl + "/api/attendance/close-station-sessions", "POST", payload);
            runOnUiThread(() -> {
                sessionCleanupInProgress = false;
                int status = response == null ? -1 : response.optInt("http_status", -1);
                if (response != null && status >= 200 && status < 300
                        && response.optBoolean("success", false)) {
                    Log.i(TAG, "Sesi lama ditutup: " + response.optInt("closed_sessions", 0));
                    ignoredToken = null;
                    mainHandler.removeCallbacks(pollRunnable);
                    mainHandler.post(pollRunnable);
                } else {
                    Log.w(TAG, "Belum dapat menutup sesi lama; akan mencoba kembali. http=" + status);
                    mainHandler.postDelayed(this::closePreviousSessionsThenPoll, 3000);
                }
            });
        });
    }

    private void pollForRfidSession() {
        if (isFinishing() || activeToken != null || pollInProgress || sessionCleanupInProgress) return;
        String baseUrl = getServerUrl();
        if (baseUrl == null) return;

        pollInProgress = true;
        worker.execute(() -> {
            JSONObject response = request(getActiveSessionUrl(baseUrl), "GET", null);
            runOnUiThread(() -> {
                pollInProgress = false;
                if (response == null) {
                    Log.e(TAG, "Polling sesi RFID gagal: tidak mendapat respons JSON dari server");
                    setServerConnection(false, "Tidak Terhubung ke Server");
                    showScreen(Screen.SERVER_ERROR);
                    mainHandler.postDelayed(pollRunnable, 5000);
                    return;
                }

                Log.i(TAG, "Polling sesi RFID: http=" + response.optInt("http_status", -1)
                        + ", active=" + response.optBoolean("active", false)
                        + ", registered=" + response.optBoolean("registered", false)
                        + ", face_registered=" + response.optBoolean("face_registered", false)
                        + ", face_unregistered=" + response.optBoolean("face_unregistered", false)
                        + ", attendance_closed=" + response.optBoolean("attendance_closed", false)
                        + ", already_recorded=" + response.optBoolean("already_recorded", false)
                        + ", unregistered_scan=" + response.optBoolean("unregistered_scan", false)
                        + ", claimed_elsewhere=" + response.optBoolean("claimed_elsewhere", false)
                        + ", station_busy=" + response.optBoolean("station_busy", false));

                setServerConnection(true, "Terhubung ke Server");
                if (response.optBoolean("attendance_closed", false)) {
                    showFailure("Absensi Ditutup",
                            response.optString("message", "Waktu absensi sesi ini sudah berakhir."),
                            0, false, false);
                    mainHandler.postDelayed(resetResultRunnable, 4000);
                    return;
                }

                if (response.optBoolean("already_recorded", false)) {
                    showFailure("Absensi Sudah Tercatat",
                            response.optString("message", "Absensi untuk sesi ini sudah tercatat."),
                            0, false, false);
                    mainHandler.postDelayed(resetResultRunnable, 4000);
                    return;
                }

                if (response.optBoolean("unregistered_scan", false)) {
                    showFailure("Kartu RFID Tidak Terdaftar",
                            "Kartu ini belum terhubung dengan data pengguna.", 0, false, false);
                    mainHandler.postDelayed(resetResultRunnable, 3500);
                    return;
                }

                if (response.optBoolean("face_unregistered", false)) {
                    showFailure("Wajah Belum Terdaftar",
                            response.optString("message", "Hubungi administrator untuk mendaftarkan wajah."),
                            0, false, false);
                    mainHandler.postDelayed(resetResultRunnable, 4000);
                    return;
                }

                if (response.optBoolean("active", false) && response.optBoolean("registered", false)) {
                    String receivedToken = response.optString("token", "");
                    if (receivedToken.equals(ignoredToken)) {
                        setWaitingMessage("Tempelkan kartu RFID untuk memulai sesi baru.");
                        mainHandler.postDelayed(pollRunnable, 2000);
                        return;
                    }
                    activeToken = receivedToken;
                    activeTestMode = response.optBoolean("test_mode", false);
                    activeStudentName = response.optString("name", "Pengguna");
                    activeStudentNis = response.optString("nis_nim", "");
                    activeStudentClass = response.optString("kelas", "");
                    if (activeToken.isEmpty()) {
                        activeToken = null;
                    } else if (!response.optBoolean("face_registered", false)) {
                        showFailure("Wajah Belum Terdaftar",
                                "Silakan hubungi administrator untuk mendaftarkan wajah Anda.", 0, false, false);
                        mainHandler.postDelayed(() -> finishCurrentSession(100), 4000);
                        return;
                    } else if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA)
                            == PackageManager.PERMISSION_GRANTED) {
                        showCameraForSession();
                        return;
                    } else {
                        cameraPermissionRequest.launch(Manifest.permission.CAMERA);
                        return;
                    }
                }

                if (currentScreen == Screen.SERVER_ERROR || currentScreen != Screen.WAITING) {
                    showScreen(Screen.WAITING);
                }
                setWaitingMessage("Menunggu kartu RFID dari reader...");
                mainHandler.postDelayed(pollRunnable, 2000);
            });
        });
    }

    private void initializeCamera() {
        Log.i(TAG, "Memulai inisialisasi CameraX");
        ListenableFuture<ProcessCameraProvider> providerFuture = ProcessCameraProvider.getInstance(this);
        providerFuture.addListener(() -> {
            try {
                cameraProvider = providerFuture.get();
                Log.i(TAG, "CameraX siap");
                if (activeToken != null) showCameraForSession();
            } catch (Exception exception) {
                Log.e(TAG, "CameraX gagal diinisialisasi", exception);
                showFaceError("Kamera tidak dapat dibuka. Periksa izin kamera lalu coba lagi.", 0, false);
            }
        }, ContextCompat.getMainExecutor(this));
    }

    private void showCameraForSession() {
        if (activeToken == null) {
            Log.w(TAG, "Permintaan membuka kamera diabaikan: token sesi kosong");
            return;
        }
        if (cameraProvider == null) {
            Log.i(TAG, "Menunggu CameraX siap sebelum membuka preview");
            setWaitingMessage("Menyiapkan kamera...");
            return;
        }
        try {
            Preview preview = new Preview.Builder().build();
            preview.setSurfaceProvider(previewView.getSurfaceProvider());
            imageCapture = new ImageCapture.Builder()
                    .setCaptureMode(ImageCapture.CAPTURE_MODE_MINIMIZE_LATENCY)
                    .setTargetRotation(previewView.getDisplay() == null ? 0 : previewView.getDisplay().getRotation())
                    .build();

            cameraProvider.unbindAll();
            cameraProvider.bindToLifecycle(this, CameraSelector.DEFAULT_FRONT_CAMERA, preview, imageCapture);
            cameraContainer.setVisibility(View.VISIBLE);
            captureButton.setEnabled(true);
            showScreen(Screen.CAMERA);
            Log.i(TAG, "Preview kamera depan ditampilkan");
        } catch (Exception exception) {
            Log.e(TAG, "Gagal mengaktifkan kamera depan", exception);
            showFaceError("Kamera depan gagal diaktifkan. Silakan coba lagi.", 0, false);
        }
    }

    private void hideCamera() {
        if (cameraProvider != null) cameraProvider.unbindAll();
        cameraContainer.setVisibility(View.GONE);
        captureButton.setEnabled(false);
    }

    private void captureAndVerify() {
        if (activeToken == null || imageCapture == null) return;
        captureButton.setEnabled(false);
        showScreen(Screen.PROCESSING);

        captureFaceFrameSequence(new ArrayList<>(), 0);
    }

    private void captureFaceFrameSequence(List<File> frames, int frameIndex) {
        if (imageCapture == null || frameIndex >= 8) {
            worker.execute(() -> submitFaceImages(frames));
            return;
        }

        File output = new File(getCacheDir(), "attendance-face-" + UUID.randomUUID() + ".jpg");
        ImageCapture.OutputFileOptions options = new ImageCapture.OutputFileOptions.Builder(output).build();
        imageCapture.takePicture(options, ContextCompat.getMainExecutor(this), new ImageCapture.OnImageSavedCallback() {
            @Override
            public void onImageSaved(@NonNull ImageCapture.OutputFileResults outputFileResults) {
                frames.add(output);
                if (frameIndex == 7) {
                    worker.execute(() -> submitFaceImages(frames));
                } else {
                    mainHandler.postDelayed(() -> captureFaceFrameSequence(frames, frameIndex + 1), 160);
                }
            }

            @Override
            public void onError(@NonNull ImageCaptureException exception) {
                for (File frame : frames) frame.delete();
                showFaceError("Foto tidak dapat diambil. Posisikan wajah kembali dan coba lagi.", 0, true);
            }
        });
    }

    private void submitFaceImages(List<File> photoFiles) {
        try {
            JSONObject payload = new JSONObject();
            payload.put("token", activeToken);
            payload.put("station_id", stationId);
            JSONArray images = new JSONArray();
            for (File photoFile : photoFiles) images.put(encodeUprightJpeg(photoFile));
            payload.put("images", images);

            JSONObject response = request(getServerUrl() + "/api/attendance/verify-face", "POST", payload);
            runOnUiThread(() -> handleVerificationResponse(response));
        } catch (Exception exception) {
            runOnUiThread(() -> showFaceError("Foto gagal diproses. Silakan coba lagi.", 0, true));
        } finally {
            // Captured images are temporary and are not retained in the gallery.
            for (File photoFile : photoFiles) photoFile.delete();
        }
    }

    private String encodeUprightJpeg(File file) throws IOException {
        Bitmap bitmap = BitmapFactory.decodeFile(file.getAbsolutePath());
        if (bitmap == null) throw new IOException("Format foto kamera tidak dapat dibaca.");

        ExifInterface exif = new ExifInterface(file.getAbsolutePath());
        int rotation = exif.getRotationDegrees();
        Bitmap upright = bitmap;
        if (rotation != 0) {
            Matrix matrix = new Matrix();
            matrix.postRotate(rotation);
            upright = Bitmap.createBitmap(bitmap, 0, 0, bitmap.getWidth(), bitmap.getHeight(), matrix, true);
            if (upright != bitmap) bitmap.recycle();
        }

        ByteArrayOutputStream output = new ByteArrayOutputStream();
        int maxDimension = 640;
        if (Math.max(upright.getWidth(), upright.getHeight()) > maxDimension) {
            float scale = maxDimension / (float) Math.max(upright.getWidth(), upright.getHeight());
            Bitmap resized = Bitmap.createScaledBitmap(
                    upright,
                    Math.max(1, Math.round(upright.getWidth() * scale)),
                    Math.max(1, Math.round(upright.getHeight() * scale)),
                    true);
            if (resized != upright) upright.recycle();
            upright = resized;
        }
        upright.compress(Bitmap.CompressFormat.JPEG, 55, output);
        upright.recycle();
        return Base64.encodeToString(output.toByteArray(), Base64.NO_WRAP);
    }

    private JSONObject request(String url, String method, JSONObject payload) {
        HttpURLConnection connection = null;
        try {
            connection = (HttpURLConnection) new URL(url).openConnection();
            connection.setRequestMethod(method);
            connection.setConnectTimeout(5000);
            connection.setReadTimeout(45000);
            connection.setRequestProperty("Accept", "application/json");
            if (payload != null) {
                connection.setDoOutput(true);
                connection.setRequestProperty("Content-Type", "application/json; charset=utf-8");
                byte[] body = payload.toString().getBytes(StandardCharsets.UTF_8);
                connection.getOutputStream().write(body);
            }

            int status = connection.getResponseCode();
            InputStream stream = status >= 400 ? connection.getErrorStream() : connection.getInputStream();
            if (stream == null) return new JSONObject().put("http_status", status);
            ByteArrayOutputStream responseBytes = new ByteArrayOutputStream();
            byte[] buffer = new byte[4096];
            int count;
            while ((count = stream.read(buffer)) != -1) responseBytes.write(buffer, 0, count);
            stream.close();
            JSONObject response = new JSONObject(new String(responseBytes.toByteArray(), StandardCharsets.UTF_8));
            response.put("http_status", status);
            return response;
        } catch (Exception exception) {
            Log.e(TAG, "Request " + method + " gagal (" + exception.getClass().getSimpleName() + ")", exception);
            return null;
        } finally {
            if (connection != null) connection.disconnect();
        }
    }

    private void handleVerificationResponse(JSONObject response) {
        if (response == null) {
            setServerConnection(false, "Tidak Terhubung ke Server");
            showScreen(Screen.SERVER_ERROR);
            return;
        }
        setServerConnection(true, "Terhubung ke Server");

        if (response.optBoolean("attendance_closed", false)) {
            showFailure("Absensi Ditutup",
                    response.optString("message", "Waktu absensi sesi ini sudah berakhir."),
                    0, false, false);
            mainHandler.removeCallbacks(resetResultRunnable);
            mainHandler.postDelayed(() -> finishCurrentSession(100), 4000);
            return;
        }

        if (response.optBoolean("already_recorded", false)) {
            showFailure("Absensi Sudah Tercatat",
                    response.optString("message", "Absensi untuk sesi ini sudah tercatat."),
                    0, false, false);
            mainHandler.removeCallbacks(resetResultRunnable);
            mainHandler.postDelayed(() -> finishCurrentSession(100), 4000);
            return;
        }

        if (response.optBoolean("success", false) && response.optBoolean("matched", false)) {
            JSONObject user = response.optJSONObject("user");
            resultNameView.setText(user == null ? activeStudentName : user.optString("name", activeStudentName));
            String userClass = user == null ? activeStudentClass : user.optString("kelas", activeStudentClass);
            String nis = user == null ? activeStudentNis : user.optString("nis_nim", activeStudentNis);
            resultClassView.setText(userClass == null || userClass.trim().isEmpty() ? "Kelas tidak tersedia" : userClass);
            resultNisView.setText(nis == null || nis.trim().isEmpty() ? "" : "NIS: " + nis);

            boolean testMode = response.optBoolean("test_mode", activeTestMode);
            activeTestMode = testMode;
            String attendanceStatus = response.optString("status", "hadir");
            resultSessionView.setText(testMode ? "MODE UJI · TIDAK DICATAT" : response.optString("session_label", "ABSENSI"));
            resultStatusView.setText(testMode ? "Wajah Cocok" : ("terlambat".equalsIgnoreCase(attendanceStatus) ? "Terlambat" : "Hadir"));
            resultStatusView.setBackgroundResource(!testMode && "terlambat".equalsIgnoreCase(attendanceStatus)
                    ? R.drawable.bg_late_badge : R.drawable.bg_present_badge);
            String date = response.optString("date", new SimpleDateFormat("d MMMM yyyy", new Locale("id", "ID")).format(new Date()));
            String time = response.optString("time", new SimpleDateFormat("HH:mm", Locale.getDefault()).format(new Date()));
            resultDateTimeView.setText(date + "  ·  " + time + " WIB");
            resultPhotoView.setImageResource(R.drawable.ic_person);
            if (user != null && !user.isNull("profile_photo")) {
                loadImage(user.optString("profile_photo", ""), resultPhotoView);
            }

            showScreen(Screen.SUCCESS);
            Button successButton = findViewById(R.id.successBackButton);
            successButton.setText(testMode ? "Tes Lagi" : "Kembali");
            findViewById(R.id.successIcon).setScaleX(0.7f);
            findViewById(R.id.successIcon).setScaleY(0.7f);
            findViewById(R.id.successIcon).animate().scaleX(1f).scaleY(1f).setDuration(280).start();
            mainHandler.removeCallbacks(resetResultRunnable);
            if (!testMode) mainHandler.postDelayed(resetResultRunnable, 5000);
            return;
        }

        String message = response.optString("message", "Wajah tidak sesuai dengan pengguna pada kartu RFID.");
        boolean retryable = response.optBoolean("retryable", false);
        int attempts = response.optInt("attempts", -1);
        if (attempts < 0 && response.has("attempts_remaining")) {
            attempts = MAX_ATTEMPTS - response.optInt("attempts_remaining", MAX_ATTEMPTS);
        }
        boolean attemptsExhausted = response.optBoolean("attempts_exhausted", false);
        String loweredMessage = message.toLowerCase(Locale.ROOT);
        boolean multipleFaces = loweredMessage.contains("lebih dari satu wajah")
                || loweredMessage.contains("satu orang");
        boolean blinkNotDetected = loweredMessage.contains("kedipan");
        boolean faceNotDetected = loweredMessage.contains("wajah tidak terdeteksi")
                || loweredMessage.contains("terlalu jauh")
                || loweredMessage.contains("wajah belum ditemukan");

        if (retryable && (faceNotDetected || blinkNotDetected || multipleFaces)) {
            showFaceError(message, attempts, true);
            return;
        }

        boolean testMode = response.optBoolean("test_mode", activeTestMode);
        activeTestMode = testMode;
        boolean identityMismatch = loweredMessage.contains("wajah tidak cocok")
                || loweredMessage.contains("wajah tidak sesuai");
        String failureTitle = attemptsExhausted
                ? "Verifikasi Gagal"
                : (identityMismatch ? "Wajah Tidak Cocok" : "Verifikasi Tidak Berhasil");
        if (identityMismatch) {
            message = "Wajah yang tertangkap tidak cocok dengan data pengguna pada kartu RFID. Pastikan Anda menggunakan kartu milik sendiri.";
        }
        showFailure(failureTitle, message, attempts, retryable && !attemptsExhausted, true);
        if (testMode && response.optBoolean("retryable", false)) {
            showFailure(identityMismatch ? "Wajah Tidak Cocok" : "Mode Uji Wajah", message, 0, true, false);
            retryButton.setText("Tes Lagi");
            return;
        }
        if (attemptsExhausted || !retryable) {
            retryButton.setVisibility(View.GONE);
            findViewById(R.id.cancelButton).setVisibility(View.GONE);
            mainHandler.removeCallbacks(resetResultRunnable);
            mainHandler.postDelayed(() -> finishCurrentSession(100), 4000);
        }
    }

    private void showFailure(String title, String message, int attempts, boolean canRetry, boolean showAttemptCount) {
        failureTitleView.setText(title);
        failureMessageView.setText(message);
        if (showAttemptCount && attempts > 0) {
            attemptCountView.setText("Percobaan ke-" + attempts + " dari " + MAX_ATTEMPTS);
            attemptCountView.setVisibility(View.VISIBLE);
        } else {
            attemptCountView.setVisibility(View.GONE);
        }
        retryButton.setVisibility(canRetry ? View.VISIBLE : View.GONE);
        retryButton.setText("Coba Lagi");
        findViewById(R.id.cancelButton).setVisibility(canRetry ? View.VISIBLE : View.GONE);
        showScreen(Screen.FAILURE);
    }

    private void showFaceError(String message, int attempts, boolean canRetry) {
        String loweredMessage = message.toLowerCase(Locale.ROOT);
        boolean multipleFaces = loweredMessage.contains("lebih dari satu wajah")
                || loweredMessage.contains("satu orang");
        boolean blinkNotDetected = loweredMessage.contains("kedipan");
        boolean faceNotDetected = loweredMessage.contains("wajah tidak terdeteksi")
                || loweredMessage.contains("terlalu jauh")
                || loweredMessage.contains("wajah belum ditemukan");

        String title = multipleFaces
                ? "Terdeteksi Lebih dari Satu Wajah"
                : (blinkNotDetected ? "Kedipan Tidak Terdeteksi" : "Wajah Tidak Terdeteksi");
        String detail = blinkNotDetected
                ? "Kedipan belum terdeteksi. Hadap langsung ke kamera dan kedipkan mata sekali. Jangan gunakan foto atau gambar diam."
                : (faceNotDetected ? "Wajah belum tertangkap dengan jelas. Hadap kamera, dekatkan wajah, dan pastikan pencahayaan cukup." : message);
        faceErrorTitleView.setText(title);
        faceErrorMessageView.setText(detail);
        if (attempts > 0) {
            faceErrorAttemptsView.setText("Percobaan ke-" + attempts + " dari " + MAX_ATTEMPTS);
            faceErrorAttemptsView.setVisibility(View.VISIBLE);
        } else {
            faceErrorAttemptsView.setVisibility(View.GONE);
        }
        faceErrorRetryButton.setVisibility(canRetry ? View.VISIBLE : View.GONE);
        findViewById(R.id.faceErrorCancelButton).setVisibility(activeToken == null ? View.GONE : View.VISIBLE);
        showScreen(Screen.FACE_ERROR);
    }

    private void showScreen(Screen screen) {
        currentScreen = screen;
        waitingPanel.setVisibility(screen == Screen.WAITING ? View.VISIBLE : View.GONE);
        cameraPanel.setVisibility(screen == Screen.CAMERA ? View.VISIBLE : View.GONE);
        processingPanel.setVisibility(screen == Screen.PROCESSING ? View.VISIBLE : View.GONE);
        successPanel.setVisibility(screen == Screen.SUCCESS ? View.VISIBLE : View.GONE);
        failurePanel.setVisibility(screen == Screen.FAILURE ? View.VISIBLE : View.GONE);
        faceErrorPanel.setVisibility(screen == Screen.FACE_ERROR ? View.VISIBLE : View.GONE);
        serverErrorPanel.setVisibility(screen == Screen.SERVER_ERROR ? View.VISIBLE : View.GONE);

        boolean showBack = screen == Screen.CAMERA || screen == Screen.FAILURE || screen == Screen.FACE_ERROR;
        toolbarBackView.setVisibility(showBack ? View.VISIBLE : View.GONE);
        pageTitle.setText(screen == Screen.CAMERA || screen == Screen.FACE_ERROR
                ? (activeTestMode ? "Uji Wajah" : "Verifikasi Wajah") : (screen == Screen.SUCCESS || screen == Screen.FAILURE
                ? "Hasil Absensi" : "Absensi"));

        if (screen == Screen.WAITING) startRfidPulse(); else stopRfidPulse();
        pageContent.setAlpha(0.92f);
        pageContent.animate().alpha(1f).setDuration(180).start();
        findViewById(R.id.pageScroll).scrollTo(0, 0);
    }

    private void startRfidPulse() {
        if (rfidPulseAnimation == null) {
            rfidPulseAnimation = new ScaleAnimation(1f, 1.08f, 1f, 1.08f,
                    Animation.RELATIVE_TO_SELF, 0.5f, Animation.RELATIVE_TO_SELF, 0.5f);
            rfidPulseAnimation.setDuration(900);
            rfidPulseAnimation.setRepeatMode(Animation.REVERSE);
            rfidPulseAnimation.setRepeatCount(Animation.INFINITE);
        }
        if (rfidPulse.getAnimation() == null) rfidPulse.startAnimation(rfidPulseAnimation);
    }

    private void stopRfidPulse() {
        rfidPulse.clearAnimation();
    }

    private void setWaitingMessage(String message) {
        statusView.setText(message);
    }

    private void setServerConnection(boolean connected, String label) {
        serverConnected = connected;
        serverStatusText.setText(label);
        serverStatusDot.setBackgroundResource(connected
                ? R.drawable.bg_status_dot_online : R.drawable.bg_status_dot_offline);
        serverAddressText.setText(getServerUrl() == null ? "Alamat server belum diatur" : getServerUrl());
    }

    private void retryServerConnection() {
        if (activeToken != null) {
            String baseUrl = getServerUrl();
            if (baseUrl == null) return;
            serverRetryButton.setEnabled(false);
            worker.execute(() -> {
                JSONObject response = request(getActiveSessionUrl(baseUrl), "GET", null);
                runOnUiThread(() -> {
                    serverRetryButton.setEnabled(true);
                    if (response == null) {
                        setServerConnection(false, "Tidak Terhubung ke Server");
                        return;
                    }
                    setServerConnection(true, "Terhubung ke Server");
                    if (response.optBoolean("active", false)
                            && activeToken.equals(response.optString("token", ""))) {
                        showCameraForSession();
                    } else {
                        activeToken = null;
                        hideCamera();
                        setWaitingMessage("Sesi RFID telah berakhir. Tempelkan kartu kembali.");
                        showScreen(Screen.WAITING);
                        mainHandler.postDelayed(pollRunnable, 1200);
                    }
                });
            });
            return;
        }
        mainHandler.removeCallbacks(pollRunnable);
        showScreen(Screen.WAITING);
        setWaitingMessage("Menghubungkan kembali ke server...");
        mainHandler.post(pollRunnable);
    }

    private void cancelCurrentSession() {
        if (activeToken != null) ignoredToken = activeToken;
        activeToken = null;
        activeTestMode = false;
        mainHandler.removeCallbacks(resetResultRunnable);
        hideCamera();
        setWaitingMessage("Tempelkan kartu RFID untuk memulai sesi baru.");
        showScreen(Screen.WAITING);
        mainHandler.removeCallbacks(pollRunnable);
        closePreviousSessionsThenPoll();
    }

    private void finishCurrentSession(long waitMillis) {
        activeToken = null;
        activeTestMode = false;
        ignoredToken = null;
        hideCamera();
        mainHandler.removeCallbacks(resetResultRunnable);
        mainHandler.postDelayed(resetResultRunnable, waitMillis);
    }

    private void resetAfterResult() {
        mainHandler.removeCallbacks(resetResultRunnable);
        activeToken = null;
        activeTestMode = false;
        ignoredToken = null;
        hideCamera();
        if (getServerUrl() == null) {
            showScreen(Screen.WAITING);
            return;
        }
        setWaitingMessage("Menunggu kartu RFID dari reader...");
        showScreen(Screen.WAITING);
        mainHandler.removeCallbacks(pollRunnable);
        mainHandler.post(pollRunnable);
    }

    private void loadSchoolSettings() {
        String baseUrl = getServerUrl();
        if (baseUrl == null) return;
        worker.execute(() -> {
            JSONObject response = request(baseUrl + "/api/attendance/mobile-settings", "GET", null);
            if (response == null || !response.optBoolean("success", false)) return;
            runOnUiThread(() -> {
                schoolNameView.setText(response.optString("school_name", "SIFARA"));
                schoolTaglineView.setText(response.optString("school_tagline", "Sistem Absensi Digital"));
                String slogan = response.optString("school_slogan", "");
                if (slogan.trim().isEmpty()) slogan = "Selamat datang di sistem absensi";
                schoolSloganView.setText(slogan);
                String logoPath = response.optString("school_logo", "");
                String backgroundPath = response.optString("background", "");
                if (!logoPath.equals(schoolLogoPath)) {
                    schoolLogoPath = logoPath;
                    schoolLogoView.setImageResource(R.drawable.ic_school);
                    loadImage(logoPath, schoolLogoView);
                }
                if (!backgroundPath.equals(schoolBackgroundPath)) {
                    schoolBackgroundPath = backgroundPath;
                    if (backgroundPath.trim().isEmpty()) {
                        schoolBackgroundView.setImageDrawable(null);
                    } else {
                        loadImage(backgroundPath, schoolBackgroundView, true);
                    }
                }
                renderAnnouncements(response.optJSONArray("announcements"));
            });
        });
    }

    private void renderAnnouncements(JSONArray announcements) {
        announcementsList.removeAllViews();
        if (announcements == null || announcements.length() == 0) {
            TextView empty = new TextView(this);
            empty.setText("Belum ada informasi terbaru.");
            empty.setTextColor(0xFF71859D);
            empty.setTextSize(13);
            empty.setPadding(2, dp(10), 2, dp(2));
            announcementsList.addView(empty);
            return;
        }

        for (int index = 0; index < announcements.length(); index++) {
            JSONObject item = announcements.optJSONObject(index);
            if (item == null) continue;
            if (index > 0) {
                View divider = new View(this);
                divider.setBackgroundColor(0xFFE3ECF6);
                LinearLayout.LayoutParams dividerParams = new LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT, dp(1));
                dividerParams.topMargin = dp(10);
                dividerParams.bottomMargin = dp(10);
                announcementsList.addView(divider, dividerParams);
            }

            LinearLayout row = new LinearLayout(this);
            row.setOrientation(LinearLayout.VERTICAL);
            row.setPadding(dp(11), dp(10), dp(11), dp(10));
            row.setBackgroundResource(R.drawable.bg_announcement_item);

            LinearLayout metadata = new LinearLayout(this);
            metadata.setGravity(Gravity.CENTER_VERTICAL);
            metadata.setOrientation(LinearLayout.HORIZONTAL);

            TextView category = new TextView(this);
            category.setText(item.optString("category", "Informasi"));
            category.setTextColor(0xFF176DC4);
            category.setTextSize(10);
            category.setTypeface(category.getTypeface(), android.graphics.Typeface.BOLD);
            category.setBackgroundResource(R.drawable.bg_announcement_badge);
            category.setPadding(dp(8), dp(4), dp(8), dp(4));
            metadata.addView(category, new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.WRAP_CONTENT, LinearLayout.LayoutParams.WRAP_CONTENT));

            TextView publishedAt = new TextView(this);
            publishedAt.setText(formatAnnouncementDate(item.optString("published_at", "")));
            publishedAt.setTextColor(0xFF8092A8);
            publishedAt.setTextSize(10);
            publishedAt.setGravity(Gravity.END | Gravity.CENTER_VERTICAL);
            LinearLayout.LayoutParams dateParams = new LinearLayout.LayoutParams(
                    0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f);
            dateParams.leftMargin = dp(8);
            metadata.addView(publishedAt, dateParams);
            row.addView(metadata);

            TextView title = new TextView(this);
            title.setText(item.optString("title", "Informasi"));
            title.setTextColor(0xFF17365F);
            title.setTextSize(14);
            title.setTypeface(title.getTypeface(), android.graphics.Typeface.BOLD);
            title.setMaxLines(2);
            title.setEllipsize(android.text.TextUtils.TruncateAt.END);
            LinearLayout.LayoutParams titleParams = new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
            titleParams.topMargin = dp(8);
            row.addView(title, titleParams);

            String bodyText = item.optString("body", "").trim();
            if (!bodyText.isEmpty()) {
                TextView body = new TextView(this);
                body.setText(bodyText);
                body.setTextColor(0xFF526B86);
                body.setTextSize(12);
                body.setMaxLines(3);
                body.setEllipsize(android.text.TextUtils.TruncateAt.END);
                LinearLayout.LayoutParams bodyParams = new LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
                bodyParams.topMargin = dp(4);
                row.addView(body, bodyParams);
            }
            announcementsList.addView(row, new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT));
        }
    }

    private String formatAnnouncementDate(String value) {
        if (value == null || value.trim().isEmpty()) return "";
        try {
            String normalized = value.length() > 19 ? value.substring(0, 19) : value;
            java.util.Date parsed = new SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss", Locale.ROOT).parse(normalized);
            if (parsed != null) {
                return new SimpleDateFormat("d MMM yyyy, HH:mm", new Locale("id", "ID")).format(parsed);
            }
        } catch (Exception ignored) {
            // Fall back to the timestamp as sent by Laravel.
        }
        return value.replace('T', ' ');
    }

    private int dp(int value) {
        return (int) (value * getResources().getDisplayMetrics().density + 0.5f);
    }

    private void loadImage(String path, ImageView target) {
        loadImage(path, target, false);
    }

    private void loadImage(String path, ImageView target, boolean applyBlur) {
        if (path == null || path.trim().isEmpty()) return;
        String baseUrl = getServerUrl();
        if (baseUrl == null) return;
        String imageUrl = path.startsWith("http://") || path.startsWith("https://") ? path : baseUrl + "/" + path.replaceFirst("^/+", "");
        worker.execute(() -> {
            HttpURLConnection connection = null;
            try {
                connection = (HttpURLConnection) new URL(imageUrl).openConnection();
                connection.setConnectTimeout(5000);
                connection.setReadTimeout(10000);
                try (InputStream stream = connection.getInputStream()) {
                    Bitmap bitmap = BitmapFactory.decodeStream(stream);
                    if (bitmap != null) {
                        boolean usePlatformBlur = applyBlur
                                && android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.S;
                        final Bitmap finalBitmap = applyBlur && !usePlatformBlur
                                ? applyFastBlur(bitmap, 10) : bitmap;
                        if (applyBlur && finalBitmap != bitmap) bitmap.recycle();
                        runOnUiThread(() -> target.setImageBitmap(finalBitmap));
                    }
                }
            } catch (Exception ignored) {
                // Keep the built-in school/person icon when an optional image is unavailable.
            } finally {
                if (connection != null) connection.disconnect();
            }
        });
    }

    private Bitmap applyFastBlur(Bitmap src, int radius) {
        if (src == null) return null;
        try {
            int w = Math.max(1, src.getWidth() / 4);
            int h = Math.max(1, src.getHeight() / 4);
            Bitmap scaled = Bitmap.createScaledBitmap(src, w, h, true);
            Bitmap blurred = scaled.copy(scaled.getConfig() != null ? scaled.getConfig() : Bitmap.Config.ARGB_8888, true);
            if (scaled != src) scaled.recycle();

            int width = blurred.getWidth();
            int height = blurred.getHeight();
            int[] pixels = new int[width * height];
            blurred.getPixels(pixels, 0, width, 0, 0, width, height);

            boxBlurHorizontal(pixels, width, height, radius);
            boxBlurVertical(pixels, width, height, radius);

            blurred.setPixels(pixels, 0, width, 0, 0, width, height);
            return blurred;
        } catch (Exception exception) {
            return src;
        }
    }

    private void boxBlurHorizontal(int[] pixels, int w, int h, int radius) {
        int index = 0;
        for (int y = 0; y < h; y++) {
            for (int x = 0; x < w; x++) {
                int r = 0, g = 0, b = 0, a = 0, count = 0;
                for (int dx = -radius; dx <= radius; dx++) {
                    int nx = Math.min(Math.max(x + dx, 0), w - 1);
                    int p = pixels[y * w + nx];
                    a += (p >> 24) & 0xFF;
                    r += (p >> 16) & 0xFF;
                    g += (p >> 8) & 0xFF;
                    b += p & 0xFF;
                    count++;
                }
                pixels[index++] = ((a / count) << 24) | ((r / count) << 16) | ((g / count) << 8) | (b / count);
            }
        }
    }

    private void boxBlurVertical(int[] pixels, int w, int h, int radius) {
        for (int x = 0; x < w; x++) {
            for (int y = 0; y < h; y++) {
                int r = 0, g = 0, b = 0, a = 0, count = 0;
                for (int dy = -radius; dy <= radius; dy++) {
                    int ny = Math.min(Math.max(y + dy, 0), h - 1);
                    int p = pixels[ny * w + x];
                    a += (p >> 24) & 0xFF;
                    r += (p >> 16) & 0xFF;
                    g += (p >> 8) & 0xFF;
                    b += p & 0xFF;
                    count++;
                }
                pixels[y * w + x] = ((a / count) << 24) | ((r / count) << 16) | ((g / count) << 8) | (b / count);
            }
        }
    }

    @Override
    protected void onDestroy() {
        mainHandler.removeCallbacksAndMessages(null);
        if (cameraProvider != null) cameraProvider.unbindAll();
        worker.shutdownNow();
        super.onDestroy();
    }
}
