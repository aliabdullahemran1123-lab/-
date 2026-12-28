<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificatePaymentAttempt extends Model
{
    protected $fillable = [
        'certificate_payment_record_id',
        'user_id',
        'amount',
        'provider',
        'status',
        'reference',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'details' => 'array',
        ];
    }

    public function paymentRecord(): BelongsTo
    {
        return $this->belongsTo(CertificatePaymentRecord::class, 'certificate_payment_record_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
