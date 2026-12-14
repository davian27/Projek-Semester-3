<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RFIDController;
use App\Http\Controllers\FaceRegistrationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    return redirect()->route('attendance.kiosk');
});

// Laravel UI authentication routes (login, logout, and registration).
Auth::routes(['reset' => false, 'verify' => false]);

// Public Attendance Kiosk Route (For HP/Tablet display)
Route::get('/attendance', [AttendanceController::class, 'kiosk'])->name('attendance.kiosk');
Route::get('/attendance/check-session', [AttendanceController::class, 'checkActiveRfidSession'])
    ->middleware('throttle:90,1')
    ->name('attendance.check-session');
Route::post('/attendance/verify-face', [AttendanceController::class, 'verifyFace'])
    ->middleware('throttle:10,1')
    ->name('attendance.verify-face');

// Admin Panel Routes (Protected by auth middleware)
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Users Management
    Route::resource('users', UserController::class);
    Route::delete('/users/{user}/profile-photo', [UserController::class, 'destroyProfilePhoto'])->name('users.profile-photo.destroy');

    // RFID Management
    Route::get('/rfid', [RFIDController::class, 'index'])->name('rfid.index');
    Route::get('/rfid/latest-scan', [RFIDController::class, 'latestScan'])->name('rfid.latest-scan');
    Route::post('/rfid/assign', [RFIDController::class, 'assign'])->name('rfid.assign');
    Route::post('/rfid/unassign/{user}', [RFIDController::class, 'unassign'])->name('rfid.unassign');

    // Face Registration
    Route::get('/face-registration', [FaceRegistrationController::class, 'index'])->name('face-registration.index');
    Route::get('/face-registration/{user}', [FaceRegistrationController::class, 'show'])->name('face-registration.show');
    Route::post('/face-registration/store', [FaceRegistrationController::class, 'store'])->name('face-registration.store');
    Route::post('/face-registration/{user}/reset', [FaceRegistrationController::class, 'reset'])->name('face-registration.reset');

    // Attendance History & Recaps
    Route::get('/attendance', [AttendanceController::class, 'history'])->name('attendance.history');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');

    // Device Management
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

    Route::post('/devices/face-test-mode', [DeviceController::class, 'toggleFaceTestMode'])->name('devices.face-test-mode');

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/settings/attendance', [SettingController::class, 'attendance'])->name('settings.attendance');
    Route::post('/settings/attendance', [SettingController::class, 'updateAttendance'])->name('settings.attendance.update');
});
