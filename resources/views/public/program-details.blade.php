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
                    @if ($row->courseDetails)
                        <tr>
                            <td>{{ $row->courseDetails->courseNumber }}</td>
                            <td>{{ $row->courseDetails->name }}</td>
                            <td>{{ $row->courseDetails->credits }}</td>
                            <td>
                                @forelse ($row->courseDetails->terms as $term)
                                    {{ $term->quarterYear }}@if (!$loop->last), @endif
                                @empty
                                    Not scheduled
                                @endforelse
                            </td>
                            <td><a href="{{ route('public.courses.show', $row->courseDetails->id) }}" class="button-links">View
                                    Course Details</a></td>
                        </tr>
                    @endif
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