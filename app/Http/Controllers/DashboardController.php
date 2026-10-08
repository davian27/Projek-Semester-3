<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Attendance;
use App\Models\Device;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->toDateString();

        $totalUsers = User::where('role', 'user')->count();
        $totalAllUsers = User::count();

        $todayAttendances = Attendance::where('date', $today)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->get();

        $hadirHariIni = $todayAttendances->where('status', 'hadir')->count();
        $terlambatHariIni = $todayAttendances->where('status', 'terlambat')->count();
        $absensiBerhasil = $hadirHariIni + $terlambatHariIni;
        $belumHadir = max(0, $totalUsers - $absensiBerhasil);

        $recentAttendances = Attendance::with('user')
            ->whereIn('status', ['hadir', 'terlambat'])
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $activeDevices = Device::all();

        return view('dashboard.index', compact(
            'totalUsers',
            'totalAllUsers',
            'hadirHariIni',
            'terlambatHariIni',
            'belumHadir',
            'absensiBerhasil',
            'recentAttendances',
            'activeDevices'
        ));
    }
}
