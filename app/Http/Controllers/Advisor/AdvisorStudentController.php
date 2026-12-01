<?php

namespace App\Http\Controllers\Advisor;

use App\Http\Controllers\Controller;

class AdvisorStudentController extends Controller
{
    // Display a list of advisors students
    // Finds the student assigned to advisor
    // Need to link students to advisor
    // Display a table of students

    // Need to be updated to based off of student programs and not random students
    // Admin links students to advisor based off of program?
    public function index()
    {
        // The student accounts for those IDs
        $students = auth()->user()
            ->students()
            ->orderBy('name')
            ->get();

        return view('advisor.students.index', [
            'students' => $students,
        ]);
    }
}
