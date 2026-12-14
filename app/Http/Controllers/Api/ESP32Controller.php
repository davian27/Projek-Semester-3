<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SettingController;
use App\Models\User;
use App\Models\Device;
use App\Models\VerificationToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ESP32Controller extends Controller
{
    /**
     * RFID Card Scan from ESP32.
     */
    public function scanRfid(Request $request)
    {
        $request->validate([
            'uid' => ['required', 'string', 'min:4', 'max:32', 'regex:/^[A-Fa-f0-9]+$/'],
            'device_code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        $uid = strtoupper(trim($request->uid));
        $deviceCode = trim($request->device_code);

        // Update or record device heartbeat
        Device::updateOrCreate(
            ['device_code' => $deviceCode],
            [
                'device_name' => "ESP32 Scanner ({$deviceCode})",
                'ip_address' => $request->ip(),
                'status' => 'online',
                'last_seen' => now(),
            ]
        );

        // Search user by RFID UID
        $user = User::where('rfid_uid', $uid)->first();

        // Invalidate previous unused tokens for this UID
        VerificationToken::where('rfid_uid', $uid)
            ->where('used', false)
            ->update(['used' => true]);

        // Test tokens stay open longer so an admin can repeat several checks.
        $isTest = (bool) (SettingController::getSettings()['face_test_mode'] ?? false);
        $tokenLifetimeMinutes = $isTest ? 30 : 3;
        $tokenString = Str::random(32);
        $expiresAt = Carbon::now()->addMinutes($tokenLifetimeMinutes);

        $verificationToken = VerificationToken::create([
            'token' => $tokenString,
            'user_id' => $user ? $user->id : null,
            'rfid_uid' => $uid,
            'device_code' => $deviceCode,
            'expires_at' => $expiresAt,
            'used' => false,
            'is_test' => $isTest,
        ]);

        // Base the expiry on the timestamp actually persisted by the database.
        // This guards against a stored token expiring immediately when the
        // application and database timestamp handling differ.
        $createdAt = $verificationToken->created_at ?? now();
        $minimumExpiresAt = $createdAt->copy()->addMinutes($tokenLifetimeMinutes);
        if (!$verificationToken->expires_at || $verificationToken->expires_at->lessThan($minimumExpiresAt)) {
            $verificationToken->forceFill([
                'expires_at' => $minimumExpiresAt,
            ])->save();
        }
        $expiresAt = $verificationToken->fresh()->expires_at;

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'RFID tidak terdaftar',
                'uid' => $uid,
                'verification_token' => $tokenString,
            ], 200);
        }

        return response()->json([
            'success' => true,
            'user_id' => $user->id,
            'name' => $user->name,
            'nis_nim' => $user->nis_nim,
            'kelas' => $user->kelas,
            'face_registered' => (bool) $user->face_registered,
            'verification_required' => true,
            'verification_token' => $tokenString,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    /**
     * Heartbeat from ESP32.
     */
    public function heartbeat(Request $request)
    {
        $request->validate([
            'device_code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        $deviceCode = trim($request->device_code);

        $device = Device::updateOrCreate(
            ['device_code' => $deviceCode],
            [
                'device_name' => "ESP32 Scanner ({$deviceCode})",
                'ip_address' => $request->ip(),
                'status' => 'online',
                'last_seen' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Heartbeat updated',
            'device' => [
                'device_code' => $device->device_code,
                'status' => $device->status,
                'last_seen' => $device->last_seen->format('Y-m-d H:i:s'),
            ],
            'server_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }
}
