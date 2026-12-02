@extends('layouts.app')

@section('title', 'Classes | Degree Planner')

@section('content')
    <div>
        <h1>Available Classes</h1>

        <p>
            Browse the classes available through Degree Planner.
        </p>

        @if ($classes->count())
            <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Terms Available', 'Details']">
                    @foreach ($classes as $classroom)
                        <tr>
                            <td>{{ $classroom->courseDetails->courseNumber }}</td>
                            <td>{{ $classroom->courseDetails->name }}</td>
                            <td>{{ $classroom->courseDetails->credits }}</td>
                            <td>@php $terms = [];
                                if ($classroom->fall)
                                    $terms[] = 'Fall';
                                if ($classroom->winter)
                                    $terms[] = 'Winter';
                                if ($classroom->spring)
                                    $terms[] = 'Spring';
                                if ($classroom->summer)
                                    $terms[] = 'Summer';
                            @endphp

                                {{ count($terms) ? implode(', ', $terms) : 'Not Available' }}

                            </td>
                            <td>
                                <a href="{{ route('class-details', ['classroom' => $classroom->id]) }}" class="button-links">
                                    View Class Details
                                </a>
                            </td>
                        </tr>
                    @endforeach
            </x-table>

            <x-pagination :items="$classes" />
        @else
            <p>No courses are currently available.</p>
        @endif
    </div>
@endsection