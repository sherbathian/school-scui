<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\GuardianResultAccess;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GuardianResultAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_link_is_scoped_and_immediately_revocable(): void
    {
        [$school, $guardian, $student, $account, $path, $payload] = $this->fixture();
        $admin = $this->actor($school, 'admin');
        $id = $this->actingAs($admin)->postJson($path, $payload)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('verified_guardian_account_links', ['id' => $id, 'school_id' => $school->id,
            'guardian_id' => $guardian, 'student_id' => $student->id, 'user_id' => $account->id,
            'verified_by_user_id' => $admin->id, 'revoked_at' => null]);
        $access = app(GuardianResultAccess::class);
        $this->assertTrue($access->allows($account, $school->id, $student->id));
        $this->assertFalse($access->allows($account, $school->id, $student->id + 1));
        $this->postJson($path, $payload)->assertConflict();
        $student->update(['guardian_id' => null]);
        $this->assertFalse($access->allows($account, $school->id, $student->id));
        $student->update(['guardian_id' => $guardian]);
        $account->forceFill(['is_active' => false])->save();
        $this->assertFalse($access->allows($account, $school->id, $student->id));
        $account->forceFill(['is_active' => true])->save();
        $this->deleteJson("$path/$id")->assertNoContent();
        $this->assertFalse($access->allows($account, $school->id, $student->id));
        $this->assertDatabaseHas('verified_guardian_account_links', ['id' => $id, 'revoked_by_user_id' => $admin->id]);
        $this->deleteJson("$path/$id")->assertConflict();
        $this->assertDatabaseCount('verified_guardian_account_links', 1);
        $this->postJson($path, $payload)->assertCreated();
        $this->assertDatabaseCount('verified_guardian_account_links', 2);
    }

    public function test_link_requires_both_attestations_a_matching_guardian_and_an_active_account(): void
    {
        [$school, , , $account, $path, $payload] = $this->fixture();
        [, $foreignGuardian, $foreignStudent] = $this->fixture();
        $this->actingAs($this->actor($school, 'admin'));
        foreach (['identity_verified', 'consent_confirmed'] as $field) {
            $this->postJson($path, array_replace($payload, [$field => false]))->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->postJson($path, array_replace($payload, ['student_id' => $foreignStudent->id]))->assertNotFound();
        $this->postJson("/api/schools/{$school->id}/guardians/$foreignGuardian/result-access", $payload)->assertNotFound();
        $unrelated = Student::factory()->create(['school_id' => $school->id]);
        $this->postJson($path, array_replace($payload, ['student_id' => $unrelated->id]))->assertNotFound();
        $account->forceFill(['is_active' => false])->save();
        $this->postJson($path, $payload)->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->assertDatabaseCount('verified_guardian_account_links', 0);
    }

    public function test_direct_requests_require_a_branch_admin_with_guardian_permission_and_enabled_modules(): void
    {
        [$school, , , , $path, $payload] = $this->fixture();
        $this->postJson($path, $payload)->assertUnauthorized();
        $this->deleteJson("$path/1")->assertUnauthorized();
        foreach (['teacher', 'student'] as $role) {
            $this->actingAs($this->actor($school, $role))->postJson($path, $payload)->assertForbidden();
            $this->deleteJson("$path/1")->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['is_active' => true, 'is_super_admin' => true]))
            ->postJson($path, $payload)->assertNotFound();
        $this->actingAs($this->actor(School::factory()->create(), 'admin'))->postJson($path, $payload)->assertNotFound();
        $admin = $this->actor($school, 'admin');
        $this->actingAs($admin);
        $id = $this->postJson($path, $payload)->assertCreated()->json('data.id');
        [, , , , $foreignPath] = $this->fixture();
        $this->deleteJson("$foreignPath/$id")->assertNotFound();
        $role = Role::query()->where('team_id', $school->id)->where('name', 'admin')->firstOrFail();
        $role->revokePermissionTo('guardians.manage');
        $this->postJson($path, $payload)->assertForbidden();
        $this->deleteJson("$path/$id")->assertForbidden();
        $role->givePermissionTo('guardians.manage');
        DB::table('school_modules')->insert(['school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'exams')->value('id')]);
        $this->postJson($path, $payload)->assertForbidden();
        $this->deleteJson("$path/$id")->assertNoContent();
    }

    private function fixture(): array
    {
        $school = School::factory()->create();
        $guardian = DB::table('guardians')->insertGetId(['school_id' => $school->id, 'guardian_name' => 'Synthetic guardian']);
        $student = Student::factory()->create(['school_id' => $school->id, 'guardian_id' => $guardian]);
        $account = User::factory()->create(['is_active' => true]);

        return [$school, $guardian, $student, $account, "/api/schools/{$school->id}/guardians/$guardian/result-access",
            ['student_id' => $student->id, 'user_id' => $account->id, 'identity_verified' => true, 'consent_confirmed' => true]];
    }

    private function actor(School $school, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        app(SchoolRoles::class)->ensureDefaults($school);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());

        return $user;
    }
}
