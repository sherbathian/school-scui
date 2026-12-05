<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateSetting extends Model
{
    protected $fillable = ['school_id', 'signatory_name', 'signatory_title', 'registration_line', 'serial_prefix'];
}
