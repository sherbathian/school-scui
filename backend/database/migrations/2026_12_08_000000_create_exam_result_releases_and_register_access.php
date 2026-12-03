<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_result_releases')) {
            Schema::create('exam_result_releases', function (Blueprint $table): void {
                $table->id();
                foreach (['school_id', 'exam_id', 'grade_id', 'section_id'] as $column) {
                    $table->foreignId($column);
                }
                $table->unsignedSmallInteger('version');
                $table->timestamp('released_at');
                $table->foreignId('released_by_user_id')->constrained('users')->restrictOnDelete();
                $table->timestamp('withdrawn_at')->nullable();
                $table->foreignId('withdrawn_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
                $table->string('withdraw_reason', 500)->nullable();
                $table->char('results_hash', 64);
                $table->json('student_ids');
                $table->unsignedInteger('student_count');
                $table->unsignedInteger('subject_count');
                $table->json('scale');
                $table->timestamps();
                $table->unique(['exam_id', 'grade_id', 'section_id', 'version'], 'exam_release_section_version_unique');
                $table->foreign(['school_id', 'exam_id'])->references(['school_id', 'id'])->on('exams')->restrictOnDelete();
                $table->foreign(['school_id', 'grade_id', 'section_id'])->references(['school_id', 'grade_id', 'section_id'])->on('grade_section')->restrictOnDelete();
            });
        }
        $permission = ['name' => 'exam_results.release', 'guard_name' => 'web'];
        DB::table('permissions')->insertOrIgnore($permission);
        $id = DB::table('permissions')->where($permission)->value('id');
        DB::table('roles')->whereNotNull('team_id')->where('guard_name', 'web')->whereIn('name', ['admin', 'school_admin'])
            ->select('id')->chunkById(500, fn ($roles) => DB::table('role_has_permissions')->insertOrIgnore(
                $roles->map(fn ($role) => ['role_id' => $role->id, 'permission_id' => $id])->all()
            ));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_result_releases');
        DB::table('permissions')->where(['name' => 'exam_results.release', 'guard_name' => 'web'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
