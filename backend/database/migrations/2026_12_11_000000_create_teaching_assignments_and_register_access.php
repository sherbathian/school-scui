<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const GRANTS = [
        'teaching.view' => ['admin', 'school_admin', 'owner', 'group_admin'],
        'teaching.manage' => ['admin', 'school_admin'],
    ];

    public function up(): void
    {
        foreach (['teaching_assignments' => true, 'class_teacher_assignments' => false] as $name => $subject) {
            if (Schema::hasTable($name)) {
                continue;
            }
            Schema::create($name, function (Blueprint $table) use ($subject): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->restrictOnDelete();
                $table->foreignId('school_session_id');
                $table->foreignId('grade_id');
                $table->foreignId('section_id');
                $table->foreignId('staff_id');
                $unit = ['school_id', 'school_session_id', 'grade_id', 'section_id'];
                if ($subject) {
                    $table->foreignId('subject_id');
                    $unit[] = 'subject_id';
                    $table->foreign(['school_id', 'grade_id', 'subject_id'], 'teaching_subject_fk')
                        ->references(['school_id', 'grade_id', 'subject_id'])->on('grade_subject')->restrictOnDelete();
                }
                $prefix = $subject ? 'teaching' : 'class_teacher';
                $table->unique($unit, "{$prefix}_unit_unique");
                $table->index(['school_id', 'staff_id', 'school_session_id'], "{$prefix}_staff_session_index");
                $table->foreign(['school_id', 'school_session_id'], "{$prefix}_session_fk")
                    ->references(['school_id', 'id'])->on('school_sessions')->restrictOnDelete();
                $table->foreign(['school_id', 'grade_id', 'section_id'], "{$prefix}_section_fk")
                    ->references(['school_id', 'grade_id', 'section_id'])->on('grade_section')->restrictOnDelete();
                $table->foreign(['school_id', 'staff_id'], "{$prefix}_staff_fk")
                    ->references(['school_id', 'id'])->on('staff')->restrictOnDelete();
                $table->timestamps();
            });
        }

        foreach (self::GRANTS as $name => $roles) {
            $permission = ['name' => $name, 'guard_name' => 'web'];
            DB::table('permissions')->insertOrIgnore($permission);
            $id = DB::table('permissions')->where($permission)->value('id');
            DB::table('roles')->whereNotNull('team_id')->where('guard_name', 'web')->whereIn('name', $roles)
                ->select('id')->chunkById(500, fn ($roles) => DB::table('role_has_permissions')->insertOrIgnore(
                    $roles->map(fn ($role) => ['role_id' => $role->id, 'permission_id' => $id])->all()
                ));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('class_teacher_assignments');
        Schema::dropIfExists('teaching_assignments');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', array_keys(self::GRANTS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
