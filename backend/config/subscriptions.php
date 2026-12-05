<?php

return [
    'reminder_timezone' => 'Asia/Karachi',
    'trial_days' => (int) env('SUBSCRIPTION_TRIAL_DAYS', 30),
    'grace_days' => (int) env('SUBSCRIPTION_GRACE_DAYS', 14),
];
