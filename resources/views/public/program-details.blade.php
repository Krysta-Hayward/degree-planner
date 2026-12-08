@extends('layouts.app')

@section('title', $program->name . ' Details - Degree Planner')

@section('content')

    <x-page-header title="{{ $program->name }}" description="Required courses for this degree program." />

    <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Terms Offered', 'Details']">
        @forelse ($programRows as $row)
            @forelse ($row->courses as $course)
                <tr>
                    <td>{{ $course->courseNumber }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->credits }}</td>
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
                    <td><a href="{{ route('public.courses.show', $course) }}" class="button-links">
                            View Course Details
                        </a></td>
                </tr>
                @empty
            @endforelse
        @empty
            <tr>
                <td colspan="4">No required courses found.</td>
            </tr>
        @endforelse
    </x-table>

    <a href="{{ route('public.programs') }}" class="button-links">Back to Programs</a>

@endsection