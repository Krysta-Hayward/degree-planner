@extends('layouts.app')

@section('title', 'My Degree Plan - Degree Planner')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/student.css') }}">

    <div class="student-page" id="student-top">
        @php
            $status = $programMap?->status ?? 'draft';
            $locked = in_array($status, ['submitted', 'approved']);

            $plannedQuarterOf = $planned->pluck('quarterYear', 'course_id');
            $coveredCourseIds = array_merge($plannedCourseIds, $passedCourseIds);
        @endphp

        <h1>My Degree Plan</h1>
        <p>Welcome, {{ $user->name }}.</p>

        @if (session('status'))
            <p class="notice">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="error">{{ $errors->first() }}</p>
        @endif

        <!-- Degree program -->
        @include('student.program.program-select')

        <!-- Degree progress -->
        @include('student.progress.progress-summary')

        <!-- Completed courses -->
        @include('student.histories.histories-index')

        <!-- Courses to plan -->
        @include('student.courses.courses-required')
        @include('student.courses.courses-catalog')

        <!-- Program map and advisor review -->
        @include('student.plan.plan-map')

        <!-- Enrolled courses -->
        @include('student.enroll.enroll-list')

        <script>
            // Start at the top after saving, adding or removing.
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            window.scrollTo(0, 0);
        </script>
    </div>
@endsection