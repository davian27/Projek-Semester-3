<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $fillable = [
        'user_id',
        'rfid_uid',
        'date',
        'time',
        'type', // 'masuk', 'istirahat', 'pulang'
        'rfid_verified',
        'face_verified',
        'face_confidence',
        'status',
        'device_name',
        'notes',
    ];

    protected $casts = [
        'rfid_verified' => 'boolean',
        'face_verified' => 'boolean',
        'face_confidence' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
