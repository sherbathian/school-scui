<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BranchNotice extends Model
{
    protected $fillable = ['school_id', 'title', 'body', 'status', 'expires_at', 'created_by', 'published_by', 'published_at'];
}
