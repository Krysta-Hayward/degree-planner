@extends('layouts.app')

@section('title', 'My Degree Plan - Degree Planner')

@section('content')

    <div class="student-page" id="student-top">
        @php
            $status = $programMap?->status ?? 'draft';
            $locked = in_array($status, ['submitted', 'approved']);

            $plannedQuarterOf = $planned->pluck('quarterYear', 'course_id');
            $coveredCourseIds = array_merge($plannedCourseIds, $passedCourseIds);
        @endphp

        <div class="student-top-div">

            <x-page-header title="My Degree Plan" description="Welcome, {{ $user->name }}." />

            <x-alert-messages />

            <!-- Degree program -->
            @include('student.program.program-select')
        </div>

        <nav class="student-dash-nav">
            <a href="#history-course" class="button-links">Completed Courses</a>
            <a href="#required-courses" class="button-links">Required Courses</a>
            <a href="#my-program-map" class="button-links">My Program Map</a>
            <a href="#my-enrolled-courses" class="button-links">My Enrolled Courses</a>
        </nav>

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