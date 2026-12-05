<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateSequence extends Model
{
    protected $fillable = ['school_id', 'type', 'year', 'last_number'];
}
