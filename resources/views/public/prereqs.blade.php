@extends('layouts.app')

@section('title', 'Prerequisites - Degree Planner')

@section('content')
    <div>
        <h1>Course Prerequisites</h1>

        <p>
            Browse the prerequisites required for available courses.
        </p>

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
    </div>
@endsection