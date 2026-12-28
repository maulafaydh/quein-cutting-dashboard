<?php

namespace Database\Seeders;

use App\Models\PanelMaster;
use Illuminate\Database\Seeder;

class PanelMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvPath = database_path('seeders/data/pattern_piece_name_standart.csv');

        if (! file_exists($csvPath)) {
            return;
        }

        // 5 side-by-side groups: (NO, NAME, ABBR) at indices:
        // Group 1: (1, 2), Group 2: (5, 6), Group 3: (9, 10), Group 4: (13, 14), Group 5: (17, 18)
        $columnGroups = [
            ['name' => 1, 'abbr' => 2],
            ['name' => 5, 'abbr' => 6],
            ['name' => 9, 'abbr' => 10],
            ['name' => 13, 'abbr' => 14],
            ['name' => 17, 'abbr' => 18],
        ];

        $handle = fopen($csvPath, 'r');
        if (! $handle) {
            return;
        }

        while (($row = fgetcsv($handle)) !== false) {
            foreach ($columnGroups as $group) {
                $name = preg_replace('/\s+/', ' ', trim((string) ($row[$group['name']] ?? ''))) ?? '';
                $abbr = preg_replace('/\s+/', ' ', trim((string) ($row[$group['abbr']] ?? ''))) ?? '';

                if ($name === '' || $abbr === '' || strtoupper($name) === 'NAME' || strtoupper($abbr) === 'ABBR') {
                    continue;
                }

                PanelMaster::updateOrCreate(
                    ['abbr' => strtoupper($abbr)],
                    [
                        'name' => strtoupper($name),
                        'is_active' => true,
                    ]
                );
            }
        }

        fclose($handle);
    }
}
