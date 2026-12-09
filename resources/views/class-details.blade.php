@extends('layouts.app')

@section('title', $classroom->courseDetails->courseNumber . ' Class Details - Degree Planner')

@section('content')
                    @php
    $course = $classroom->courseDetails;

    $terms = [];

    if ($classroom->fall)
        $terms[] = 'Fall';
    if ($classroom->winter)
        $terms[] = 'Winter';
    if ($classroom->spring)
        $terms[] = 'Spring';
    if ($classroom->summer)
        $terms[] = 'Summer';
                    @endphp

                    <div class="class-details-container">

                        <h1>{{ $course->courseNumber }}</h1>
                        <h2>{{ $course->name }}</h2>

                        <h3>Course Information</h3>

                        <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Description']">
                            <tr>
                                <td>{{ $course->courseNumber }}</td>
                                <td>{{ $course->name }}</td>
                                <td>{{ $course->credits }}</td>
                                <td>
                                    {{ $course->description ?: 'No description available.' }}
                                </td>
                            </tr>
                        </x-table>

                        <h3>Class Availability</h3>

                        <x-table :headers="['Terms Available', 'Total Seats', 'Open Seats', 'Teacher']">
                            <tr>
                                <td>
                                    {{ count($terms) ? implode(', ', $terms) : 'Not Available' }}
                                </td>
                                <td>{{ $classroom->seats }}</td>
                                <td>{{ $classroom->seatsOpen }}</td>
                                <td>{{ $classroom->teacher ?? 'Not Assigned' }}</td>
                            </tr>
                        </x-table>

                        <h3>Class Schedule</h3>

                        <x-table :headers="['Class Time']">
                            <tr>
                                <td>
                                    @if ($classroom->timeStart && $classroom->timeEnd)
                                        {{ \App\Support\ClassTime::range($classroom->timeStart, $classroom->timeEnd) }}
                                    @else
                                        Not Scheduled
                                    @endif
                                </td>
                            </tr>
                        </x-table>

                        @auth
                            @if (auth()->user()->role === 'student')
                                <div class="enroll-container">

                                    <form action="{{ route('student.enroll', ['classroom' => $classroom->id]) }}" method="POST">
                                        @csrf

                                        <label for="term">Choose Term:</label>

                                        <select name="term" id="term" required>
                                            <option value="">Select a term</option>

                                            @foreach ($availableTerms as $term)
                                                <option value="{{ $term->id }}">
                                                    {{ $term->quarterYear }}
                                                </option>
                                            @endforeach
                                        </select>

                                        <button type="submit" class="button-links-primary">
                                            Enroll
                                        </button>
                                    </form>

                                    <x-alert-messages />

                                </div>
                            @endif
                        @endauth

                        <a href="{{ route('classes') }}" class="button-links">
                            Back to Classes
                        </a>

                    </div>
@endsection
