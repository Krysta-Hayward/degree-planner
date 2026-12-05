<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Term;

class PublicTermController extends Controller
{
    public function index()
    {
        $terms = Term::selectRaw("
            MIN(id) as id,
            quarterYear,
            COUNT(*) as course_count,
            CAST(SUBSTR(quarterYear, -4) AS INTEGER) as term_year,
            CASE SUBSTR(quarterYear, 1, INSTR(quarterYear, ' ') - 1)
                    WHEN 'Fall' THEN 1
                    WHEN 'Winter' THEN 2
                    WHEN 'Spring' THEN 3
                    ELSE 'Summer'
                END as season_order
            ")
            ->groupBy('quarterYear')
            ->orderBy('term_year')
            ->orderBy('season_order')
            ->paginate(10);

        return view('public.terms', compact('terms'));
    }

    public function show(Term $term)
    {
        $courses = Course::whereHas('terms', function ($query) use ($term) {
            $query->where('quarterYear', $term->quarterYear);
        })
            ->orderBy('courseNumber')
            ->paginate(10);

        return view('public.terms-details', compact('term', 'courses'));
    }
}
