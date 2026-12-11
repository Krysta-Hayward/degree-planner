@extends('layouts.app')

@section('title', $course->courseNumber . ' Details - Degree Planner')

@section('content')
    <div class="public-catalog">
        <h1>{{ $course->courseNumber }}</h1>

        <h2>{{ $course->name }}</h2>

        <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Prerequisites', 'Terms Offered']">
            <tr>
                <td>{{ $course->courseNumber }}</td>
                <td>{{ $course->name }}</td>
                <td>{{ $course->credits }}</td>
                <td>
                    @forelse ($course->prerequisiteCourses as $prerequisite)
                        {{ $prerequisite->courseNumber }} - {{ $prerequisite->name }}<br>
                    @empty
                        None
                    @endforelse
                </td>
                <td>
                    @forelse ($course->terms as $offering)
                        @if ($offering->termDetails)
                            {{ ucfirst($offering->termDetails->quarter) }}
                            {{ $offering->termDetails->year }}@if (!$loop->last), @endif
                        @endif
                    @empty
                        Not scheduled
                    @endforelse
                </td>
            </tr>
        </x-table>

        <x-table :headers="['Course Description']">
            <tr>
                <td>{{ $course->description ?: 'No description available.' }}</td>
            </tr>
        </x-table>

        <a href="{{ route('public.courses') }}" class="button-links">Back to Courses</a>
    </div>
@endsection
