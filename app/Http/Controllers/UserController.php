<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('nis_nim', 'like', "%{$search}%")
                  ->orWhere('rfid_uid', 'like', "%{$search}%")
                  ->orWhere('kelas', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(10);

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,user',
            'nis_nim' => 'nullable|string|max:100',
            'kelas' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'rfid_uid' => ['nullable', 'string', 'min:4', 'max:32', 'regex:/^[A-Fa-f0-9]+$/', 'unique:users,rfid_uid'],
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('profile_photo')) {
            $path = $request->file('profile_photo')->store('profiles', 'public');
            $validated['profile_photo'] = $path;
        }

        if (!empty($validated['rfid_uid'])) {
            $validated['rfid_uid'] = strtoupper(trim($validated['rfid_uid']));
        }

        $validated['password'] = Hash::make($validated['password']);
        $validated['face_registered'] = false;

        User::create($validated);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:admin,user',
            'nis_nim' => 'nullable|string|max:100',
            'kelas' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'rfid_uid' => ['nullable', 'string', 'min:4', 'max:32', 'regex:/^[A-Fa-f0-9]+$/', Rule::unique('users')->ignore($user->id)],
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
                Storage::disk('public')->delete($user->profile_photo);
            }
            $path = $request->file('profile_photo')->store('profiles', 'public');
            $validated['profile_photo'] = $path;
        }

        if (!empty($validated['rfid_uid'])) {
            $validated['rfid_uid'] = strtoupper(trim($validated['rfid_uid']));
        }

        $user->update($validated);

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroyProfilePhoto(User $user)
    {
        if ($user->profile_photo) {
            $disk = Storage::disk('public');
            if ($disk->exists($user->profile_photo)) {
                $disk->delete($user->profile_photo);
            }

            $user->forceFill(['profile_photo' => null])->save();
        }

        return redirect()->route('users.edit', $user)
            ->with('success', 'Foto profil berhasil dihapus.');
    }

    public function destroy(User $user)
    {
        if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
