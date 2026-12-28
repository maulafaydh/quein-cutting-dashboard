<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            FactorySeeder::class,
            BuyerSeeder::class,
            DefectCodeSeeder::class,
            AqlRuleSeeder::class,
            PanelMasterSeeder::class,
            UserSeeder::class,
            EmployeeSeeder::class,
            DashboardDummySeeder::class,
        ]);
    }
}
