<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'student_number',
        'enrollment_year',
        'role',
        'staff_permissions',
        'is_active',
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
     * تحديد تحويلات سمات المستخدم.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'enrollment_year' => 'integer',
            'staff_permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public const STAFF_PERMISSION_LABELS = [
        'view-dashboard' => 'عرض لوحة الجامعة',
        'issue-certificates' => 'إصدار الشهادات وإدارة ملفاتها',
        'manage-certificate-requests' => 'مراجعة طلبات التوثيق وإدارتها',
        'manage-students' => 'إدارة حسابات الطلاب',
        'manage-payments' => 'إدارة الرسوم والدفع',
    ];

    public function hasStaffPermission(string $permission): bool
    {
        if (! $this->is_active || ! in_array($this->role, ['registrar', 'admin'], true)) {
            return false;
        }

        if ($this->role === 'admin') {
            return true;
        }

        $permissions = $this->staff_permissions;
        if ($permissions === null) {
            return array_key_exists($permission, self::STAFF_PERMISSION_LABELS);
        }

        return in_array($permission, $permissions, true);
    }

    public function staffPermissionLabels(): array
    {
        $permissions = $this->staff_permissions;
        if ($this->role === 'admin' || $permissions === null) {
            return self::STAFF_PERMISSION_LABELS;
        }

        return array_intersect_key(
            self::STAFF_PERMISSION_LABELS,
            array_fill_keys($permissions, true)
        );
    }

    /**
     * الشهادات المرتبطة بهذا المستخدم.
     *
     * @return HasMany<Certificate, $this>
     */
    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function paymentAttempts()
    {
        return $this->hasMany(CertificatePaymentAttempt::class);
    }

    public function certificateRequests()
    {
        return $this->hasMany(CertificateRequest::class, 'student_id');
    }

    public function submittedCertificateRequests()
    {
        return $this->hasMany(CertificateRequest::class, 'submitted_by');
    }
}
