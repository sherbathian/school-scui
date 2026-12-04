<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuardianResultAccess
{
    public function __construct(private BranchModules $modules, private BranchAuditLog $audit) {}

    public function allows(User $account, int $school, int $student): bool
    {
        return $this->studentIds($account, $school)->containsStrict($student);
    }

    public function studentIds(User $account, int $school): Collection
    {
        if (! User::query()->whereKey($account->id)->where('is_active', true)->exists()
            || ! $this->modules->forBranch($school)->contains(fn ($module) => $module['slug'] === 'exams' && $module['enabled'])) {
            return collect();
        }

        return $this->links($school)->where('links.user_id', $account->id)->whereNull('links.revoked_at')
            ->join('students', function ($join): void {
                $join->on('students.school_id', '=', 'links.school_id')->on('students.id', '=', 'links.student_id')
                    ->on('students.guardian_id', '=', 'links.guardian_id');
            })
            ->join('schools', 'schools.id', '=', 'links.school_id')
            ->where('schools.status', 'active')->whereNull('schools.deleted_at')->where('students.status', 'active')
            ->distinct()->pluck('links.student_id')->map(fn ($id) => (int) $id);
    }

    public function verify(int $school, int $guardian, int $student, int $account, User $actor): int
    {
        return DB::transaction(function () use ($school, $guardian, $student, $account, $actor): int {
            $belongs = DB::table('students')->where(['school_id' => $school, 'id' => $student, 'guardian_id' => $guardian, 'status' => 'active'])
                ->lockForUpdate()->first(['id']);
            abort_unless($belongs, 404);
            if (! User::query()->whereKey($account)->where('is_active', true)->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['user_id' => 'Choose an existing active account.']);
            }

            abort_if($this->links($school)->where('links.student_id', $student)->where('links.guardian_id', $guardian)
                ->whereNull('links.revoked_at')->exists(), 409, 'An active link already exists for this guardian and student. Revoke it before linking again.');
            $time = now();

            $link = DB::table('verified_guardian_account_links')->insertGetId([
                'school_id' => $school, 'guardian_id' => $guardian, 'student_id' => $student, 'user_id' => $account,
                'verified_by_user_id' => $actor->id, 'verified_at' => $time, 'consent_confirmed_at' => $time,
            ]);
            $this->audit->record($actor, $school, 'guardian_link.verified', $link, null, [
                'link_id' => $link, 'guardian_id' => $guardian, 'student_id' => $student, 'user_id' => $account,
                'identity_verified' => true, 'consent_confirmed' => true,
            ]);

            return $link;
        }, 3);
    }

    public function revoke(int $school, int $guardian, int $link, User $actor): void
    {
        DB::transaction(function () use ($school, $guardian, $link, $actor): void {
            $record = $this->links($school)->where('links.guardian_id', $guardian)->where('links.id', $link)->lockForUpdate()->first();
            abort_unless($record, 404);
            abort_if($record->revoked_at !== null, 409, 'This guardian link has already been revoked.');
            $revokedAt = now();
            DB::table('verified_guardian_account_links')->where('school_id', $school)->where('id', $link)
                ->update(['revoked_at' => $revokedAt, 'revoked_by_user_id' => $actor->id]);
            $this->audit->record($actor, $school, 'guardian_link.revoked', $link, [
                'link_id' => $link, 'guardian_id' => $guardian, 'student_id' => (int) $record->student_id,
                'user_id' => (int) $record->user_id, 'verified_at' => $record->verified_at,
            ], ['revoked' => true, 'revoked_at' => $revokedAt->toDateTimeString()]);
        }, 3);
    }

    private function links(int $school): Builder
    {
        return DB::table('verified_guardian_account_links as links')->where('links.school_id', $school);
    }
}
