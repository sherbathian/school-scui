<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ListingClaimVerificationCode;
use App\Notifications\SubscriptionReminder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class SubscriptionRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_reminder_targets_use_karachi_dates_and_send_once_per_owner(): void
    {
        $this->freezeTime();
        Notification::fake();
        $group = $this->group('campus');
        $subscription = $this->subscription($group, '2026-12-10 20:00:00');
        $owner = $this->owner($group);
        $second = $this->owner($group);
        $this->owner($group, 'group_admin');
        $this->owner($group, active: false);
        $this->owner($this->group('other'));

        foreach (['before' => '04', 'due' => '11', 'after' => '18'] as $kind => $day) {
            $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-'.$day])->assertSuccessful();
            $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-'.$day])->assertSuccessful();
            foreach ([$owner, $second] as $recipient) {
                Notification::assertSentTo($recipient, SubscriptionReminder::class, fn ($notice) => $notice->kind === $kind);
            }
            $this->assertDatabaseHas('subscription_reminders', [
                'school_subscription_id' => $subscription, 'kind' => $kind, 'ends_on' => '2026-12-11', 'recipient_count' => 2,
            ]);
        }
        Notification::assertCount(6);

        DB::table('school_subscriptions')->where('id', $subscription)->update(['ends_at' => '2026-12-20 00:00:00']);
        $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-13'])->assertSuccessful();
        $this->assertDatabaseCount('subscription_reminders', 4);
        Notification::assertCount(8);
    }

    public function test_dry_run_and_latest_subscription_eligibility(): void
    {
        Notification::fake();
        $group = $this->group('eligible');
        $this->owner($group);
        $this->subscription($group, '2026-12-11');
        $noOwners = $this->group('no-owners');
        $this->subscription($noOwners, '2026-12-11');
        foreach (['cancelled', 'expired', 'open-ended'] as $status) {
            $excluded = $this->group($status);
            $this->owner($excluded);
            $this->subscription($excluded, '2026-12-11');
            $this->subscription($excluded, $status === 'open-ended' ? null : '2026-12-11', $status === 'open-ended' ? 'active' : $status);
        }

        $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-04', '--dry-run' => true])
            ->expectsOutputToContain("Organisation {$noOwners} has no active owners with email.")
            ->expectsOutputToContain('before: 1')
            ->assertSuccessful();
        Notification::assertNothingSent();
        $this->assertDatabaseCount('subscription_reminders', 0);

        $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-07'])->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_mail_failures_are_isolated_and_only_total_failures_can_retry(): void
    {
        $partialGroup = $this->group('partial');
        $partial = $this->subscription($partialGroup, '2026-12-11');
        $badOwner = $this->owner($partialGroup);
        $goodOwner = $this->owner($partialGroup);
        $failedGroup = $this->group('failed');
        $failed = $this->subscription($failedGroup, '2026-12-11');
        $retryOwner = $this->owner($failedGroup);
        $originalDay = true;
        $delivered = [];
        Notification::shouldReceive('send')->andReturnUsing(function (User $recipient, SubscriptionReminder $notice) use (
            $badOwner, $retryOwner, &$originalDay, &$delivered
        ): void {
            if ($originalDay && in_array($recipient->id, [$badOwner->id, $retryOwner->id], true)) {
                throw new RuntimeException('Delivery failed to '.$recipient->email);
            }
            $delivered[] = $recipient->id;
        });

        $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-04'])
            ->expectsOutput("Mail failed for organisation {$partialGroup}, owner {$badOwner->id}.")
            ->expectsOutput("Mail failed for organisation {$failedGroup}, owner {$retryOwner->id}.")
            ->doesntExpectOutputToContain($badOwner->email)
            ->assertFailed();
        $this->assertSame([$goodOwner->id], $delivered);
        $this->assertDatabaseHas('subscription_reminders', ['school_subscription_id' => $partial, 'recipient_count' => 1]);
        $this->assertDatabaseMissing('subscription_reminders', ['school_subscription_id' => $failed]);

        $originalDay = false;
        $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-06'])->assertSuccessful();
        $this->assertSame([$goodOwner->id, $retryOwner->id], $delivered);
        $this->assertDatabaseHas('subscription_reminders', ['school_subscription_id' => $failed, 'recipient_count' => 1]);
    }

    public function test_first_catch_up_day_and_reminder_schedule(): void
    {
        Notification::fake();
        $group = $this->group('catch-up');
        $this->subscription($group, '2026-12-11', 'trial');
        $owner = $this->owner($group);
        $this->artisan('subscriptions:send-reminders', ['--date' => '2026-12-05'])->assertSuccessful();
        Notification::assertSentToTimes($owner, SubscriptionReminder::class, 1);

        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'subscriptions:send-reminders'));
        $this->assertSame('0 8 * * *', $event->expression);
        $this->assertSame('Asia/Karachi', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_reminder_migration_can_roll_back_and_reapply_on_sqlite(): void
    {
        $previous = DB::getDefaultConnection();
        config(['database.connections.reminder_migration_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('reminder_migration_test');
        try {
            $migration = require database_path('migrations/2026_12_14_000000_create_subscription_reminders.php');
            $migration->up();
            $this->assertTrue(Schema::hasTable('subscription_reminders'));
            $migration->down();
            $this->assertFalse(Schema::hasTable('subscription_reminders'));
            $migration->up();
            $this->assertTrue(Schema::hasTable('subscription_reminders'));
        } finally {
            DB::purge('reminder_migration_test');
            DB::setDefaultConnection($previous);
        }
    }

    public function test_notification_branding_and_admin_link(): void
    {
        config(['app.url' => 'https://taleemfinder.pk', 'mail.from.address' => 'sender@example.test']);
        $user = new User;
        $claim = (new ListingClaimVerificationCode('123456'))->toMail($user);
        $this->assertSame('Verify your TaleemFinder listing claim', $claim->subject);
        $this->assertSame(['Your verification code is 123456.', 'It expires in 10 minutes. If you did not request it, ignore this message.'], $claim->introLines);
        $this->assertStringContainsString('© '.date('Y').' TaleemFinder', (string) $claim->render());
        $this->assertStringContainsString('href="https://taleemfinder.pk"', (string) $claim->render());

        $mail = (new SubscriptionReminder('after', 'Example Campus', '2026-12-11', 7))->toMail($user);
        $this->assertSame('Your Schoolhouse subscription has ended: renew to keep access', $mail->subject);
        $this->assertSame('Your Schoolhouse subscription ends in 7 days', (new SubscriptionReminder('before', 'Example Campus', '2026-12-11', 14))->toMail($user)->subject);
        $this->assertSame('Your Schoolhouse subscription ends today', (new SubscriptionReminder('due', 'Example Campus', '2026-12-11', 14))->toMail($user)->subject);
        $this->assertSame('https://admin.taleemfinder.pk/login', $mail->actionUrl);
        $this->assertStringContainsString('© '.date('Y').' Schoolhouse', (string) $mail->render());
        $this->assertStringContainsString('7 days of grace remaining', (string) $mail->render());
    }

    private function group(string $slug): int
    {
        return DB::table('school_groups')->insertGetId(['name' => $slug, 'slug' => $slug]);
    }

    private function owner(int $group, string $role = 'owner', bool $active = true): User
    {
        $user = User::factory()->create();
        DB::table('school_group_user')->insert([
            'school_group_id' => $group, 'user_id' => $user->id, 'role' => $role, 'is_active' => $active,
        ]);

        return $user;
    }

    private function subscription(int $group, ?string $end, string $status = 'active'): int
    {
        $plan = DB::table('plans')->value('id') ?? DB::table('plans')->insertGetId(['name' => 'Test plan', 'slug' => 'test-plan']);
        return DB::table('school_subscriptions')->insertGetId([
            'school_group_id' => $group, 'plan_id' => $plan, 'starts_at' => '2026-11-01', 'ends_at' => $end, 'status' => $status,
        ]);
    }
}
