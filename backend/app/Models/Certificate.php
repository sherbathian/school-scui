<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = [
        'school_id', 'student_id', 'type', 'serial', 'verification_code', 'issued_on',
        'payload', 'issued_by_user_id', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'issued_on' => 'immutable_date',
            'issued_at' => 'immutable_datetime',
            'last_printed_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }
}
