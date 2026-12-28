<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\ReportCounter;
use Illuminate\Support\Facades\DB;

class ReportNumberGenerator
{
    /**
     * Generate the next report number in format: {prefix}-QCC-{yy}-{seq5} (BR-01)
     */
    public function generate(Factory $factory, ?int $year = null): string
    {
        $year = $year ?? (int) now()->format('y');

        return DB::transaction(function () use ($factory, $year) {
            $counter = ReportCounter::where('factory_id', $factory->id)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                ReportCounter::create([
                    'factory_id' => $factory->id,
                    'year' => $year,
                    'last_no' => 1,
                ]);
                $seq = 1;
            } else {
                $seq = $counter->last_no + 1;
                ReportCounter::where('factory_id', $factory->id)
                    ->where('year', $year)
                    ->update(['last_no' => $seq]);
            }

            $paddedSeq = str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $paddedYear = str_pad((string) $year, 2, '0', STR_PAD_LEFT);

            return "{$factory->report_prefix}-QCC-{$paddedYear}-{$paddedSeq}";
        });
    }

    /**
     * Generate the next Endline report number in format: {prefix}-{moduleCode}-{yy}-{seq5}
     */
    public function generateEndline(Factory $factory, string $moduleCode = 'QCE', ?int $year = null): string
    {
        $year = $year ?? (int) now()->format('y');

        return DB::transaction(function () use ($factory, $moduleCode, $year) {
            $counter = DB::table('endline_report_counters')
                ->where('factory_id', $factory->id)
                ->where('module_code', $moduleCode)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                DB::table('endline_report_counters')->insert([
                    'factory_id' => $factory->id,
                    'module_code' => $moduleCode,
                    'year' => $year,
                    'last_no' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $seq = 1;
            } else {
                $seq = $counter->last_no + 1;
                DB::table('endline_report_counters')
                    ->where('factory_id', $factory->id)
                    ->where('module_code', $moduleCode)
                    ->where('year', $year)
                    ->update(['last_no' => $seq, 'updated_at' => now()]);
            }

            $paddedSeq = str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $paddedYear = str_pad((string) $year, 2, '0', STR_PAD_LEFT);

            return "{$factory->report_prefix}-{$moduleCode}-{$paddedYear}-{$paddedSeq}";
        });
    }
}
