@extends('layouts.app')

@section('title', $program->name . ' | Degree Planner')

@section('content')
    <div class="public-catalog">
        <h1>{{ $program->name }}</h1>

        <p class="catalog-description">
            Required courses for this degree program.
        </p>

        <table>
            <thead>
                <tr>
                    <th>Course Number</th>
                    <th>Course Name</th>
                    <th>Credits</th>
                    <th>Terms Offered</th>
                    <th>Details</th>
                </tr>
            </thead>

            <tbody>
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
                            </td>
                            </td>
                            <td>
                                <a href="{{ route('public.courses.show', $course) }}" class="button-links">
                                    View Course Details
                                </a>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                @empty
                    <tr>
                        <td colspan="4">No required courses found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <a href="{{ route('public.programs') }}" class="button-links">Back to Programs</a>
    </div>
@endsection