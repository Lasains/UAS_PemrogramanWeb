<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    use HasFactory;

    protected $fillable = [
        'letter_number',
        'verification_token',
        'quick_approve_token',
        'user_id',
        'letter_type_id',
        'applicant_nik',
        'applicant_name',
        'purpose',
        'ktp_file_path',
        'kk_file_path',
        'lampiran_file_path',
        'status',
        'rejection_reason',
        'signed_by',
        'is_delegated',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at'  => 'datetime',
            'is_delegated' => 'boolean',
        ];
    }

    /**
     * Warga yang mengajukan surat.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kategori / jenis surat resmi.
     */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /**
     * Tautan langsung WhatsApp notifikasi persetujuan (https://wa.me/62...?...).
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        return \App\Helpers\WhatsAppHelper::generateNotificationUrl($this);
    }

    /**
     * Nomor telepon WhatsApp penerima dalam format internasional (62...).
     */
    public function getFormattedWhatsappPhoneAttribute(): string
    {
        return \App\Helpers\WhatsAppHelper::formatPhone($this->user->phone ?? null);
    }
}
