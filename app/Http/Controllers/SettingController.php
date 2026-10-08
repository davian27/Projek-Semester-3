<?php

namespace App\Http\Controllers;

use App\Services\FaceRecognitionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    protected FaceRecognitionService $faceService;

    public function __construct(FaceRecognitionService $faceService)
    {
        $this->faceService = $faceService;
    }

    public static function getSettings(): array
    {
        $defaultSettings = [
            'jam_masuk' => '07:30',
            'jam_istirahat' => '12:00',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => 15,
            'school_name' => 'Nama Sekolah Anda',
            'school_tagline' => 'Berprestasi • Berkarakter • Berdaya Saing',
            'school_slogan' => 'Disiplin Hari Ini, Sukses di Masa Depan',
            'announcements' => [],
            'kiosk_background' => null,
            'school_logo' => null,
        ];

        if (Storage::exists('settings.json')) {
            $json = Storage::get('settings.json');
            $data = json_decode($json, true);
            if (is_array($data)) {
                return array_merge($defaultSettings, $data);
            }
        }

        return $defaultSettings;
    }

    public function index()
    {
        $settings = self::getSettings();
        $pythonStatus = $this->faceService->checkHealth();
        $pythonUrl = env('PYTHON_FACE_SERVICE_URL', 'http://127.0.0.1:5000');

        return view('settings.index', compact('settings', 'pythonStatus', 'pythonUrl'));
    }

    public function attendance()
    {
        $settings = self::getSettings();
        if (!is_array($settings['announcements'] ?? null)) {
            $settings['announcements'] = [];
        }
        $settings['announcements'] = array_values($settings['announcements']);
        while (count($settings['announcements']) < 3) {
            $settings['announcements'][] = [];
        }

        return view('settings.attendance', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'jam_masuk' => 'required|date_format:H:i',
            'jam_istirahat' => 'required|date_format:H:i',
            'jam_pulang' => 'required|date_format:H:i',
            'toleransi_terlambat' => 'required|integer|min:0|max:120',
        ]);

        $settings = array_merge(self::getSettings(), [
            'jam_masuk' => $validated['jam_masuk'],
            'jam_istirahat' => $validated['jam_istirahat'],
            'jam_pulang' => $validated['jam_pulang'],
            'toleransi_terlambat' => (int) $validated['toleransi_terlambat'],
        ]);

        $this->saveSettings($settings);

        return redirect()->route('settings.index')->with('success', 'Jadwal dan toleransi presensi berhasil diperbarui.');
    }

    public function updateAttendance(Request $request)
    {
        $request->validate([
            'school_name' => 'required|string|max:120',
            'school_tagline' => 'nullable|string|max:180',
            'school_slogan' => 'nullable|string|max:180',
            'announcements' => 'nullable|array|max:3',
            'announcements.*.category' => 'nullable|string|in:Pengumuman,Kegiatan Sekolah,Informasi',
            'announcements.*.title' => 'nullable|string|max:120',
            'announcements.*.body' => 'nullable|string|max:240',
            'announcements.*.published_at' => 'nullable|date',
            'kiosk_background' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'school_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'remove_kiosk_background' => 'nullable|boolean',
            'remove_school_logo' => 'nullable|boolean',
        ]);

        $settings = array_merge(self::getSettings(), [
            'school_name' => trim($request->school_name),
            'school_tagline' => trim((string) $request->input('school_tagline', '')),
            'school_slogan' => trim((string) $request->input('school_slogan', '')),
        ]);

        $settings['announcements'] = collect($request->input('announcements', []))
            ->filter(fn ($item) => is_array($item) && trim((string) ($item['title'] ?? '')) !== '')
            ->map(function ($item) {
                return [
                    'category' => $item['category'] ?? 'Informasi',
                    'title' => trim((string) ($item['title'] ?? '')),
                    'body' => trim((string) ($item['body'] ?? '')),
                    'published_at' => !empty($item['published_at'])
                        ? Carbon::parse($item['published_at'])->toIso8601String()
                        : now()->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        $publicDisk = Storage::disk('public');
        if ($request->hasFile('kiosk_background')) {
            if (!empty($settings['kiosk_background'])) {
                $publicDisk->delete($settings['kiosk_background']);
            }
            $settings['kiosk_background'] = $request->file('kiosk_background')->store('kiosk', 'public');
        } elseif ($request->boolean('remove_kiosk_background')) {
            if (!empty($settings['kiosk_background'])) {
                $publicDisk->delete($settings['kiosk_background']);
            }
            $settings['kiosk_background'] = null;
        }

        if ($request->hasFile('school_logo')) {
            if (!empty($settings['school_logo'])) {
                $publicDisk->delete($settings['school_logo']);
            }
            $settings['school_logo'] = $request->file('school_logo')->store('kiosk', 'public');
        } elseif ($request->boolean('remove_school_logo')) {
            if (!empty($settings['school_logo'])) {
                $publicDisk->delete($settings['school_logo']);
            }
            $settings['school_logo'] = null;
        }

        $this->saveSettings($settings);

        return redirect()->route('settings.attendance')->with('success', 'Tampilan dan informasi halaman attendance berhasil diperbarui.');
    }

    private function saveSettings(array $settings): void
    {
        Storage::put('settings.json', json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
