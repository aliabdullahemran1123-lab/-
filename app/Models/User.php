<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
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
        'name',
        'email',
        'password',
        'student_number',
        'enrollment_year',
        'role',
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
        ];
    }

    /**
     * الشهادات المرتبطة بهذا المستخدم.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<Certificate, $this>
     */
    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function paymentAttempts()
    {
        return $this->hasMany(CertificatePaymentAttempt::class);
    }
}
