@extends('layouts.app')

@section('title', 'Edit ' . $course->courseNumber . ' - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

            <x-page-header title="Edit {{ $course->courseNumber }}" description="Update the course information below." />

            <form action="{{ route('admin.courses.update', $course) }}" method="POST">

                @csrf
                @method('PUT')

                @include('admin.courses.courses-form')
            </form>
        </main>
    </div>
@endsection