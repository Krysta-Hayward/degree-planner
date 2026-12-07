<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Course;

class PublicProgramController extends Controller
{
    public function index()
    {
        $programGroups = Program::with('courses')
            ->orderBy('name')
            ->get()
            ->groupBy('name');

        return view('public.programs', compact('programGroups'));
    }

    public function show(Program $program, Course $course)
    {
        $programRows = Program::with('courses.terms.termDetails')
            ->where('name', $program->name)
            ->get();

        $course->load('terms.termDetails', 'prerequisiteCourses');

        return view('public.program-details', compact('program', 'programRows'));
    }
}
