<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Services\BranchModules;
use App\Services\OrganisationStudentLimit;
use App\Services\SchoolOrganisations;
use Database\Seeders\PlanTierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlanTiersAndTrialTest extends TestCase
{
    use RefreshDatabase;

    private const TIERS = ['starter' => 150, 'growth' => 500, 'standard' => 1500, 'custom' => null, 'trial' => 500];

    public function test_seeding_creates_the_five_tiers_and_is_idempotent(): void
    {
        DB::table('modules')->insert(['slug' => 'inactive-demo', 'name' => 'Inactive', 'is_active' => false]);
        $this->seed(PlanTierSeeder::class);
        $this->seed(PlanTierSeeder::class);

        $plans = DB::table('plans')->whereIn('slug', array_keys(self::TIERS))->orderBy('sort_order')->get();
        $this->assertSame(array_keys(self::TIERS), $plans->pluck('slug')->all());
        foreach ($plans as $plan) {
            $this->assertSame(ucfirst($plan->slug), $plan->name);
            $this->assertSame(0.0, (float) $plan->price_monthly);
            $this->assertFalse((bool) $plan->is_default);
            $this->assertDatabaseHas('plan_limits', [
                'plan_id' => $plan->id, 'limit_key' => OrganisationStudentLimit::KEY, 'limit_value' => self::TIERS[$plan->slug],
            ]);
            $this->assertSame($this->moduleIds(), DB::table('plan_modules')->where('plan_id', $plan->id)
                ->orderBy('module_id')->pluck('module_id')->all());
        }
    }

    public function test_reseeding_preserves_admin_edits_and_existing_subscriptions(): void
    {
        $this->seed(PlanTierSeeder::class);
        $plan = DB::table('plans')->where('slug', 'growth')->value('id');
        DB::table('plans')->where('id', $plan)->update(['name' => 'Edited Growth', 'is_default' => true]);
        DB::table('plan_limits')->where('plan_id', $plan)->update(['limit_value' => 42]);
        DB::table('plan_modules')->where('plan_id', $plan)->delete();
        [$school, $subscription] = $this->existingOrganisation($plan);

        $this->seed(PlanTierSeeder::class);
        $this->assertDatabaseHas('plans', ['id' => $plan, 'name' => 'Edited Growth', 'is_default' => true]);
        $this->assertDatabaseHas('plan_limits', ['plan_id' => $plan, 'limit_value' => 42]);
        $this->assertDatabaseMissing('plan_modules', ['plan_id' => $plan]);
        $this->assertSame($school->group_id, app(SchoolOrganisations::class)->ensureFor($school));
        $this->assertEquals([$subscription], DB::table('school_subscriptions')->where('school_group_id', $school->group_id)->get()->all());
    }

    public function test_verified_provisioning_starts_a_configured_trial_and_r33_handles_its_lifecycle(): void
    {
        $this->travelTo(now()->parse('2026-12-03 12:00:00'));
        $starts = now();
        $this->assertSame(30, config('subscriptions.trial_days'));
        config(['subscriptions.trial_days' => 9]);
        $this->seed(PlanTierSeeder::class);
        $school = $this->school();
        $student = Student::factory()->for($school)->create();

        $this->assertTrue(School::publicDirectory()->whereKey($school)->exists());
        $group = app(SchoolOrganisations::class)->ensureFor($school);
        $trial = DB::table('plans')->where('slug', 'trial')->value('id');
        $ends = $starts->copy()->addDays(9);
        $this->assertDatabaseHas('school_subscriptions', [
            'school_group_id' => $group, 'plan_id' => $trial, 'status' => 'trial',
            'starts_at' => $starts->toDateTimeString(), 'ends_at' => $ends->toDateTimeString(), 'grace_ends_at' => null,
        ]);
        $modules = app(BranchModules::class);
        $catalogue = $modules->forBranch($school->id);
        $this->assertSame([], array_diff($this->moduleIds(), $catalogue->where('entitled', true)->pluck('id')->all()));
        $this->assertFalse($catalogue->firstWhere('slug', 'finance')['enabled']);
        $this->assertTrue($catalogue->firstWhere('slug', 'students')['enabled']);
        $this->assertFalse($catalogue->firstWhere('slug', 'students')['read_only']);
        $this->assertTrue(School::publicDirectory()->whereKey($school)->exists());

        $this->travelTo($ends);
        $this->assertTrue($modules->forBranch($school->id)->firstWhere('slug', 'students')['read_only']);
        $this->assertTrue(School::publicDirectory()->whereKey($school)->exists());
        $this->travelTo($ends->copy()->addDays(14)->subSecond());
        $this->assertTrue($modules->forBranch($school->id)->firstWhere('slug', 'students')['enabled']);
        $this->travelTo($ends->copy()->addDays(14));
        $this->assertFalse($modules->forBranch($school->id)->firstWhere('slug', 'students')['enabled']);
        $this->assertTrue(School::publicDirectory()->whereKey($school)->exists());
        $this->assertModelExists($student);
        $this->assertModelExists($school);
    }

    public function test_unverified_provisioning_does_not_start_a_subscription(): void
    {
        $this->seed(PlanTierSeeder::class);
        $school = $this->school(['verified_at' => null]);
        $group = app(SchoolOrganisations::class)->ensureFor($school);
        $this->assertDatabaseMissing('school_subscriptions', ['school_group_id' => $group]);
    }

    public function test_provisioning_without_a_trial_plan_retains_the_open_ended_default(): void
    {
        $plan = DB::table('plans')->insertGetId(['name' => 'Demo', 'slug' => 'demo', 'is_default' => true]);
        $group = app(SchoolOrganisations::class)->ensureFor($this->school());
        $this->assertDatabaseHas('school_subscriptions', [
            'school_group_id' => $group, 'plan_id' => $plan, 'status' => 'active', 'ends_at' => null,
        ]);
    }

    public function test_r4_enforces_tier_caps_and_prefers_an_explicit_subscription_override(): void
    {
        $this->seed(PlanTierSeeder::class);
        $students = Student::factory()->count(1500)->raw(['school_id' => 1, 'status' => 'active']);
        foreach (self::TIERS as $slug => $limit) {
            [$school, $subscription] = $this->existingOrganisation(DB::table('plans')->where('slug', $slug)->value('id'));
            $rows = array_map(fn (array $row) => array_replace($row, ['school_id' => $school->id]), array_slice($students, 0, $limit ?? 1500));
            $last = array_pop($rows);
            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('students')->insert($chunk);
            }
            $check = app(OrganisationStudentLimit::class);
            $check->assertSeatAvailable($school->group_id);
            DB::table('students')->insert($last);
            if ($limit !== null) {
                $this->assertThrows(fn () => $check->assertSeatAvailable($school->group_id), ValidationException::class,
                    "This organisation has reached its plan limit of {$limit} active students.");
            } else {
                $check->assertSeatAvailable($school->group_id);
            }
            $override = DB::table('subscription_limits')->insertGetId([
                'school_subscription_id' => $subscription->id, 'limit_key' => OrganisationStudentLimit::KEY,
                'limit_value' => 1,
            ]);
            $this->assertThrows(fn () => $check->assertSeatAvailable($school->group_id), ValidationException::class,
                'This organisation has reached its plan limit of 1 active students.');
            DB::table('subscription_limits')->where('id', $override)->update(['limit_value' => null]);
            $check->assertSeatAvailable($school->group_id);
        }
    }

    private function moduleIds(): array
    {
        return DB::table('modules')->where('is_active', true)->where('is_core', false)
            ->whereNotIn('slug', ['finance', 'finance_posting'])->orderBy('id')->pluck('id')->all();
    }

    private function school(array $attributes = []): School
    {
        return School::factory()->create($attributes + [
            'verified_at' => now(), 'listing_status' => 'published', 'status' => 'active', 'institute_type' => 'school',
        ]);
    }

    private function existingOrganisation(int $plan): array
    {
        $school = $this->school();
        $group = DB::table('school_groups')->insertGetId(['name' => $school->name, 'slug' => 'demo-'.$school->id]);
        $school->forceFill(['group_id' => $group, 'is_main_branch' => true])->save();
        $id = DB::table('school_subscriptions')->insertGetId([
            'school_group_id' => $group, 'plan_id' => $plan, 'starts_at' => now()->subDay(),
        ]);

        return [$school, DB::table('school_subscriptions')->find($id)];
    }
}
