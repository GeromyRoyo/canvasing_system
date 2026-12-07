<?php

namespace App\Services\Procurement;

use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Generate a sequential, year-prefixed document number.
     * The unique database column is the final guard against duplicates.
     */
    public function generate(string $prefix, string $table, string $column): string
    {
        $year = now()->year;

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $last = DB::table($table)
                ->where($column, 'like', "{$prefix}-{$year}-%")
                ->max($column);

            $sequence = $last === null
                ? 1
                : (int) substr((string) $last, -4) + 1;

            $number = sprintf('%s-%d-%04d', $prefix, $year, $sequence);

            if (! DB::table($table)->where($column, $number)->exists()) {
                return $number;
            }
        }

        throw new \RuntimeException("Could not generate a unique {$prefix} number.");
    }
}
