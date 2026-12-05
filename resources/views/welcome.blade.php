@extends('layouts.app')

@section('title', 'Degree Planner')

@section('content')
<section>

    <x-page-header title="Plan Your Degree" description="Organize your courses, track your progress, and plan
        future terms." />

    <div>
        @auth
        @if (auth()->user()->role === 'student')
            <a href="{{ route('student.dashboard') }}" class="button-links">
                My Degree Plan
            </a>
            @endauth
        @else
            <a href="{{ route('login') }}" class="button-links">
                My Degree Plan
            </a>
        @endif

        <a href="/programs" class="button-links">View Programs</a>
    </div>
</section>

<section>

        <x-page-header title="Plan Your Courses" description="Build a course plan for upcoming terms and keep
            track of the classes you need to complete." />

        <x-page-header title="Track Prerequisites" description="See which courses are required before you can
            enroll in future classes." />

            <x-page-header title="Stay on Track" description="Keep your degree progress organized and make
            planning your education easier." />

</section>
@endsection