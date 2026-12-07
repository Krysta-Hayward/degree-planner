@extends('layouts.app')

@section('title', $course->courseNumber . ' | Degree Planner')

@section('content')
    <div class="public-catalog">
        <h1>{{ $course->courseNumber }}</h1>

        <h2>{{ $course->name }}</h2>

        <table>
            <tbody>
                <tr>
                    <th>Course Number</th>
                    <td>{{ $course->courseNumber }}</td>
                </tr>

                <tr>
                    <th>Course Name</th>
                    <td>{{ $course->name }}</td>
                </tr>

                <tr>
                    <th>Credits</th>
                    <td>{{ $course->credits }}</td>
                </tr>

                <tr>
                    <th>Prerequisites</th>
                    <td>
                        @forelse ($course->prerequisiteCourses as $prerequisite)
                            {{ $prerequisite->courseNumber }} - {{ $prerequisite->name }}<br>
                        @empty
                            None
                        @endforelse
                    </td>
                </tr>
                <tr>
                    <th>Terms Offered</th>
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
            </tbody>
        </table>
        <table>
            <tbody>
                <tr>
                    <th>Course Description</th>
                </tr>
                <tr>
                    <td>{{ $course->description ?: 'No description available.' }}</td>
                </tr>
            </tbody>
        </table>

        <a href="{{ route('public.courses') }}" class="button-links">Back to Courses</a>
    </div>
@endsection