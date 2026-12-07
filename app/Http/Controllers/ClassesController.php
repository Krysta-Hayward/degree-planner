<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Term_Course;
use App\Support\Quarter;

class ClassesController extends Controller
{
    public function index()
    {
        $classes = Classroom::with('courseDetails')
            ->whereHas('courseDetails')
            ->orderBy(
                Course::select('courseNumber')
                    ->whereColumn('courses.id', 'classrooms.course')
            )
            ->paginate(10);

        return view('classes', compact('classes'));
    }

    public function show(Classroom $classroom)
    {
        $classroom->load('courseDetails');

        $availableTerms = Term_Course::with('termDetails')
            ->where('course', $classroom->course)
            ->get()
            ->filter(fn($offering) => $offering->termDetails)
            ->sortBy(function ($offering) {
                $term = $offering->termDetails;

                return Quarter::order($term->quarter . $term->year);
            })
            ->values()
            ->map(function ($offering) {
                $term = $offering->termDetails;

                $offering->setAttribute(
                    'quarterYear',
                    ucfirst($term->quarter) . ' ' . $term->year
                );

                return $offering;
            });

        return view('class-details', [
            'classroom' => $classroom,
            'availableTerms' => $availableTerms,
        ]);
    }
}
