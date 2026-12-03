<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verified_guardian_account_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('guardian_id');
            $table->foreignId('student_id');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('verified_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at');
            $table->timestamp('consent_confirmed_at');
            $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->index(['school_id', 'student_id', 'revoked_at'], 'guardian_results_student_active');
            $table->index(['user_id', 'school_id', 'revoked_at'], 'guardian_results_account_active');
            $table->foreign(['school_id', 'guardian_id'], 'guardian_results_branch_guardian')
                ->references(['school_id', 'id'])->on('guardians')->restrictOnDelete();
            $table->foreign(['school_id', 'student_id'], 'guardian_results_branch_student')
                ->references(['school_id', 'id'])->on('students')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verified_guardian_account_links');
    }
};
