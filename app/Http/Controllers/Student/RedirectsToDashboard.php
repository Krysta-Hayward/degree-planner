<?php

namespace App\Http\Controllers\Student;

use Illuminate\Http\RedirectResponse;

trait RedirectsToDashboard
{
    /**
     * Send the student back to the top of their plan page after an action.
     */
    protected function toTop(): RedirectResponse
    {
        return redirect(route('student.dashboard').'#student-top');
    }
}
