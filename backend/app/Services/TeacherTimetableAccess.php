<?php

namespace App\Services;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TeacherTimetableAccess
{
    public const STAFF_ATTRIBUTE = 'ownTimetableStaff';

    public function staffId(User $user, School $school): ?int
    {
        if ($user->schoolAccessRole($school) !== 'teacher') {
            return null;
        }

        return DB::table('staff')->where(['school_id' => $school->id, 'user_id' => $user->id, 'status' => 'active'])
            ->whereNull('deleted_at')->value('id');
    }
}
