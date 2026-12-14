<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceExcelExport;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $startDate = $filters['start_date'];
        $endDate = $filters['end_date'];
        $kelas = $filters['kelas'];
        $userId = $filters['user_id'];
        $attendances = $this->attendanceQuery($filters)->get();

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

    public function print(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $attendances = $this->attendanceQuery($filters)->get();
        $totalHadir = $attendances->where('status', 'hadir')->count();
        $totalTerlambat = $attendances->where('status', 'terlambat')->count();

        return view('reports.print', compact('attendances', 'totalHadir', 'totalTerlambat') + $filters);
    }

    public function exportExcel(Request $request, AttendanceExcelExport $export)
    {
        $filters = $this->validatedFilters($request);
        $attendances = $this->attendanceQuery($filters)->get();

        return $export->download($attendances, $filters['start_date'], $filters['end_date']);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'kelas' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', 'min:1', 'exists:users,id'],
        ]);

        return [
            'start_date' => $validated['start_date'] ?? Carbon::today()->startOfMonth()->toDateString(),
            'end_date' => $validated['end_date'] ?? Carbon::today()->toDateString(),
            'kelas' => $validated['kelas'] ?? null,
            'user_id' => $validated['user_id'] ?? null,
        ];
    }

    private function attendanceQuery(array $filters)
    {
        $query = Attendance::with('user')
            ->whereBetween('date', [$filters['start_date'], $filters['end_date']])
            ->whereIn('status', ['hadir', 'terlambat']);

        if ($filters['kelas']) {
            $query->whereHas('user', fn ($q) => $q->where('kelas', $filters['kelas']));
        }

        if ($filters['user_id']) {
            $query->where('user_id', $filters['user_id']);
        }

        return $query->orderBy('date', 'desc')->orderBy('time', 'desc');
    }
}
