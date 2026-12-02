<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PostedFamilyReceiptController;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\BranchModules;
use App\Services\SchoolWebsiteAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class GracePeriodPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_and_explicit_grace_boundaries_preserve_public_listing_and_records(): void
    {
        [$school, $subscription] = $this->branch();
        $modules = app(BranchModules::class);
        $student = Student::factory()->for($school)->create();
        $this->assertTrue(School::publicDirectory()->whereKey($school)->exists());
        $this->assertTrue($modules->forBranch($school->id)->firstWhere('slug', 'students')['read_only']);

        $this->travelTo(now()->parse('2026-12-15 00:00:00'));
        $this->assertFalse($modules->forBranch($school->id)->firstWhere('slug', 'students')['enabled']);
        $this->assertTrue(School::publicDirectory()->whereKey($school)->exists());
        $this->assertModelExists($student);

        DB::table('school_subscriptions')->where('id', $subscription)->update(['grace_ends_at' => '2026-12-17']);
        $this->assertTrue($modules->forBranch($school->id)->firstWhere('slug', 'students')['read_only']);

        DB::table('school_subscriptions')->where('id', $subscription)->update([
            'status' => 'grace', 'ends_at' => null, 'grace_ends_at' => null,
        ]);
        $this->assertFalse($modules->forBranch($school->id)->firstWhere('slug', 'students')['enabled']);
        $this->assertTrue(School::publicDirectory()->whereKey($school)->exists());
    }

    public function test_attendance_writes_during_grace_with_branch_permission_and_module_checks(): void
    {
        [$school] = $this->branch();
        $student = Student::factory()->for($school)->create();
        $grade = DB::table('grades')->insertGetId(['school_id' => $school->id, 'title' => 'Grade 1']);
        $section = DB::table('sections')->insertGetId(['school_id' => $school->id, 'title' => 'A']);
        DB::table('grade_section')->insert(['school_id' => $school->id, 'grade_id' => $grade, 'section_id' => $section]);
        $enrollment = DB::table('enrollments')->insertGetId([
            'school_id' => $school->id, 'student_id' => $student->id, 'grade_id' => $grade,
            'section_id' => $section, 'academic_year' => '2026-2027', 'enrolled_on' => '2026-11-01',
        ]);
        $url = "/api/schools/{$school->id}/attendance";
        $payload = [
            'grade_id' => $grade, 'section_id' => $section, 'academic_year' => '2026-2027',
            'attendance_date' => '2026-12-02', 'records' => [['enrollment_id' => $enrollment, 'status' => 'present']],
        ];
        $admin = $this->member($school, ['attendance.manage']);
        $this->actingAs($admin)->putJson($url, $payload)->assertOk();
        $this->assertDatabaseHas('attendance_records', ['enrollment_id' => $enrollment, 'status' => 'present']);
        $this->actingAs($this->member($school, role: 'student'))->putJson($url, $payload)->assertForbidden();
        $this->actingAs(User::factory()->create())->putJson($url, $payload)->assertNotFound();
        $this->switchModule($school, 'attendance', false);
        $this->actingAs($admin)->putJson($url, $payload)->assertForbidden()
            ->assertJsonPath('message', 'This module is disabled for the selected branch.');
    }

    public function test_legacy_collections_during_grace_respect_the_finance_freeze(): void
    {
        [$school] = $this->branch();
        $this->productionFinance();
        $this->actingAs($this->member($school, ['fees.manage']));
        $student = Student::factory()->for($school)->create();
        $fee = DB::table('legacy_fee_types')->insertGetId([
            'school_id' => $school->id, 'title' => 'Tuition', 'academic_year' => '2026-2027', 'amount_cents' => 1000,
        ]);
        $invoice = DB::table('fee_invoices')->insertGetId([
            'school_id' => $school->id, 'student_id' => $student->id, 'fee_type_id' => $fee,
            'academic_year' => '2026-2027', 'description' => 'Tuition', 'amount_cents' => 1000,
        ]);
        $paymentUrl = "/api/schools/{$school->id}/fee-invoices/{$invoice}/payments";
        $receiptUrl = "/api/schools/{$school->id}/family-fee-receipts";
        $receipt = ['source_parent_id' => 'F1', 'receipt_number' => 'R1', 'receipt_date' => '2026-12-02', 'received' => 5];

        $this->postJson($paymentUrl, ['amount' => 5])->assertOk();
        $this->postJson($receiptUrl, $receipt)->assertCreated();

        $this->switchModule($school, 'finance', true);
        $this->switchModule($school, 'finance_posting', true);
        $this->postJson($paymentUrl, ['amount' => 5])->assertConflict();
        $this->postJson($receiptUrl, array_replace($receipt, ['receipt_number' => 'R2']))->assertConflict();
        $this->assertDatabaseCount('fee_payments', 1);
        $this->assertDatabaseCount('family_fee_receipts', 1);
    }

    public function test_v4_collections_during_grace_require_receipt_permission_and_an_open_period(): void
    {
        [$school] = $this->branch();
        $this->productionFinance();
        $this->switchModule($school, 'finance', true);
        $this->switchModule($school, 'finance_posting', true);
        $admin = $this->member($school, ['fees.receipt.post', 'fees.receipt.reverse', 'fees.period.manage']);
        $charge = $this->charge($school);
        DB::table('branch_accounting_settings')->insert(['school_id' => $school->id, 'timezone' => 'Asia/Karachi']);
        $url = "/api/schools/{$school->id}/posted-family-receipts";
        $payload = [
            'received_on' => '2026-12-02', 'amount_minor' => 500,
            'allocations' => [['charge_id' => $charge, 'amount_minor' => 500]],
        ];
        $this->actingAs($this->member($school, role: 'student'))->postJson($url, $payload)->assertForbidden();
        $this->actingAs($admin)->postJson($url, $payload, ['Idempotency-Key' => 'grace-post'])->assertUnprocessable();

        DB::table('branch_accounting_periods')->insert([
            'school_id' => $school->id, 'month' => '2026-12', 'starts_on' => '2026-12-01',
            'ends_on' => '2026-12-31', 'open_marker' => 'open',
        ]);
        $this->assertSame(['post', 'reverse', 'periods-read-only'],
            app(PostedFamilyReceiptController::class)->workspaceGrants($admin, $school, app(BranchModules::class)));
        $this->postJson($url, $payload, ['Idempotency-Key' => 'grace-post'])->assertOk();
        $receipt = DB::table('posted_family_receipts')->value('id');
        $this->assertNotNull($receipt);
        $this->postJson("{$url}/{$receipt}/reversal", ['reason' => 'duplicate'], ['Idempotency-Key' => 'grace-reverse'])->assertOk();
        $this->assertDatabaseCount('family_receipt_reversals', 1);
    }

    public function test_other_management_writes_remain_read_only_in_grace(): void
    {
        [$school] = $this->branch();
        $this->productionFinance();
        $this->switchModule($school, 'finance', true);
        $this->switchModule($school, 'finance_posting', true);
        $this->actingAs($this->member($school, ['fees.manage', 'fees.period.manage', 'students.manage', 'staff.manage', 'expenses.manage', 'notices.manage']));
        foreach ([
            ['POST', 'fee-types'], ['POST', 'fee-masters'], ['POST', 'fee-masters/1/assignments'],
            ['POST', 'accounting-periods'], ['POST', 'accounting-periods/1/close'],
            ['POST', 'fee-invoices'], ['DELETE', 'fee-invoices/1'], ['POST', 'legacy-fee-types'],
            ['POST', 'students'], ['POST', 'staff'], ['POST', 'expenses'],
        ] as [$method, $path]) {
            $response = $this->json($method, "/api/schools/{$school->id}/{$path}");
            $response->assertForbidden();
            $this->assertSame('This module is read-only during the subscription grace period.', $response->json('message'), $path);
        }

        $this->withExceptionHandling()->postJson("/api/schools/{$school->id}/notices")->assertForbidden();
        $this->withoutExceptionHandling();
        $this->assertThrows(
            fn () => $this->postJson("/api/schools/{$school->id}/notices"),
            HttpException::class,
            'This module is read-only during the subscription grace period.',
        );
    }

    public function test_website_page_writes_remain_read_only_during_grace(): void
    {
        [$school, $subscription] = $this->branch();
        $website = DB::table('modules')->insertGetId(['slug' => 'website', 'name' => 'Website']);
        DB::table('plan_modules')->insert([
            'plan_id' => DB::table('school_subscriptions')->where('id', $subscription)->value('plan_id'), 'module_id' => $website,
        ]);
        $owner = User::factory()->create(['is_active' => true]);
        DB::table('school_group_user')->insert([
            'school_group_id' => $school->group_id, 'user_id' => $owner->id, 'role' => 'owner', 'is_active' => true,
        ]);
        $this->assertSame([$school->id], app(SchoolWebsiteAccess::class)->branchIds($owner)->values()->all());
        $this->assertThrows(
            fn () => app(BranchModules::class)->assertEnabled($school->id, 'website', writing: true),
            HttpException::class,
            'This module is read-only during the subscription grace period.',
        );

        $page = ['school_id' => $school->id, 'title' => 'Demo page', 'slug' => 'demo'];
        $this->actingAs($owner)->postJson('/api/admin/services/school-pages', $page)
            ->assertForbidden()->assertJsonPath('message', '');
        $theme = DB::table('site_themes')->insertGetId(['name' => 'Demo', 'slug' => 'demo', 'version' => '1']);
        $this->postJson('/api/admin/services/school-site-settings', ['school_id' => $school->id, 'site_theme_id' => $theme])
            ->assertForbidden()->assertJsonPath('message', '');

        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]))
            ->postJson('/api/admin/services/school-pages', $page)->assertCreated();
    }

    private function branch(): array
    {
        $this->travelTo(now()->parse('2026-12-02 10:00:00'));
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo group', 'slug' => 'demo-group']);
        $plan = DB::table('plans')->insertGetId(['name' => 'Demo plan', 'slug' => 'demo-plan']);
        foreach (DB::table('modules')->pluck('id') as $module) {
            DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $module]);
        }
        $school = School::factory()->create([
            'group_id' => $group, 'verified_at' => '2026-11-01', 'published_at' => '2026-11-01',
            'status' => 'active', 'listing_status' => 'published', 'institute_type' => 'school',
        ]);
        $subscription = DB::table('school_subscriptions')->insertGetId([
            'school_group_id' => $group, 'plan_id' => $plan, 'status' => 'active',
            'starts_at' => '2026-11-01', 'ends_at' => '2026-12-01',
        ]);

        return [$school, $subscription];
    }

    private function member(School $school, array $permissions = [], string $role = 'admin'): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $school->users()->attach($user, ['role' => $role, 'is_active' => true]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($school->id);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function switchModule(School $school, string $slug, bool $enabled): void
    {
        DB::table('school_modules')->updateOrInsert([
            'school_id' => $school->id, 'module_id' => DB::table('modules')->where('slug', $slug)->value('id'),
        ], ['is_enabled' => $enabled]);
    }

    private function productionFinance(): void
    {
        $this->app->instance('env', 'production');
        config(['finance_reporting.operational' => [
            'enabled' => true, 'writes_enabled' => true, 'currency' => 'PKR', 'branch_id' => null,
        ]]);
    }

    private function charge(School $school): int
    {
        $student = Student::factory()->for($school)->create();
        $session = DB::table('school_sessions')->insertGetId([
            'school_id' => $school->id, 'title' => '2026-2027', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30',
        ]);
        $group = DB::table('fee_groups')->insertGetId(['school_id' => $school->id, 'title' => 'Tuition']);
        $type = DB::table('fee_types')->insertGetId(['school_id' => $school->id, 'title' => 'Tuition']);
        $master = DB::table('fee_masters')->insertGetId([
            'school_id' => $school->id, 'school_session_id' => $session, 'fee_group_id' => $group, 'fee_type_id' => $type,
            'due_date' => '2026-12-12', 'amount' => 10, 'billing_month' => '2026-12',
        ]);

        return DB::table('student_fee_charges')->insertGetId([
            'school_id' => $school->id, 'school_session_id' => $session, 'fee_master_id' => $master, 'student_id' => $student->id,
            'due_date' => '2026-12-12', 'amount' => 10, 'billing_month' => '2026-12',
        ]);
    }
}
