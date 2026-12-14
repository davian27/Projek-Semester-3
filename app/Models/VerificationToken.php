<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'token',
        'user_id',
        'rfid_uid',
        'device_code',
        'expires_at',
        'used',
        'face_attempts',
        'claimed_by',
        'is_test',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used' => 'boolean',
        'face_attempts' => 'integer',
        'is_test' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        return !$this->used && $this->expires_at->isFuture();
    }
}
