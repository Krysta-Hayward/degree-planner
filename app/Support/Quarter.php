<?php

namespace App\Support;

class Quarter
{
    /**
     * Turn a quarter like "winter2027" into a number that sorts by date (20271).
     * Quarters go Winter, Spring, Summer, Fall inside a calendar year,
     * so Fall 2026 comes before Winter 2027 and after Summer 2026.
     */
    public static function order(string $quarter): int
    {
        $seasons = ['winter' => 1, 'spring' => 2, 'summer' => 3, 'fall' => 4];

        if (! preg_match('/^([a-z]+)\s*(\d{4})$/i', $quarter, $parts)) {
            return 0;
        }

        return ((int) $parts[2]) * 10 + ($seasons[strtolower($parts[1])] ?? 0);
    }

    public static function orderBySql(string $column = 'quarter'): string
    {
        return "CASE LOWER($column)
            WHEN 'winter' THEN 1
            WHEN 'spring' THEN 2
            WHEN 'summer' THEN 3
            WHEN 'fall' THEN 4
            ELSE 5
        END";
    }
}
