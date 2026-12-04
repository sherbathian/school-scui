<?php

namespace Tests\Feature;

use App\Models\BranchAuditEntry;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\BranchAuditLog;
use App\Services\GuardianResultAccess;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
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

    public function test_verification_and_revocation_record_only_approved_audit_fields(): void
    {
        [$school, $guardian, $student, $account, $path, $payload] = $this->fixture();
        $admin = $this->actor($school, 'admin');
        $this->actingAs($admin);
        $id = $this->postJson($path, $payload)->assertCreated()->json('data.id');
        $ids = ['link_id' => $id, 'guardian_id' => $guardian, 'student_id' => $student->id, 'user_id' => $account->id];
        $link = DB::table('verified_guardian_account_links')->find($id);

        $verified = BranchAuditEntry::sole();
        $this->assertAuditTarget($verified, $school, $admin, $id, 'guardian_link.verified');
        $this->assertNull($verified->before);
        $this->assertEquals($ids + ['identity_verified' => true, 'consent_confirmed' => true], $verified->after);
        $this->assertSame(true, $verified->after['identity_verified']);
        $this->assertSame(true, $verified->after['consent_confirmed']);

        $this->deleteJson("$path/$id")->assertNoContent();
        $revoked = BranchAuditEntry::where('action', 'guardian_link.revoked')->sole();
        $this->assertAuditTarget($revoked, $school, $admin, $id, 'guardian_link.revoked');
        $this->assertEquals($ids + ['verified_at' => $link->verified_at], $revoked->before);
        $this->assertEquals(['revoked' => true, 'revoked_at' => DB::table('verified_guardian_account_links')->find($id)->revoked_at], $revoked->after);
        $this->assertSame(true, $revoked->after['revoked']);
        $this->assertDatabaseCount('branch_audit_entries', 2);
    }

    public function test_failed_guardian_link_requests_leave_audit_and_link_records_unchanged(): void
    {
        [$school, , , $account, $path, $payload] = $this->fixture();
        [, , $foreign] = $this->fixture();
        $this->actingAs($this->actor($school, 'admin'));
        $unrelated = Student::factory()->create(['school_id' => $school->id]);
        foreach ([$foreign, $unrelated] as $student) {
            $this->postJson($path, array_replace($payload, ['student_id' => $student->id]))->assertNotFound();
        }
        $this->postJson($path, array_replace($payload, ['user_id' => $account->id + 999]))->assertUnprocessable();
        $account->forceFill(['is_active' => false])->save();
        $this->postJson($path, $payload)->assertUnprocessable();
        $this->deleteJson("$path/999")->assertNotFound();
        $this->assertDatabaseCount('branch_audit_entries', 0);
        $this->assertDatabaseCount('verified_guardian_account_links', 0);

        $account->forceFill(['is_active' => true])->save();
        $id = $this->postJson($path, $payload)->assertCreated()->json('data.id');
        $active = (array) DB::table('verified_guardian_account_links')->find($id);
        $this->postJson($path, $payload)->assertConflict();
        $this->assertSame($active, (array) DB::table('verified_guardian_account_links')->find($id));
        $this->assertDatabaseCount('branch_audit_entries', 1);
        $this->deleteJson("$path/$id")->assertNoContent();
        $revoked = (array) DB::table('verified_guardian_account_links')->find($id);
        $this->deleteJson("$path/$id")->assertConflict();
        $this->assertSame($revoked, (array) DB::table('verified_guardian_account_links')->find($id));
        $this->assertDatabaseCount('branch_audit_entries', 2);
        $this->assertDatabaseCount('verified_guardian_account_links', 1);
    }

    public function test_guardian_link_audit_actions_are_filterable_only_in_accessible_branches(): void
    {
        $this->withoutVite();
        [$school, , , , $path, $payload] = $this->fixture();
        $viewer = $this->actor($school, 'admin');
        $viewer->givePermissionTo('audit.view');
        $this->actingAs($viewer);
        $id = $this->postJson($path, $payload)->assertCreated()->json('data.id');
        $this->deleteJson("$path/$id")->assertNoContent();

        foreach (['guardian_link.verified', 'guardian_link.revoked'] as $action) {
            $this->assertContains($action, BranchAuditLog::ACTIONS);
            $this->get("/admin/audit-log?action=$action")->assertInertia(fn (Assert $page) => $page
                ->where('actions', BranchAuditLog::ACTIONS)->has('entries.data', 1)
                ->where('entries.data.0.action', $action)->where('entries.data.0.target_id', (string) $id));
        }

        $otherViewer = $this->actor(School::factory()->create(), 'admin');
        $otherViewer->givePermissionTo('audit.view');
        $this->actingAs($otherViewer)
            ->get('/admin/audit-log?action=guardian_link.verified')
            ->assertInertia(fn (Assert $page) => $page->has('entries.data', 0));
    }

    public function test_link_changes_roll_back_when_the_audit_insert_fails(): void
    {
        [$school, $guardian, $student, $account] = $this->fixture();
        $admin = $this->actor($school, 'admin');
        $access = app(GuardianResultAccess::class);
        $existing = $access->verify($school->id, $guardian, $student->id, $account->id, $admin);
        $another = Student::factory()->create(['school_id' => $school->id, 'guardian_id' => $guardian]);

        // A creating hook simulates a failed audit insert on either database engine.
        $event = 'eloquent.creating: '.BranchAuditEntry::class;
        Event::listen($event, fn () => throw new RuntimeException('Audit insert failed'));
        try {
            foreach ([
                fn () => $access->verify($school->id, $guardian, $another->id, $account->id, $admin),
                fn () => $access->revoke($school->id, $guardian, $existing, $admin),
            ] as $change) {
                try {
                    $change();
                    $this->fail('Expected the audit write to fail.');
                } catch (RuntimeException $error) {
                    $this->assertSame('Audit insert failed', $error->getMessage());
                }
                $this->assertDatabaseCount('verified_guardian_account_links', 1);
                $this->assertDatabaseHas('verified_guardian_account_links', ['id' => $existing, 'revoked_at' => null]);
                $this->assertDatabaseCount('branch_audit_entries', 1);
            }
        } finally {
            Event::forget($event);
        }
    }

    private function assertAuditTarget(BranchAuditEntry $entry, School $school, User $actor, int $id, string $action): void
    {
        $this->assertSame([$school->id, $actor->id, (string) $id, $action],
            [$entry->school_id, $entry->actor_id, $entry->target_id, $entry->action]);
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
