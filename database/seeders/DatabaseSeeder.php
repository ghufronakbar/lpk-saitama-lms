<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Reference data, staff and sample content are needed by every
     * environment until the LPK's real data arrives. DemoCohortSeeder
     * creates fictional students and must NOT run in production.
     */
    public function run(): void
    {
        $this->call([
            ReferenceDataSeeder::class,
            StaffSeeder::class,
            CurriculumSeeder::class,
            QuestionBankSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call([DemoCohortSeeder::class, DemoAuditSeeder::class]);
        }
    }
}
