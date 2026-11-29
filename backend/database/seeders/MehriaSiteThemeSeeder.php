<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MehriaSiteThemeSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('site_themes')->insertOrIgnore([
            'name' => 'Mehria Quality',
            'slug' => 'mehria-quality',
            'description' => 'A responsive blue, teal, and orange school website with STEAM programmes and admissions information.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
