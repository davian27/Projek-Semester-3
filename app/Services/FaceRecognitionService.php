<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FaceRecognitionService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.python_face.url', env('PYTHON_FACE_SERVICE_URL', 'http://127.0.0.1:5000'));
    }

    /**
     * Check if Python Face Recognition service is online.
     */
    public function checkHealth(): array
    {
        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/health");
            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::warning("FaceRecognitionService Health Check failed: " . $e->getMessage());
        }

        return ['status' => 'offline', 'message' => 'Service face recognition tidak merespon'];
    }

    /**
     * Verify face image against registered embedding of user_id.
     */
    public function verify(int $userId, array $base64Images): array
    {
        try {
            $response = Http::connectTimeout(5)->timeout(30)->post("{$this->baseUrl}/verify", [
                'user_id' => $userId,
                'images' => $base64Images,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'match' => false,
                'distance' => null,
                'confidence' => 0.0,
                'message' => 'Response error dari server face recognition: ' . $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error("FaceRecognitionService Verify error: " . $e->getMessage());
            return [
                'success' => false,
                'match' => false,
                'distance' => null,
                'confidence' => 0.0,
                'message' => 'Gagal menghubungi service pengenalan wajah: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Register multi-angle face images for user_id.
     */
    public function register(int $userId, array $images): array
    {
        try {
            // Face encoding runs on CPU for each submitted image; allow time for up to 3 samples.
            $response = Http::connectTimeout(5)->timeout(90)->post("{$this->baseUrl}/register", [
                'user_id' => $userId,
                'images' => $images, // array of base64 strings
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'message' => 'Response error saat registrasi wajah: ' . $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error("FaceRecognitionService Register error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal terhubung ke service pengenalan wajah: ' . $e->getMessage(),
            ];
        }
    }

    /** Remove a user's face templates and source images from the Python service. */
    public function reset(int $userId): array
    {
        try {
            $response = Http::timeout(10)->post("{$this->baseUrl}/reset", [
                'user_id' => $userId,
            ]);

            if ($response->successful()) {
                return $response->json() ?? ['success' => true];
            }

            return [
                'success' => false,
                'message' => 'Service pengenalan wajah menolak reset: ' . $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error("FaceRecognitionService Reset error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal menghubungi service pengenalan wajah: ' . $e->getMessage(),
            ];
        }
    }
}
