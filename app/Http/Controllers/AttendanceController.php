<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Models\VerificationToken;
use App\Services\FaceRecognitionService;
use App\Support\Base64Image;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    private const MIN_FACE_CONFIDENCE = 0.60;

    /** Public school branding used by the Android attendance station. */
    public function mobileSettings()
    {
        $settings = SettingController::getSettings();
        $announcements = collect(is_array($settings['announcements'] ?? null)
            ? $settings['announcements']
            : [])
            ->filter(fn ($announcement) => is_array($announcement) && !empty($announcement['title']))
            ->sortByDesc(fn ($announcement) => $announcement['published_at'] ?? '')
            ->take(3)
            ->values()
            ->map(fn ($announcement) => [
                'category' => $announcement['category'] ?? 'Informasi',
                'title' => $announcement['title'],
                'body' => $announcement['body'] ?? '',
                'published_at' => $announcement['published_at'] ?? null,
            ]);

        return response()->json([
            'success' => true,
            'school_name' => $settings['school_name'] ?? 'SIFARA',
            'school_tagline' => $settings['school_tagline'] ?? 'Sistem Absensi Digital',
            'school_slogan' => $settings['school_slogan'] ?? '',
            'school_logo' => !empty($settings['school_logo'])
                ? '/storage/' . ltrim($settings['school_logo'], '/')
                : null,
            'background' => !empty($settings['kiosk_background'])
                ? '/storage/' . ltrim($settings['kiosk_background'], '/')
                : null,
            'announcements' => $announcements,
        ]);
    }

    protected FaceRecognitionService $faceService;

    public function __construct(FaceRecognitionService $faceService)
    {
        $this->faceService = $faceService;
    }

    /**
     * Kiosk Attendance view for HP/Tablet.
     */
    public function kiosk()
    {
        $settings = SettingController::getSettings();
        $announcementData = is_array($settings['announcements'] ?? null)
            ? $settings['announcements']
            : [];
        $announcements = collect($announcementData)
            ->filter(fn ($announcement) => is_array($announcement) && !empty($announcement['title']))
            ->sortByDesc('published_at')
            ->take(3)
            ->values();
        $todayAttendanceCount = Attendance::whereDate('date', Carbon::today())->count();
        $backgroundUrl = !empty($settings['kiosk_background'])
            ? '/storage/' . ltrim($settings['kiosk_background'], '/')
            : null;
        $schoolLogoUrl = !empty($settings['school_logo'])
            ? '/storage/' . ltrim($settings['school_logo'], '/')
            : null;

        return view('attendance.kiosk', compact(
            'settings', 'announcements', 'todayAttendanceCount', 'backgroundUrl', 'schoolLogoUrl'
        ));
    }

    /**
     * API to check if an active RFID verification session token exists.
     */
    public function checkActiveRfidSession(Request $request)
    {
        $validated = $request->validate([
            'station_id' => ['required', 'uuid'],
        ]);
        $stationId = $validated['station_id'];

        // This attendance setup has one active camera station at a time.
        // Keep a second phone/tablet from claiming another pending RFID token
        // while the first station is still handling its current session.
        $anotherStationIsBusy = VerificationToken::where('used', false)
            ->where('expires_at', '>', now())
            ->whereNotNull('claimed_by')
            ->where('claimed_by', '!=', $stationId)
            ->exists();

        if ($anotherStationIsBusy) {
            return response()->json(['active' => false, 'station_busy' => true]);
        }

        $activeToken = VerificationToken::with('user')
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->where(function ($query) use ($stationId) {
                $query->whereNull('claimed_by')->orWhere('claimed_by', $stationId);
            })
            ->orderBy('id', 'desc')
            ->first();

        if ($activeToken) {
            // Atomically let only one station claim this RFID session.
            VerificationToken::whereKey($activeToken->id)
                ->where('used', false)
                ->where('expires_at', '>', now())
                ->where(function ($query) use ($stationId) {
                    $query->whereNull('claimed_by')->orWhere('claimed_by', $stationId);
                })
                ->update(['claimed_by' => $stationId]);

            $activeToken->refresh();
            if ($activeToken->claimed_by !== $stationId || $activeToken->used || $activeToken->expires_at->isPast()) {
                return response()->json(['active' => false, 'claimed_elsewhere' => true]);
            }

            $timestamp = $activeToken->created_at ? $activeToken->created_at->timestamp : now()->timestamp;
            if ($activeToken->user) {
                $faceRegistered = (bool) $activeToken->user->face_registered
                    && $activeToken->user->faceRegistrations()->exists();
                if (!$faceRegistered) {
                    $activeToken->update(['used' => true]);
                    return response()->json([
                        'active' => false,
                        'face_unregistered' => true,
                        'rfid_uid' => $activeToken->rfid_uid,
                        'name' => $activeToken->user->name,
                        'message' => 'Wajah pengguna belum terdaftar. Hubungi Administrator.',
                        'created_at_timestamp' => $timestamp,
                    ]);
                }

                return response()->json([
                    'active' => true,
                    'registered' => true,
                    'token' => $activeToken->token,
                    'user_id' => $activeToken->user->id,
                    'name' => $activeToken->user->name,
                    'nis_nim' => $activeToken->user->nis_nim,
                    'kelas' => $activeToken->user->kelas,
                    'rfid_uid' => $activeToken->rfid_uid,
                    'face_registered' => $faceRegistered,
                    'created_at_timestamp' => $timestamp,
                ]);
            } else {
                // Unregistered RFID card scan - consume token and notify kiosk
                $activeToken->update(['used' => true]);
                return response()->json([
                    'active' => false,
                    'unregistered_scan' => true,
                    'rfid_uid' => $activeToken->rfid_uid,
                    'message' => 'Kartu RFID Tidak Terdaftar',
                    'created_at_timestamp' => $timestamp,
                ]);
            }
        }

        return response()->json(['active' => false]);
    }

    /**
     * Process face verification from Kiosk camera.
     */
    public function verifyFace(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string', 'size:32', 'regex:/^[A-Za-z0-9]+$/'],
            'station_id' => ['required', 'uuid'],
            'image' => ['required', 'string', 'max:' . Base64Image::MAX_ENCODED_LENGTH],
        ]);

        if (Base64Image::decode($request->input('image')) === null) {
            return response()->json([
                'success' => false,
                'matched' => false,
                'retryable' => true,
                'message' => 'Foto harus berupa JPG, PNG, atau WebP yang valid dan berukuran maksimal 1,5 MB.',
            ], 422);
        }

        $verification = VerificationToken::where('token', $request->token)
            ->where('claimed_by', $request->station_id)
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$verification) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi verifikasi tidak valid, sudah kedaluwarsa, atau sedang digunakan perangkat lain.',
            ], 409);
        }

        $user = $verification->user;
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        // If user face is not registered, return rejected response
        if (!$user->face_registered || !$user->faceRegistrations()->exists()) {
            $verification->update(['used' => true]);
            return response()->json([
                'success' => false,
                'matched' => false,
                'retryable' => false,
                'user' => [
                    'name' => $user->name,
                    'nis_nim' => $user->nis_nim,
                ],
                'message' => 'Wajah Anda belum terdaftar di sistem. Hubungi Administrator.',
            ]);
        }

        // Call Python Face Recognition Service
        $verifyResult = $this->faceService->verify($user->id, $request->image);

        $confidence = floatval($verifyResult['confidence'] ?? 0);
        $distance = isset($verifyResult['distance']) ? floatval($verifyResult['distance']) : null;
        $matched = (bool) ($verifyResult['match'] ?? false)
            && $confidence >= self::MIN_FACE_CONFIDENCE;

        // Keep the RFID session open when the face needs another attempt.
        if (!$matched) {
            $recognitionMessage = strtolower((string) ($verifyResult['message'] ?? ''));
            $faceNotDetected = str_contains($recognitionMessage, 'tidak terdeteksi')
                || str_contains($recognitionMessage, 'terlalu jauh');
            $multipleFaces = str_contains($recognitionMessage, 'lebih dari satu wajah');
            $registrationDataError = str_contains($recognitionMessage, 'wajah pengguna belum terdaftar')
                || str_contains($recognitionMessage, 'embedding')
                || str_contains($recognitionMessage, 'format data');

            if ($registrationDataError) {
                $verification->update(['used' => true]);
                return response()->json([
                    'success' => false,
                    'matched' => false,
                    'retryable' => false,
                    'attempts_exhausted' => false,
                    'confidence' => number_format($confidence * 100, 1),
                    'distance' => $distance,
                    'user' => [
                        'name' => $user->name,
                        'nis_nim' => $user->nis_nim,
                    ],
                    'message' => $verifyResult['message'] ?? 'Data wajah belum tersedia. Hubungi Administrator.',
                ]);
            }

            $verification->increment('face_attempts');
            $verification->refresh();

            $attemptLimit = 3;
            $attemptsRemaining = max(0, $attemptLimit - $verification->face_attempts);
            $attemptsExhausted = $attemptsRemaining === 0;

            if ($attemptsExhausted) {
                // Close this RFID scan without creating an attendance record.
                $verification->update(['used' => true]);
            }

            return response()->json([
                'success' => false,
                'matched' => false,
                'retryable' => !$attemptsExhausted,
                'attempts' => $verification->face_attempts,
                'attempts_remaining' => $attemptsRemaining,
                'attempts_exhausted' => $attemptsExhausted,
                'confidence' => number_format($confidence * 100, 1),
                'distance' => $distance,
                'message' => $attemptsExhausted
                    ? 'Verifikasi gagal setelah 3 percobaan. Tempelkan ulang kartu RFID untuk memulai sesi baru.'
                    : ($faceNotDetected
                        ? 'Wajah Anda tidak terdeteksi. Dekatkan wajah ke kamera dan posisikan di dalam kotak, lalu coba lagi.'
                        : ($multipleFaces
                            ? 'Terdeteksi lebih dari satu wajah. Pastikan hanya satu orang di depan kamera, lalu coba lagi.'
                            : 'Wajah tidak sesuai. Silakan coba lagi.')),
            ]);
        }

        $now = Carbon::now();
        $settings = SettingController::getSettings();

        // Determine closest attendance session ('masuk', 'istirahat', 'pulang')
        $timeMasuk = Carbon::today()->setTimeFromTimeString($settings['jam_masuk']);
        $timeIstirahat = Carbon::today()->setTimeFromTimeString($settings['jam_istirahat']);
        $timePulang = Carbon::today()->setTimeFromTimeString($settings['jam_pulang']);

        $diffMasuk = abs($now->diffInMinutes($timeMasuk));
        $diffIstirahat = abs($now->diffInMinutes($timeIstirahat));
        $diffPulang = abs($now->diffInMinutes($timePulang));

        $sessionType = 'masuk';
        if ($diffIstirahat < $diffMasuk && $diffIstirahat <= $diffPulang) {
            $sessionType = 'istirahat';
        } elseif ($diffPulang < $diffMasuk && $diffPulang < $diffIstirahat) {
            $sessionType = 'pulang';
        }

        if ($matched) {
            $scheduledTime = match ($sessionType) {
                'masuk' => $timeMasuk,
                'istirahat' => $timeIstirahat,
                default => $timePulang,
            };
            $lateLimit = (clone $scheduledTime)->addMinutes((int) $settings['toleransi_terlambat']);
            $status = $now->greaterThan($lateLimit) ? 'terlambat' : 'hadir';

            if ($sessionType === 'masuk') {
                $sessionLabel = "PRESENSI MASUK";
            } elseif ($sessionType === 'istirahat') {
                $sessionLabel = "PRESENSI ISTIRAHAT";
            } else {
                $sessionLabel = "PRESENSI PULANG";
            }

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'rfid_uid' => $verification->rfid_uid,
                'date' => $now->toDateString(),
                'time' => $now->toTimeString(),
                'type' => $sessionType,
                'rfid_verified' => true,
                'face_verified' => true,
                'face_confidence' => $confidence,
                'status' => $status,
                'device_name' => $verification->device_code,
                'notes' => "{$sessionLabel} - " . ($status === 'terlambat' ? 'Terlambat' : 'Tepat waktu'),
            ]);
            $verification->update(['used' => true]);

            return response()->json([
                'success' => true,
                'matched' => true,
                'status' => $status,
                'session_type' => $sessionType,
                'session_label' => $sessionLabel,
                'confidence' => number_format($confidence * 100, 1),
                'distance' => $distance,
                'user' => [
                    'name' => $user->name,
                    'nis_nim' => $user->nis_nim,
                    'kelas' => $user->kelas,
                    'profile_photo' => $user->profile_photo
                        ? '/storage/' . ltrim($user->profile_photo, '/')
                        : null,
                ],
                'time' => $now->format('H:i:s'),
                'date' => $now->isoFormat('D MMMM Y'),
                'message' => $status === 'hadir' ? "✓ {$sessionLabel} BERHASIL" : "✓ {$sessionLabel} TERLAMBAT",
            ]);
        }

    }

    /**
     * Admin Attendance history view.
     */
    public function history(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'date' => 'nullable|date_format:Y-m-d',
            'kelas' => 'nullable|string|max:100',
            'status' => 'nullable|in:hadir,terlambat',
            'page' => 'nullable|integer|min:1|max:100000',
        ]);

        $query = Attendance::with('user')->whereIn('status', ['hadir', 'terlambat']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('nis_nim', 'like', "%{$search}%");
                })->orWhere('rfid_uid', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date')) {
            $query->where('date', $request->date);
        }

        if ($request->filled('kelas')) {
            $kelas = $request->kelas;
            $query->whereHas('user', function ($q) use ($kelas) {
                $q->where('kelas', $kelas);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendances = $query->orderBy('created_at', 'desc')->paginate(10);
        $kelases = User::whereNotNull('kelas')->distinct()->pluck('kelas');

        return view('attendance.history', compact('attendances', 'kelases'));
    }
}
