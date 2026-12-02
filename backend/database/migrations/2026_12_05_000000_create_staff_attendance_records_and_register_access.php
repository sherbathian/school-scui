<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const GRANTS = [
        'staff_attendance.view' => ['admin', 'school_admin', 'owner', 'group_admin'],
        'staff_attendance.manage' => ['admin', 'school_admin'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('staff_attendance_records')) {
            Schema::create('staff_attendance_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->restrictOnDelete();
                $table->foreignId('staff_id');
                $table->date('attendance_date');
                $table->enum('status', ['present', 'absent', 'late', 'leave']);
                $table->string('note', 200)->nullable();
                $table->foreignId('marked_by_user_id')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['school_id', 'staff_id', 'attendance_date'], 'staff_attendance_member_date_unique');
                $table->index(['school_id', 'attendance_date']);
                $table->foreign(['school_id', 'staff_id'])->references(['school_id', 'id'])->on('staff')->restrictOnDelete();
            });
        }

        foreach (self::GRANTS as $name => $roles) {
            $attributes = ['name' => $name, 'guard_name' => 'web'];
            DB::table('permissions')->insertOrIgnore($attributes);
            $permission = DB::table('permissions')->where($attributes)->value('id');
            DB::table('roles')->whereNotNull('team_id')->where('guard_name', 'web')->whereIn('name', $roles)
                ->select('id')->chunkById(500, function ($roles) use ($permission): void {
                    DB::table('role_has_permissions')->insertOrIgnore($roles->map(fn ($role) => [
                        'role_id' => $role->id, 'permission_id' => $permission,
                    ])->all());
                });
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendance_records');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', array_keys(self::GRANTS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
