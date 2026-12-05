<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionReminder extends Notification
{
    public function __construct(
        public readonly string $kind,
        private readonly string $organisation,
        private readonly string $endsOn,
        private readonly int $graceDaysRemaining,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appUrl = config('app.url');
        $productionPortal = in_array(parse_url($appUrl, PHP_URL_HOST), ['taleemfinder.pk', 'admin.taleemfinder.pk'], true);
        $adminUrl = $productionPortal
            ? preg_replace('/^http:/', 'https:', route('management.admin.login'))
            : rtrim($appUrl, '/').'/admin/login';
        $mail = (new MailMessage)
            ->subject(match ($this->kind) {
                'before' => 'Your Schoolhouse subscription ends in 7 days',
                'due' => 'Your Schoolhouse subscription ends today',
                'after' => 'Your Schoolhouse subscription has ended: renew to keep access',
            })
            ->markdown('vendor.mail.branded-notification', ['brand' => 'Schoolhouse', 'brandUrl' => $adminUrl, 'organisation' => $this->organisation])
            ->greeting('Hello,')
            ->line("Subscription end date: {$this->endsOn}.")
            ->line(sprintf('During the %d-day grace period, attendance and fee receipts still work. Other paid modules are read-only. After grace, paid modules switch off. Your data is retained.', config('subscriptions.grace_days')))
            ->action('Sign in to Schoolhouse', $adminUrl);

        if ($this->kind !== 'before') {
            $mail->line("There are {$this->graceDaysRemaining} days of grace remaining.");
        }
        $from = config('mail.from.address');
        if ($from) {
            $mail->replyTo($from);
        }

        return $mail->line('To renew, reply to this email.');
    }
}
