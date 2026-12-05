<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_subscription_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->date('ends_on');
            $table->timestamp('sent_at');
            $table->unsignedInteger('recipient_count');
            $table->timestamps();
            $table->unique(['school_subscription_id', 'kind', 'ends_on'], 'subscription_reminders_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_reminders');
    }
};
