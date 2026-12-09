<?php

namespace App\Http\Controllers;

use App\Models\Program;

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

    public function show(Program $program)
    {
        $programRows = Program::with('courses.terms.termDetails')
            ->where('name', $program->name)
            ->get();

        return view('public.program-details', compact('program', 'programRows'));
    }
}
