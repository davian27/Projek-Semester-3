<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VerificationToken;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RFIDController extends Controller
{
    public function index()
    {
        // Fetch all users sorted by name so any user can be selected
        $usersWithoutRfid = User::orderBy('name', 'asc')->get();
        $registeredUsers = User::whereNotNull('rfid_uid')->where('rfid_uid', '!=', '')->paginate(10);

        return view('rfid.index', compact('usersWithoutRfid', 'registeredUsers'));
    }

    /** Return the latest RFID scan for the registration screen without consuming its token. */
    public function latestScan()
    {
        $scan = VerificationToken::where('created_at', '>=', now()->subSeconds(30))
            ->latest('id')
            ->first();

        if (!$scan) {
            return response()->json(['found' => false])->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'found' => true,
            'scan_id' => $scan->id,
            'rfid_uid' => $scan->rfid_uid,
            'created_at_timestamp' => $scan->created_at?->timestamp,
        ])->header('Cache-Control', 'no-store');
    }

    public function assign(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'rfid_uid' => [
                'required',
                'string',
                'min:4',
                'max:32',
                'regex:/^[A-Fa-f0-9]+$/',
                Rule::unique('users', 'rfid_uid')->ignore($request->user_id)
            ],
        ]);

        $user = User::findOrFail($request->user_id);
        $user->update(['rfid_uid' => strtoupper(trim($request->rfid_uid))]);

        return redirect()->route('rfid.index')->with('success', "Kartu RFID ({$user->rfid_uid}) berhasil dihubungkan ke {$user->name}");
    }

    public function unassign(User $user)
    {
        $user->update(['rfid_uid' => null]);
        return redirect()->route('rfid.index')->with('success', "Kartu RFID berhasil dilepas dari {$user->name}");
    }
}
