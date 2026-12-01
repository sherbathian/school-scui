<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('modules')->insertOrIgnore([
            ['slug' => 'finance', 'name' => 'Finance', 'sort_order' => 12, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'finance_posting', 'name' => 'Finance posting', 'sort_order' => 13, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $ids = DB::table('modules')->whereIn('slug', ['fees', 'finance', 'finance_posting'])->pluck('id', 'slug');
        DB::table('module_dependencies')->insertOrIgnore([
            ['module_id' => $ids['finance'], 'requires_module_id' => $ids['fees']],
            ['module_id' => $ids['finance_posting'], 'requires_module_id' => $ids['finance']],
        ]);
    }

    public function down(): void
    {
        DB::table('modules')->whereIn('slug', ['finance', 'finance_posting'])->delete();
    }
};
