<?php

use App\Http\Middleware\StudentMiddleware;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentEnrollController;
use App\Http\Controllers\Student\StudentHistoryController;
use App\Http\Controllers\Student\StudentPlanController;
use App\Http\Controllers\Student\StudentProgramController;
use Illuminate\Support\Facades\Route;

// Student pages. Every route only ever works on the logged in student's own data.
Route::middleware(['auth', StudentMiddleware::class])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        // Student dashboard
        Route::get('/', [StudentDashboardController::class, 'index'])->name('dashboard');

        // Degree Program
        // Select student program (Drop Box)
        Route::post('/program', [StudentProgramController::class, 'store'])->name('program.select');
        // Clear student program (Drop Box)
        Route::delete('/program', [StudentProgramController::class, 'destroy'])->name('program.clear');

        // Program Map
        // Submit plan
        Route::post('/plan/submit', [StudentPlanController::class, 'submit'])->name('plan.submit');
        // Add a course to program map
        Route::post('/plan', [StudentPlanController::class, 'store'])->name('plan.add');
        // Move a course in the student's program map to a different quarter
        Route::patch('/plan/{plan}', [StudentPlanController::class, 'update'])->name('plan.move');
        // Removes course from program map
        Route::delete('/plan/{plan}', [StudentPlanController::class, 'destroy'])->name('plan.remove');
        

        // Completed Courses
        // Record a completed course with its grade
        Route::post('/history', [StudentController::class, 'storeHistory'])->name('history.store');
        // Remove a completed course the student recorded
        Route::delete('/history/{history}', [StudentController::class, 'destroyHistory'])->name('history.destroy');

        // Student enrollment
        Route::post('/enroll/{classroom}', [StudentEnrollController::class, 'store'])->name('enroll');
    });
