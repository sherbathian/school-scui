<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->unsignedBigInteger('period_id');
            $table->date('posted_on');
            $table->string('source_key', 120);
            $table->char('payload_hash', 64);
            $table->dateTime('recorded_at_utc');
            $table->unique(['school_id', 'source_key']);
            $table->index(['school_id', 'posted_on']);
            $table->foreign(['school_id', 'period_id'], 'branch_journal_period_fk')
                ->references(['school_id', 'id'])->on('branch_accounting_periods')->restrictOnDelete();
        });

        Schema::create('branch_journal_lines', function (Blueprint $table): void {
            $table->foreignId('entry_id')->constrained('branch_journal_entries')->restrictOnDelete();
            $table->string('account', 40);
            $table->bigInteger('amount_minor');
            $table->primary(['entry_id', 'account']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_journal_lines');
        Schema::dropIfExists('branch_journal_entries');
    }
};
