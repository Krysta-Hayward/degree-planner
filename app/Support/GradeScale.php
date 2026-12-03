<?php

namespace App\Support;

// Gradscale based on Points/letter(F-A), Percent to letter (0-100%) and what is considered passing.
class GradeScale
{
    // Letter grade based on 4.0 scale
    public const POINTS = [
        'A' => 4.0, 'A-' => 3.7,
        'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7,
        'C+' => 2.3, 'C' => 2.0, 'C-' => 1.7,
        'D+' => 1.3, 'D' => 1.0,
        'F' => 0.0,
    ];

    public const PERCENT_TO_LETTER = [
        93 => 'A', 90 => 'A-',
        87 => 'B+', 83 => 'B', 80 => 'B-',
        77 => 'C+', 73 => 'C', 70 => 'C-',
        67 => 'D+', 60 => 'D',
        0 => 'F',
    ];
   
    // Passing grade
    public const PASSING = 2.0;

    // Letter grades validated for dropdown
    public static function letters(): array
    {
        return array_keys(self::POINTS);
    }

    // Point grades validated for dropdown
    public static function points(string $letter): float
    {
        return self::POINTS[$letter];
    }

    // Turn a percent to a letter
    public static function letterFromPercentage(float $percentage): string
    {
        foreach (self::PERCENT_TO_LETTER as $minimum => $letter) {
            if($percentage >= $minimum){
                return $letter;
            }
        }

        return 'F';
    }

}
