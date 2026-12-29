<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateRequest extends Model
{
    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_NEEDS_INFORMATION = 'needs_information';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ISSUED = 'issued';

    public const STAFF_STATUSES = [
        self::STATUS_UNDER_REVIEW,
        self::STATUS_NEEDS_INFORMATION,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'request_number',
        'student_id',
        'submitted_by',
        'assigned_to',
        'certificate_id',
        'degree',
        'faculty',
        'major',
        'gpa',
        'graduation_date',
        'honors',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'gpa' => 'decimal:2',
            'graduation_date' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'request_number';
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CertificateRequestDocument::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CertificateRequestEvent::class);
    }

    public function statusLabel(): string
    {
        return self::statusLabelFor($this->status);
    }

    public static function statusLabelFor(string $status): string
    {
        return match ($status) {
            self::STATUS_SUBMITTED => 'تم استلام الطلب',
            self::STATUS_UNDER_REVIEW => 'قيد المراجعة',
            self::STATUS_NEEDS_INFORMATION => 'بانتظار استكمال البيانات',
            self::STATUS_APPROVED => 'معتمد وجاهز للإصدار',
            self::STATUS_REJECTED => 'مرفوض',
            self::STATUS_ISSUED => 'تم إصدار الشهادة',
            default => 'حالة غير معروفة',
        };
    }
}
