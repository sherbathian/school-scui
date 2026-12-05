<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionReminder extends Model
{
    protected $fillable = ['school_subscription_id', 'kind', 'ends_on', 'sent_at', 'recipient_count'];
}
