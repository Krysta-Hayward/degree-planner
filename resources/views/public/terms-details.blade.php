@extends('layouts.app')

@section('title', $term->quarter .' '. $term->year.' '.'Term Details | Degree Planner')

@section('content')
    <div>
        <h1>{{ $term->quarter }} {{ $term->year }}</h1>

        <h2>Associated Course(s)</h2>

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
                        <td colspan="3">No courses are available for this term.</td>
                    </tr>
                @endforelse
        </x-table>

        <a href="{{ route('public.terms.index') }}" class="button-links">Back to Terms</a>
    </div>
@endsection
