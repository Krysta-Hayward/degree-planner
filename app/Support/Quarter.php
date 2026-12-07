<?php

namespace App\Support;

class Quarter
{
    /**
     * Turn a quarter like "winter2027" into a number that sorts by date (20271).
     */
    public static function order(string $quarter): int
    {
        $seasons = ['fall' => 1, 'winter' => 2, 'spring' => 3, 'summer' => 4];

        if (! preg_match('/^([a-z]+)\s*(\d{4})$/i', $quarter, $parts)) {
            return 0;
        }

        return ((int) $parts[2]) * 10 + ($seasons[strtolower($parts[1])] ?? 0);
    }

    public static function orderBySql(string $column = 'quarter'): string
    {
        return "CASE LOWER($column)
            WHEN 'fall' THEN 1
            WHEN 'winter' THEN 2
            WHEN 'spring' THEN 3
            WHEN 'summer' THEN 4
            ELSE 5
        END";
    }
}
