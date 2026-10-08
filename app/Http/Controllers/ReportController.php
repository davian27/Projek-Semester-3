<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::today()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::today()->toDateString());
        $kelas = $request->input('kelas');
        $userId = $request->input('user_id');

        $query = Attendance::with('user')
            ->whereBetween('date', [$startDate, $endDate])
            ->whereIn('status', ['hadir', 'terlambat']);

        if ($kelas) {
            $query->whereHas('user', function ($q) use ($kelas) {
                $q->where('kelas', $kelas);
            });
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $attendances = $query->orderBy('date', 'desc')->orderBy('time', 'desc')->get();

        $totalHadir = $attendances->where('status', 'hadir')->count();
        $totalTerlambat = $attendances->where('status', 'terlambat')->count();
        // Calculate total registered users for attendance rate
        $userQuery = User::where('role', 'user');
        if ($kelas) {
            $userQuery->where('kelas', $kelas);
        }
        $totalUsersCount = $userQuery->count();

        $kelases = User::whereNotNull('kelas')->distinct()->pluck('kelas');
        $usersList = User::where('role', 'user')->get();

        return view('reports.index', compact(
            'attendances',
            'startDate',
            'endDate',
            'kelas',
            'userId',
            'totalHadir',
            'totalTerlambat',
            'totalUsersCount',
            'kelases',
            'usersList'
        ));
    }
}
