<?php

namespace Database\Seeders;

use App\Models\AqlRule;
use Illuminate\Database\Seeder;

class AqlRuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rules = [
            ['min_qty' => 2, 'max_qty' => 8, 'sample_size' => 2],
            ['min_qty' => 9, 'max_qty' => 15, 'sample_size' => 3],
            ['min_qty' => 16, 'max_qty' => 25, 'sample_size' => 5],
            ['min_qty' => 26, 'max_qty' => 50, 'sample_size' => 8],
            ['min_qty' => 51, 'max_qty' => 90, 'sample_size' => 13],
            ['min_qty' => 91, 'max_qty' => 150, 'sample_size' => 20],
            ['min_qty' => 151, 'max_qty' => 280, 'sample_size' => 32],
            ['min_qty' => 281, 'max_qty' => 500, 'sample_size' => 50],
            ['min_qty' => 501, 'max_qty' => 1200, 'sample_size' => 80],
            ['min_qty' => 1201, 'max_qty' => 3200, 'sample_size' => 125],
            ['min_qty' => 3201, 'max_qty' => 10000, 'sample_size' => 200],
            ['min_qty' => 10001, 'max_qty' => null, 'sample_size' => 315],
        ];

        foreach ($rules as $rule) {
            AqlRule::updateOrCreate(
                ['min_qty' => $rule['min_qty'], 'max_qty' => $rule['max_qty']],
                ['sample_size' => $rule['sample_size']]
            );
        }
    }
}
