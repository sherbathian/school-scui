<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EfaSiteThemeSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('site_themes')->insertOrIgnore([
            'name' => 'EFA',
            'slug' => 'efa',
            'description' => 'Navy and red school homepage with admissions, campus life and news.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
