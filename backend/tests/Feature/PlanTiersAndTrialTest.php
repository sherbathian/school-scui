<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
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
