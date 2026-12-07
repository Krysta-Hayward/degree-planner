@extends('layouts.app')

@section('title', 'Term Details - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

            <x-page-header title="Term Details" description="View information about this term and its associated course." />
            
            <div>
                <a href="{{ route('admin.terms.index') }}" class="button-links">Back to Terms</a>
            </div>

            <section>
                <h2>Term Information</h2>

                <p><strong>Quarter / Year:</strong> {{ $term->quarter }} {{ $term->year }}</p>

                <p>
                    <strong>Available Courses:</strong>
                    {{ $courses->total() }}
                </p>

                <p>
                    <strong>Student Plans:</strong>
                    {{ $isPlanned ? 'At least one course from this term is in a student plan' : 'No courses from this term are currently in student plans' }}
                </p>

                <a href="{{ route('admin.terms.edit', $term) }}" class="button-links-primary">
                    Edit Term
                </a>

                <h2>Courses Offered</h2>

                @if ($courses->isEmpty())
                    <p>No courses are currently associated with this term.</p>
                @else
                    <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Actions']">
                            @foreach ($courses as $course)
                                <tr>
                                    <td>{{ $course->courseNumber }}</td>
                                    <td>{{ $course->name }}</td>
                                    <td>{{ $course->credits }}</td>
                                    <td><a href="{{ route('admin.courses.edit', $term) }}" class="button-links">
                                            Edit Course
                                        </a></td>
                                </tr>
                            @endforeach
                    </x-table>
                @endif
                <x-pagination :items="$courses" />
            </section>
        </main>
    </div>
@endsection