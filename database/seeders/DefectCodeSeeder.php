<?php

namespace Database\Seeders;

use App\Models\DefectCode;
use Illuminate\Database\Seeder;

class DefectCodeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defects = [
            ['code' => 'A', 'name' => 'Crease mark'],
            ['code' => 'B', 'name' => 'Snaging'],
            ['code' => 'C', 'name' => 'Dirty'],
            ['code' => 'D', 'name' => 'Hole'],
            ['code' => 'E', 'name' => 'Slub'],
            ['code' => 'F', 'name' => 'Pilling Bar'],
            ['code' => 'G', 'name' => 'Vertical line'],
            ['code' => 'H', 'name' => 'Water mark'],
            ['code' => 'I', 'name' => 'Stop mark'],
            ['code' => 'J', 'name' => 'Missing yarn'],
            ['code' => 'K', 'name' => 'Abrassion'],
            ['code' => 'L', 'name' => 'Stain'],
            ['code' => 'M', 'name' => 'Oil'],
            ['code' => 'N', 'name' => 'Bad Coating'],
            ['code' => 'O', 'name' => 'Cutting Accuration'],
            ['code' => 'P', 'name' => 'Bare'],
            ['code' => 'Q', 'name' => 'Run Off Cutt'],
            ['code' => 'R', 'name' => 'Missing Print'],
            ['code' => 'S', 'name' => 'Join Fabric'],
            ['code' => 'T', 'name' => 'Wrong Cutting'],
            ['code' => 'U', 'name' => 'Wrong Fabric'],
            ['code' => 'V', 'name' => 'Wrong face'],
            ['code' => 'W', 'name' => 'Wrong color'],
            ['code' => 'X', 'name' => 'Wrong Marker'],
            ['code' => 'Y', 'name' => 'Wrong Pattern'],
            ['code' => 'Z', 'name' => 'Miss Aligment'],
            ['code' => 'A1', 'name' => 'Grain Line'],
            ['code' => 'A2', 'name' => 'Side Mark'],
            ['code' => 'A3', 'name' => 'Fabric Shade'],
            ['code' => 'A4', 'name' => 'Colorspots'],
            ['code' => 'A5', 'name' => 'Other'],
        ];

        foreach ($defects as $index => $defect) {
            DefectCode::updateOrCreate(
                ['code' => $defect['code']],
                [
                    'name' => $defect['name'],
                    'sort' => $index + 1,
                ]
            );
        }
    }
}
