@extends('layouts.app')

@section('title', $term->quarterYear . ' Details - Degree Planner')

@section('content')
    <div>
        <h1>{{ $term->quarterYear }}</h1>

        <h2>Associated Courses</h2>

        <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Details']">
                @forelse ($courses as $course)
                    <tr>
                        <td>{{ $course->courseNumber }}</td>
                        <td>{{ $course->name }}</td>
                        <td>{{ $course->credits }}</td>
                        <td>
                            <a href="{{ route('public.courses.show', $course->id) }}" class="button-links">
                                View Course Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspane="3">No courses are available for this term.</td>
                    </tr>
                @endforelse
        </x-table>

        <a href="{{ route('public.terms.index') }}" class="button-links">Back to Terms</a>
    </div>
@endsection
