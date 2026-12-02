<?php

namespace Database\Seeders;

use App\Services\OrganisationStudentLimit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanTierSeeder extends Seeder
{
    public function run(): void
    {
        $moduleIds = DB::table('modules')->where('is_active', true)->where('is_core', false)
            ->whereNotIn('slug', ['finance', 'finance_posting'])->pluck('id');
        $tiers = ['Starter' => 150, 'Growth' => 500, 'Standard' => 1500, 'Custom' => null, 'Trial' => 500];

        DB::transaction(function () use ($tiers, $moduleIds): void {
            $now = now();
            $order = 0;
            foreach ($tiers as $name => $limit) {
                $slug = strtolower($name);
                $created = DB::table('plans')->insertOrIgnore([
                    'name' => $name, 'slug' => $slug, 'sort_order' => ++$order,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                if ($created === 0) {
                    continue;
                }

                $plan = DB::table('plans')->where('slug', $slug)->value('id');
                DB::table('plan_limits')->insert([
                    'plan_id' => $plan, 'limit_key' => OrganisationStudentLimit::KEY, 'limit_value' => $limit,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('plan_modules')->insert($moduleIds->map(fn ($module) => [
                    'plan_id' => $plan, 'module_id' => $module, 'created_at' => $now,
                ])->all());
            }
        });
    }
}
