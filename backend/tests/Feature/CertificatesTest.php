<?php

namespace Tests\Feature;

use App\Models\School;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CertificatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_certificate_migration_is_reversible_and_registers_only_approved_roles_and_tiers(): void
    {
        $this->assertTrue(Schema::hasTable('certificates'));
        $school = School::factory()->create();
        app(SchoolRoles::class)->ensureDefaults($school);

        $tiers = ['custom', 'growth', 'standard', 'starter', 'trial'];
        foreach ([...$tiers, 'certificate-other'] as $slug) {
            DB::table('plans')->insertOrIgnore(['slug' => $slug, 'name' => $slug]);
        }
        $migration = require database_path('migrations/2026_12_15_000000_create_certificates_and_register_access.php');
        if (DB::getDriverName() === 'sqlite') {
            $migration->down();
            foreach (['certificates', 'certificate_settings', 'certificate_sequences'] as $table) {
                $this->assertFalse(Schema::hasTable($table));
            }
            $this->assertDatabaseMissing('modules', ['slug' => 'certificates']);
            $this->assertDatabaseMissing('permissions', ['name' => 'certificates.manage']);
        }

        $migration->up();
        $migration->up();
        $module = DB::table('modules')->where('slug', 'certificates')->value('id');
        $this->assertDatabaseHas('module_dependencies', [
            'module_id' => $module,
            'requires_module_id' => DB::table('modules')->where('slug', 'students')->value('id'),
        ]);
        $this->assertSame($tiers, DB::table('plan_modules')->join('plans', 'plans.id', '=', 'plan_modules.plan_id')
            ->where('module_id', $module)->orderBy('plans.slug')->pluck('plans.slug')->all());
        foreach (['admin' => ['certificates.manage', 'certificates.view'], 'teacher' => [], 'account' => [], 'student' => []] as $role => $expected) {
            $this->assertSame($expected, Role::where('team_id', $school->id)->where('name', $role)->firstOrFail()
                ->permissions()->where('name', 'like', 'certificates.%')->orderBy('name')->pluck('name')->all());
        }
    }
}
