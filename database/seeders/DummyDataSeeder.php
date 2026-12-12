<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // Delegate to the unified, schedule-accurate WangjeeTime seeders
        $this->call([
            DatabaseSeeder::class,
            ReportTestSeeder::class,
        ]);
    }
}
