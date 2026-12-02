<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const GRANTS = [
        'exams.view' => ['admin', 'school_admin', 'owner', 'group_admin', 'teacher'],
        'exams.manage' => ['admin', 'school_admin'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('exams')) {
            Schema::create('exams', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->restrictOnDelete();
                $table->foreignId('school_session_id');
                $table->string('name', 120);
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['school_id', 'id']);
                $table->unique(['school_id', 'school_session_id', 'name'], 'exams_school_session_name_unique');
                $table->foreign(['school_id', 'school_session_id'], 'exams_school_session_fk')
                    ->references(['school_id', 'id'])->on('school_sessions')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('exam_subjects')) {
            Schema::create('exam_subjects', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id');
                $table->foreignId('exam_id');
                $table->foreignId('grade_id');
                $table->foreignId('subject_id');
                $table->unsignedSmallInteger('max_marks');
                $table->unique(['exam_id', 'grade_id', 'subject_id'], 'exam_subjects_exam_grade_subject_unique');
                $table->foreign(['school_id', 'exam_id'], 'exam_subjects_school_exam_fk')
                    ->references(['school_id', 'id'])->on('exams')->cascadeOnDelete();
                $table->foreign(['school_id', 'grade_id', 'subject_id'], 'exam_subjects_grade_link_fk')
                    ->references(['school_id', 'grade_id', 'subject_id'])->on('grade_subject')->restrictOnDelete();
            });
        }

        DB::table('modules')->insertOrIgnore([
            'slug' => 'exams', 'name' => 'Exams', 'module_group' => 'management',
            'sort_order' => 15, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $module = DB::table('modules')->where('slug', 'exams')->value('id');
        $academics = DB::table('modules')->where('slug', 'academics')->value('id');
        if ($academics !== null) {
            DB::table('module_dependencies')->insertOrIgnore(['module_id' => $module, 'requires_module_id' => $academics]);
        }
        $tiers = DB::table('plans')->whereIn('slug', ['starter', 'growth', 'standard', 'custom', 'trial'])->pluck('id');
        DB::table('plan_modules')->insertOrIgnore($tiers->map(fn ($plan) => [
            'plan_id' => $plan, 'module_id' => $module, 'created_at' => now(),
        ])->all());

        foreach (self::GRANTS as $name => $roles) {
            $permission = ['name' => $name, 'guard_name' => 'web'];
            DB::table('permissions')->insertOrIgnore($permission);
            $id = DB::table('permissions')->where($permission)->value('id');
            DB::table('roles')->whereNotNull('team_id')->where('guard_name', 'web')->whereIn('name', $roles)
                ->select('id')->chunkById(500, function ($roles) use ($id): void {
                    DB::table('role_has_permissions')->insertOrIgnore($roles->map(fn ($role) => [
                        'role_id' => $role->id, 'permission_id' => $id,
                    ])->all());
                });
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', array_keys(self::GRANTS))->delete();
        DB::table('modules')->where('slug', 'exams')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
