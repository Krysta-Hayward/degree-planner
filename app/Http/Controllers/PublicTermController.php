<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Term;
use App\Models\Term_Course;
use App\Support\Quarter;

class PublicTermController extends Controller
{
    public function index()
    {
        $terms = Term::query()
            ->select('quarter', 'year')
            ->selectRaw('MIN(id) as id')
            ->selectRaw('COUNT(*) as course_count')
            ->groupBy('quarter', 'year')
            ->orderBy('year')
            ->orderByRaw(Quarter::orderBySql())
            ->paginate(10);

        $terms->getCollection()->transform(function ($term) {
            $term->setAttribute(
                'quarterYear',
                ucfirst($term->quarter) . ' ' . $term->year
            );

            return $term;
        });

        return view('public.terms', compact('terms'));
    }

    public function show(Term $term)
    {
        $courses = Course::whereIn('id', Term_Course::where('term', $term->id)
            ->select('course')
            ->distinct())
            ->orderBy('courseNumber')
            ->paginate(10);

        return view('public.terms-details', compact('term', 'courses'));
    }
}
