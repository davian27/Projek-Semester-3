<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ESP32Controller;
use App\Http\Controllers\AttendanceController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Here is where you can register API routes for your application.
*/

// ESP32 RFID Card Scan endpoint
Route::post('/rfid/scan', [ESP32Controller::class, 'scanRfid'])
    ->middleware('throttle:30,1');

// ESP32 Device Heartbeat endpoint
Route::post('/device/heartbeat', [ESP32Controller::class, 'heartbeat'])
    ->middleware('throttle:60,1');

// Android attendance station: ESP32 remains responsible for reading RFID cards.
Route::get('/attendance/mobile-settings', [AttendanceController::class, 'mobileSettings'])
    ->middleware('throttle:30,1');
Route::post('/attendance/close-station-sessions', [AttendanceController::class, 'closeStationSessions'])
    ->middleware('throttle:30,1');
Route::get('/attendance/active-session', [AttendanceController::class, 'checkActiveRfidSession'])
    ->middleware('throttle:90,1');
Route::post('/attendance/verify-face', [AttendanceController::class, 'verifyFace'])
    ->middleware('throttle:10,1');
