<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const GRANTS = [
        'certificates.view' => ['admin', 'school_admin', 'owner', 'group_admin'],
        'certificates.manage' => ['admin', 'school_admin'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('certificate_settings')) {
            Schema::create('certificate_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->unique()->constrained()->restrictOnDelete();
                $table->string('signatory_name', 120)->nullable();
                $table->string('signatory_title', 60)->default('Principal');
                $table->string('registration_line', 150)->nullable();
                $table->string('serial_prefix', 10)->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('certificate_sequences')) {
            Schema::create('certificate_sequences', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->restrictOnDelete();
                $table->string('type', 12);
                $table->unsignedSmallInteger('year');
                $table->unsignedBigInteger('last_number')->default(0);
                $table->timestamps();
                $table->unique(['school_id', 'type', 'year']);
            });
        }
        if (! Schema::hasTable('certificates')) {
            Schema::create('certificates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->restrictOnDelete();
                $table->foreignId('student_id');
                $table->string('type', 12);
                $table->string('serial', 64);
                $table->string('verification_code', 11)->unique();
                $table->date('issued_on');
                $table->json('payload');
                $table->foreignId('issued_by_user_id')->constrained('users')->restrictOnDelete();
                $table->timestamp('issued_at');
                $table->unsignedInteger('print_count')->default(0);
                $table->timestamp('last_printed_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
                $table->string('revoke_reason', 500)->nullable();
                $table->timestamps();
                $table->unique(['school_id', 'serial']);
                $table->foreign(['school_id', 'student_id'], 'certificates_branch_student_fk')
                    ->references(['school_id', 'id'])->on('students')->restrictOnDelete();
            });
        }

        DB::table('modules')->insertOrIgnore([
            'slug' => 'certificates', 'name' => 'Certificates', 'module_group' => 'management',
            'sort_order' => 18, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $module = DB::table('modules')->where('slug', 'certificates')->value('id');
        $students = DB::table('modules')->where('slug', 'students')->value('id');
        if ($students !== null) {
            DB::table('module_dependencies')->insertOrIgnore(['module_id' => $module, 'requires_module_id' => $students]);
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
        Schema::dropIfExists('certificate_sequences');
        Schema::dropIfExists('certificate_settings');
        Schema::dropIfExists('certificates');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', array_keys(self::GRANTS))->delete();
        DB::table('modules')->where('slug', 'certificates')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
