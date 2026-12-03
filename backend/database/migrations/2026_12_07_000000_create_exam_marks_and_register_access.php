<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const GRANTS = [
        'exam_marks.view' => ['admin', 'school_admin', 'owner', 'group_admin', 'teacher'],
        'exam_marks.manage' => ['admin', 'school_admin'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('exam_marks')) {
            if (! Schema::hasIndex('exam_subjects', 'exam_subjects_school_id_id_unique')) {
                Schema::table('exam_subjects', fn (Blueprint $table) => $table->unique(['school_id', 'id']));
            }
            Schema::create('exam_marks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id');
                $table->foreignId('exam_subject_id');
                $table->foreignId('student_id');
                $table->foreignId('enrollment_id');
                $table->decimal('marks', 6, 2)->nullable();
                $table->boolean('is_absent')->default(false);
                $table->foreignId('marked_by_user_id')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['exam_subject_id', 'student_id']);
                $table->foreign(['school_id', 'exam_subject_id'])->references(['school_id', 'id'])->on('exam_subjects')->restrictOnDelete();
                $table->foreign(['school_id', 'enrollment_id'])->references(['school_id', 'id'])->on('enrollments')->restrictOnDelete();
                $table->foreign(['school_id', 'student_id'])->references(['school_id', 'id'])->on('students')->restrictOnDelete();
            });
        }

        foreach (self::GRANTS as $name => $roles) {
            $permission = ['name' => $name, 'guard_name' => 'web'];
            DB::table('permissions')->insertOrIgnore($permission);
            $id = DB::table('permissions')->where($permission)->value('id');
            DB::table('roles')->whereNotNull('team_id')->where('guard_name', 'web')->whereIn('name', $roles)
                ->select('id')->chunkById(500, fn ($rows) => DB::table('role_has_permissions')->insertOrIgnore(
                    $rows->map(fn ($role) => ['role_id' => $role->id, 'permission_id' => $id])->all()
                ));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_marks');
        Schema::table('exam_subjects', fn (Blueprint $table) => $table->dropUnique(['school_id', 'id']));
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', array_keys(self::GRANTS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
