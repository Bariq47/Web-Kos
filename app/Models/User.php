<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPenyewa(): bool
    {
        return $this->role === 'penyewa';
    }

    public function isPemilik(): bool
    {
        return $this->role === 'pemilik';
    }

    /**
     * Route name of this user's role dashboard, used after login and by
     * RedirectIfAuthenticated. Null for unknown roles.
     */
    public function dashboardRouteName(): ?string
    {
        return match ($this->role) {
            'admin' => 'dashboard-admin.index',
            'pemilik' => 'dashboard-pemilik.index',
            'penyewa' => 'dashboard-penyewa.index',
            default => null,
        };
    }

    public function ownedKosts()
    {
        return $this->hasMany(Kost::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function wishlist()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'admin_id');
    }
}
