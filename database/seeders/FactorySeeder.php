<?php

namespace Database\Seeders;

use App\Models\Factory;
use Illuminate\Database\Seeder;

class FactorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $factories = [
            [
                'code' => '1',
                'name' => 'PT PRIMA SEJATI SEJAHTERA 1',
                'report_prefix' => 'P1',
                'is_active' => true,
            ],
            [
                'code' => '2',
                'name' => 'PT PRIMA SEJATI SEJAHTERA 2',
                'report_prefix' => 'P2',
                'is_active' => true,
            ],
            [
                'code' => '3',
                'name' => 'PT PRIMA SEJATI SEJAHTERA 3',
                'report_prefix' => 'P3',
                'is_active' => true,
            ],
            [
                'code' => '8',
                'name' => 'PT PAN BROTHERS TBK (8)',
                'report_prefix' => 'P8',
                'is_active' => true,
            ],
            [
                'code' => '9',
                'name' => 'PT PAN BROTHERS TBK (9)',
                'report_prefix' => 'P9',
                'is_active' => true,
            ],
            [
                'code' => 'SR',
                'name' => 'SAMPLE ROOM PSS',
                'report_prefix' => 'SR',
                'is_active' => true,
            ],
        ];

        foreach ($factories as $factory) {
            Factory::updateOrCreate(
                ['code' => $factory['code']],
                $factory
            );
        }
    }
}
