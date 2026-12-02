<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class StartOrganisationTrial
{
    public function start(int $group): void
    {
        $trial = DB::table('plans')->where('slug', 'trial')->value('id');
        $plan = $trial ?? DB::table('plans')->where('is_default', true)->where('is_active', true)->orderBy('id')->value('id');

        if ($plan === null) {
            return;
        }

        $now = now();
        DB::table('school_subscriptions')->insert([
            'school_group_id' => $group, 'plan_id' => $plan, 'starts_at' => $now,
            'status' => $trial === null ? 'active' : 'trial',
            'ends_at' => $trial === null ? null : $now->copy()->addDays(config('subscriptions.trial_days')),
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
