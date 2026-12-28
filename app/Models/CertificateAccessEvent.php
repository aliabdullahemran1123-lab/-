<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateAccessEvent extends Model
{
    protected $fillable = [
        'certificate_id',
        'user_id',
        'event',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }
}
