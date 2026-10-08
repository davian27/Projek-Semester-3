<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\FaceRegistration;
use App\Services\FaceRecognitionService;
use App\Support\Base64Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FaceRegistrationController extends Controller
{
    protected FaceRecognitionService $faceService;

    public function __construct(FaceRecognitionService $faceService)
    {
        $this->faceService = $faceService;
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:registered,unregistered',
            'page' => 'nullable|integer|min:1|max:100000',
        ]);

        $query = User::where('role', 'user');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nis_nim', 'like', "%{$search}%")
                  ->orWhere('rfid_uid', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $isReg = $request->status === 'registered';
            $query->where('face_registered', $isReg);
        }

        $users = $query->paginate(10);
        $serviceHealth = $this->faceService->checkHealth();

        return view('face-registration.index', compact('users', 'serviceHealth'));
    }

    public function show(User $user)
    {
        $user->load('faceRegistrations');
        $disk = Storage::disk('public');
        $storedPhotoPaths = $user->faceRegistrations
            ->pluck('image_path')
            ->filter()
            ->all();
        $uploadedPhotoPrefix = "faces/user_{$user->id}_";
        $uploadedPhotoPaths = collect($disk->files('faces'))
            ->filter(fn ($path) => str_starts_with($path, $uploadedPhotoPrefix))
            ->all();

        $facePhotos = collect(array_unique(array_merge($storedPhotoPaths, $uploadedPhotoPaths)))
            ->filter(fn ($path) => $path !== 'faces/default.jpg' && $disk->exists($path))
            ->map(function ($path) {
                return [
                    // Keep the image URL on the same host the admin used to open the app.
                    'url' => '/storage/' . ltrim($path, '/'),
                ];
            })
            ->values();

        return view('face-registration.show', compact('user', 'facePhotos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|min:1|exists:users,id',
            'images' => 'required|array|min:1|max:3',
            'images.*' => ['required', 'string', 'max:' . Base64Image::MAX_ENCODED_LENGTH],
        ]);

        $user = User::findOrFail($request->user_id);
        if ($user->role !== 'user') {
            return response()->json([
                'success' => false,
                'message' => 'Registrasi wajah hanya tersedia untuk akun siswa.',
            ], 422);
        }

        $decodedImages = [];
        foreach ($request->input('images') as $index => $base64) {
            $decoded = Base64Image::decode($base64);
            if ($decoded === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Foto ke-' . ($index + 1) . ' harus berupa JPG, PNG, atau WebP valid dengan ukuran maksimal 1,5 MB.',
                ], 422);
            }
            $decodedImages[] = $decoded;
        }

        $savedPaths = [];

        // Generate face templates first; only persist reference photos if Python accepted them.
        $result = $this->faceService->register($user->id, $request->images);

        if (!isset($result['success']) || !$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Gagal mendaftarkan wajah di service Python.',
            ], 400);
        }

        // Save images to local storage
        foreach ($decodedImages as $index => $data) {
            $extension = Base64Image::extension($data);
            $fileName = "faces/user_{$user->id}_" . Str::random(8) . "_{$index}.{$extension}";
             Storage::disk('public')->put($fileName, $data);
            $savedPaths[] = $fileName;
        }

        $user->update(['face_registered' => true]);

        foreach ($savedPaths as $imagePath) {
            FaceRegistration::create([
                'user_id' => $user->id,
                'image_path' => $imagePath,
                'embedding_path' => "embeddings/user_{$user->id}.npy",
                'face_identifier' => "FACE-{$user->id}",
                'registered_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'] ?? 'Registrasi Wajah berhasil diselesaikan.',
        ]);
    }

    public function reset(User $user)
    {
        // Only clear Laravel records after Python confirms its templates were removed.
        $result = $this->faceService->reset($user->id);
        if (empty($result['success'])) {
            return redirect()->route('face-registration.show', $user)
                ->with('error', $result['message'] ?? 'Reset registrasi wajah gagal.');
        }

        $disk = Storage::disk('public');
        $prefix = "faces/user_{$user->id}_";
        $paths = $disk->files('faces');
        foreach ($paths as $path) {
            if (str_starts_with($path, $prefix)) {
                $disk->delete($path);
            }
        }

        FaceRegistration::where('user_id', $user->id)->delete();
        $user->update(['face_registered' => false]);

        return redirect()->route('face-registration.show', $user)
            ->with('success', 'Registrasi wajah, foto referensi, dan data embedding berhasil direset.');
    }
}
