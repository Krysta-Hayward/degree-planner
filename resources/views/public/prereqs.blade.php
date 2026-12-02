@extends('layouts.app')

@section('title', 'Prerequisites - Degree Planner')

@section('content')

    <x-page-header title="Course Prerequisites" description="Browse the prerequisites required for available courses." />

    @if ($courses->count())
        <x-table :headers="['Course', 'Course Name', 'Prerequisite', 'Details']">
            @foreach ($courses as $course)
                <tr>
                    <td>{{ $course->courseNumber }}</td>
                    <td>{{ $course->name }}</td>
                    <td>
                        {{ $course->prerequisites_count }}
                        {{ Str::plural('prerequisite', $course->prerequisites_count) }}
                    </td>
                    <td>
                        <a href="{{ route('public.prereqs-details', $course->id) }}" class="button-links">
                            View Prerequisite Courses
                        </a>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :items="$courses" />
    @else
        <p>No course prerequisites are currently available.</p>
    @endif

@endsection