<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificatePaymentRecord extends Model
{
    protected $fillable = [
        'certificate_id',
        'fee_amount',
        'paid_amount',
        'required_percentage',
        'status',
        'manual_unlocked_by',
        'manual_unlocked_at',
        'manual_unlock_reason',
    ];

    protected function casts(): array
    {
        return [
            'fee_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'required_percentage' => 'integer',
            'manual_unlocked_at' => 'datetime',
        ];
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }

    public function manualUnlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manual_unlocked_by');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(CertificatePaymentAttempt::class);
    }

    public function isUnlocked(): bool
    {
        if (in_array($this->status, ['paid', 'manual_unlocked', 'waived'], true)) {
            return true;
        }

        $requiredAmount = ((float) $this->fee_amount * $this->required_percentage) / 100;

        return (float) $this->paid_amount + 0.001 >= $requiredAmount;
    }
}
