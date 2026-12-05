<?php

namespace App\Console\Commands;

use App\Models\SubscriptionReminder as ReminderRecord;
use App\Models\User;
use App\Notifications\SubscriptionReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendSubscriptionReminders extends Command
{
    protected $signature = 'subscriptions:send-reminders {--dry-run} {--date= : Local date in YYYY-MM-DD}';

    protected $description = 'Send subscription reminders to organisation owners';

    private const OFFSETS = ['before' => -7, 'due' => 0, 'after' => 7];

    public function handle(): int
    {
        $timezone = config('subscriptions.reminder_timezone');
        $date = $this->option('date');
        if ($date !== null && ! CarbonImmutable::canBeCreatedFromFormat($date, 'Y-m-d')) {
            $this->error('Use a valid date in YYYY-MM-DD format.');

            return self::INVALID;
        }
        $today = $date === null ? CarbonImmutable::today($timezone) : CarbonImmutable::parse($date, $timezone)->startOfDay();
        if ($date !== null && $today->toDateString() !== $date) {
            $this->error('Use a valid date in YYYY-MM-DD format.');

            return self::INVALID;
        }

        if ($this->option('dry-run')) {
            return $this->process($today, true);
        }

        $lock = Cache::lock('subscriptions:send-reminders', 3600);
        if (! $lock->get()) {
            $this->warn('A subscription reminder run is already active.');

            return self::FAILURE;
        }

        try {
            return $this->process($today, false);
        } finally {
            $lock->release();
        }
    }

    private function process(CarbonImmutable $today, bool $dryRun): int
    {
        $counts = array_fill_keys(array_keys(self::OFFSETS), 0);
        $failed = false;
        $ranked = DB::table('school_subscriptions')->select('school_subscriptions.*')
            ->selectRaw('row_number() over (partition by school_group_id order by starts_at desc, id desc) as position_in_group');

        $subscriptions = DB::query()->fromSub($ranked, 'subscription')
            ->join('school_groups', 'school_groups.id', '=', 'subscription.school_group_id')
            ->where('position_in_group', 1)->where('school_groups.status', 'active')
            ->whereIn('subscription.status', ['trial', 'active', 'grace'])->whereNotNull('ends_at')
            ->select('subscription.*', 'school_groups.name as organisation_name')->orderBy('subscription.id')->cursor();

        foreach ($subscriptions as $subscription) {
            $end = CarbonImmutable::parse($subscription->ends_at, config('app.timezone'))->setTimezone($today->timezone);
            foreach (self::OFFSETS as $kind => $offset) {
                $target = $end->startOfDay()->addDays($offset);
                if ($today->lt($target) || $today->gt($target->addDays(2))) {
                    continue;
                }

                $key = ['school_subscription_id' => $subscription->id, 'kind' => $kind, 'ends_on' => $end->toDateString()];
                try {
                    if (ReminderRecord::where($key)->exists()) {
                        continue;
                    }
                    $owners = User::query()->join('school_group_user', 'users.id', '=', 'school_group_user.user_id')
                        ->where('school_group_id', $subscription->school_group_id)->where('role', 'owner')
                        ->where('school_group_user.is_active', true)->where('users.is_active', true)
                        ->whereNotNull('users.email')->whereRaw("trim(users.email) <> ''")->get(['users.id', 'users.email']);
                    if ($owners->isEmpty()) {
                        $this->warn("Organisation {$subscription->school_group_id} has no active owners with email.");
                        continue;
                    }
                    if ($dryRun) {
                        $counts[$kind] += $owners->count();
                        continue;
                    }

                    $graceEnd = $subscription->grace_ends_at
                        ? CarbonImmutable::parse($subscription->grace_ends_at, config('app.timezone'))->setTimezone($today->timezone)
                        : $end->addDays(config('subscriptions.grace_days'));
                    $days = max(0, (int) $today->diffInDays($graceEnd->startOfDay()));
                    $sent = 0;
                    foreach ($owners as $owner) {
                        try {
                            $owner->notify(new SubscriptionReminder($kind, $subscription->organisation_name, $end->toDateString(), $days));
                            $sent++;
                        } catch (Throwable) {
                            $failed = true;
                            $this->error("Mail failed for organisation {$subscription->school_group_id}, owner {$owner->id}.");
                        }
                    }
                    $counts[$kind] += $sent;
                    if ($sent > 0) {
                        ReminderRecord::create($key + ['sent_at' => now(), 'recipient_count' => $sent]);
                    }
                } catch (Throwable) {
                    $failed = true;
                    $this->error("Reminder processing failed for subscription {$subscription->id}.");
                }
            }
        }

        foreach ($counts as $kind => $count) {
            $this->line("{$kind}: {$count}");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
