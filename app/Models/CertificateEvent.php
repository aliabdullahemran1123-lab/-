<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'certificate_id',
        'actor_id',
        'event',
        'details',
        'created_at',
    ];

    /**
     * تحويل تفاصيل الحدث وتاريخه إلى أنواع مناسبة.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * الشهادة التي يخصها هذا الحدث.
     */
    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }

    /**
     * المستخدم الذي نفّذ الحدث عبر actor_id.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}