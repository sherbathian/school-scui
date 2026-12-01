<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_journal_entries', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('branch_journal_entries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('actor_id');
        });
    }
};
