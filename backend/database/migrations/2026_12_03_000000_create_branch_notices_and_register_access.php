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
        if (! Schema::hasTable('branch_notices')) {
            Schema::create('branch_notices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
                $table->string('title', 150);
                $table->text('body');
                $table->string('status', 16)->default('draft');
                $table->date('expires_at')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'status', 'expires_at']);
            });
        }

        DB::table('modules')->insertOrIgnore([
            'slug' => 'notices', 'name' => 'Notices', 'module_group' => 'management', 'is_core' => false,
            'sort_order' => 11, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $admins = ['admin', 'school_admin', 'owner', 'group_admin'];
        foreach (['notices.manage' => $admins, 'notices.view' => [...$admins, 'teacher', 'account', 'accountant', 'group_accountant']] as $name => $roles) {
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
        Schema::dropIfExists('branch_notices');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', ['notices.view', 'notices.manage'])->delete();
        DB::table('modules')->where('slug', 'notices')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
