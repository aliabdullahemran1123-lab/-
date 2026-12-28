<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniversityPaymentSetting extends Model
{
    protected $fillable = [
        'default_certificate_fee',
        'required_percentage',
        'manual_unlock_enabled',
    ];

    protected function casts(): array
    {
        return [
            'default_certificate_fee' => 'decimal:2',
            'required_percentage' => 'integer',
            'manual_unlock_enabled' => 'boolean',
        ];
    }
}
