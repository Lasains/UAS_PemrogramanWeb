<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nik',
        'name',
        'no_kk',
        'phone',
        'email',
        'password',
        'role',
        'position',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke surat yang diajukan oleh pengguna ini.
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    public function isAdminRt(): bool
    {
        return $this->role === 'admin_rt';
    }

    public function isWarga(): bool
    {
        return $this->role === 'warga';
    }

    /**
     * Apakah pengguna ini adalah Sekretaris RT?
     * Sekretaris RT tetap memiliki role='admin_rt' tetapi dibedakan via position.
     */
    public function isSecretaryRt(): bool
    {
        return $this->role === 'admin_rt' && $this->position === 'sekretaris_rt';
    }

    /**
     * Apakah pengguna ini adalah Ketua RT (bukan sekretaris)?
     */
    public function isKetuaRt(): bool
    {
        return $this->role === 'admin_rt' && $this->position !== 'sekretaris_rt';
    }
}
