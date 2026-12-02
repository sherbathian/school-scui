<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAttendanceRecord extends Model
{
    protected $fillable = ['school_id', 'staff_id', 'attendance_date', 'status', 'note', 'marked_by_user_id'];
}
