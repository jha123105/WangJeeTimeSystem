<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'photo_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getPhotoUrlAttribute(): ?string
    {
        $raw = $this->photo_path ?? null;
        if (blank($raw)) {
            return null;
        }
        if (Str::startsWith($raw, ['http://', 'https://', '/'])) {
            return $raw;
        }
        if (file_exists(public_path($raw))) {
            return asset($raw);
        }
        return asset('storage/' . ltrim($raw, '/'));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public function employee()
    {
        return $this->hasOne(Employee::class)->withTrashed();
    }
}
