<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DeviceController extends Controller
{
    public function index()
    {
        $devices = Device::orderBy('updated_at', 'desc')->get();
        $faceTestMode = (bool) (SettingController::getSettings()['face_test_mode'] ?? false);
        return view('devices.index', compact('devices', 'faceTestMode'));
    }

    public function toggleFaceTestMode(Request $request)
    {
        $validated = $request->validate(['face_test_mode' => ['required', 'boolean']]);
        $settings = array_merge(SettingController::getSettings(), [
            'face_test_mode' => (bool) $validated['face_test_mode'],
        ]);
        Storage::put('settings.json', json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return redirect()->route('devices.index')->with('success', $settings['face_test_mode']
            ? 'Mode uji pengenalan wajah aktif. Tap kartu RFID baru untuk memulai tes di aplikasi Android.'
            : 'Mode uji pengenalan wajah dinonaktifkan.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'device_name' => 'required|string|max:255',
            'device_type' => 'required|string|max:100',
            'device_code' => 'required|string|max:100|unique:devices,device_code',
            'ip_address' => 'nullable|ip',
        ]);

        $validated['status'] = 'offline';

        Device::create($validated);

        return redirect()->route('devices.index')->with('success', 'Perangkat berhasil ditambahkan.');
    }

    public function destroy(Device $device)
    {
        $device->delete();
        return redirect()->route('devices.index')->with('success', 'Perangkat berhasil dihapus.');
    }
}
