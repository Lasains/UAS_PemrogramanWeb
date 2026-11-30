<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterType extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'requirements_text',
    ];

    /**
     * Mengembalikan daftar butir persyaratan dalam bentuk array.
     *
     * @return array<int, string>
     */
    public function getRequirementsListAttribute(): array
    {
        if (empty($this->requirements_text)) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode("\n", $this->requirements_text)),
            fn ($line) => $line !== ''
        ));
    }

    /**
     * Relasi ke seluruh surat dengan jenis ini.
     */
    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }
}
