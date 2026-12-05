<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const GRANTS = [
        'timetable.view' => ['admin', 'school_admin', 'owner', 'group_admin'],
        'timetable.manage' => ['admin', 'school_admin'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('timetable_settings')) {
            Schema::create('timetable_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->unique()->constrained()->restrictOnDelete();
                $table->json('school_days');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('timetable_periods')) {
            Schema::create('timetable_periods', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->restrictOnDelete();
                $table->unsignedSmallInteger('position');
                $table->string('name', 40);
                $table->time('starts_at');
                $table->time('ends_at');
                $table->boolean('is_break');
                $table->timestamps();
                $table->unique(['school_id', 'position']);
                $table->unique(['school_id', 'name']);
            });
        }

        DB::table('modules')->insertOrIgnore([
            'slug' => 'timetable', 'name' => 'Timetable', 'module_group' => 'management',
            'sort_order' => 16, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $module = DB::table('modules')->where('slug', 'timetable')->value('id');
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
        Schema::dropIfExists('timetable_periods');
        Schema::dropIfExists('timetable_settings');
        DB::table('permissions')->where('guard_name', 'web')->whereIn('name', array_keys(self::GRANTS))->delete();
        DB::table('modules')->where('slug', 'timetable')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
