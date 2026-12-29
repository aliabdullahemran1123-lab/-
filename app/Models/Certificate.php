<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Certificate extends Model
{
    protected $fillable = [
        'certificate_number',
        'user_id',
        'issued_by',
        'student_name',
        'student_number',
        'student_email',
        'degree',
        'faculty',
        'major',
        'gpa',
        'graduation_date',
        'honors',
        'file_path',
        'source_file_path',
        'file_hash',
        'status',
        'blockchain_transaction_id',
        'issued_at',
    ];

    /**
     * تحويل القيم المخزنة إلى أنواع مناسبة للاستخدام.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gpa' => 'decimal:2',
            'graduation_date' => 'date',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * الطالب المرتبط بالشهادة عبر user_id.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * الموظف الذي أصدر الشهادة عبر issued_by.
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * سجل الأحداث المرتبطة بهذه الشهادة.
     */
    public function events(): HasMany
    {
        return $this->hasMany(CertificateEvent::class);
    }

    public function paymentRecord(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CertificatePaymentRecord::class);
    }

    public function accessEvents(): HasMany
    {
        return $this->hasMany(CertificateAccessEvent::class);
    }

    public function request(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CertificateRequest::class);
    }
}