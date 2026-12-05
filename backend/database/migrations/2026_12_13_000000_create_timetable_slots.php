<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_periods', fn (Blueprint $table) => $table->unique(['school_id', 'id'], 'timetable_period_branch_unique'));
        Schema::create('timetable_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_session_id');
            $table->foreignId('grade_id');
            $table->foreignId('section_id');
            $table->foreignId('subject_id');
            $table->unsignedSmallInteger('day');
            $table->foreignId('timetable_period_id');
            $table->timestamps();
            $table->unique(['school_id', 'school_session_id', 'grade_id', 'section_id', 'day', 'timetable_period_id'], 'timetable_slot_cell_unique');
            $table->foreign(['school_id', 'school_session_id'], 'timetable_slot_session_fk')
                ->references(['school_id', 'id'])->on('school_sessions')->restrictOnDelete();
            $table->foreign(['school_id', 'grade_id', 'section_id'], 'timetable_slot_class_fk')
                ->references(['school_id', 'grade_id', 'section_id'])->on('grade_section')->restrictOnDelete();
            $table->foreign(['school_id', 'grade_id', 'subject_id'], 'timetable_slot_subject_fk')
                ->references(['school_id', 'grade_id', 'subject_id'])->on('grade_subject')->restrictOnDelete();
            $table->foreign(['school_id', 'timetable_period_id'], 'timetable_slot_period_fk')
                ->references(['school_id', 'id'])->on('timetable_periods')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_slots');
        Schema::table('timetable_periods', fn (Blueprint $table) => $table->dropUnique('timetable_period_branch_unique'));
    }
};
