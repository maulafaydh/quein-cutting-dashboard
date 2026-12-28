<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Factory;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $factory1 = Factory::where('code', '1')->first();
        $factory2 = Factory::where('code', '2')->first();
        $factory3 = Factory::where('code', '3')->first();

        $employees = [
            ['nik' => '062000972', 'name' => 'FAHRI GUNAWAN', 'factory_id' => $factory1?->id],
            ['nik' => '061901247', 'name' => 'ADI TRI WICAKSONO', 'factory_id' => $factory1?->id],
            ['nik' => '061800123', 'name' => 'BUDI SANTOSO', 'factory_id' => $factory1?->id],
            ['nik' => '062100430', 'name' => 'TOMMY GINANJAR', 'factory_id' => $factory2?->id],
            ['nik' => '061700456', 'name' => 'SITI RAHAYU', 'factory_id' => $factory2?->id],
            ['nik' => '062200722', 'name' => 'MAIKE SUSANTI', 'factory_id' => $factory3?->id],
        ];

        foreach ($employees as $employee) {
            if ($employee['factory_id']) {
                Employee::updateOrCreate(
                    ['nik' => $employee['nik']],
                    [
                        'name' => $employee['name'],
                        'factory_id' => $employee['factory_id'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
