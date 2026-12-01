<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Term;
use Illuminate\Support\Facades\DB;

class PublicTermController extends Controller
{
    public function index()
    {
        $terms = Term::select(
            DB::raw('MIN(id) as id'),
            'quarterYear',
            DB::raw('COUNT(*) as course_count'),
            DB::raw('CAST(SUBSTR(quarterYear, -4) AS INTEGER) as term_year'),
            DB::raw("
                CASE SUBSTR(quarterYear, 1, INSTR(quarterYear, ' ') - 1)
                    WHEN 'Fall' THEN 1
                    WHEN 'Winter' THEN 2
                    WHEN 'Spring' THEN 3
                    ELSE 'Summer'
                END as season_order
            ")
        )
            ->groupBy('quarterYear')
            ->orderBy('term_year')
            ->orderBy('season_order')
            ->paginate(10);

        return view('public.terms', compact('terms'));
    }

    public function show(Term $term)
    {
        $courses = Course::whereIn('id', Term::where('quarterYear', $term->quarterYear)
            ->select('course')
            ->distinct())
            ->orderBy('courseNumber')
            ->get();

        return view('public.terms-details', compact('term', 'courses'));
    }
}
