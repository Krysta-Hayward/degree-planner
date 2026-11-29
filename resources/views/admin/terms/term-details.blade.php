@extends('layouts.app')

@section('title', 'Term Details - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Term Details</h1>
            <p>View information about this term and its associated course.</p>

            <div>
                <a href="{{ route('admin.terms.index') }}" class="button-links">Back to Terms</a>
            </div>

            <section>
                <h2>Term Information</h2>

                <p><strong>Quarter / Year:</strong> {{ $term->quarterYear }}</p>

                <p>
                    <strong>Available Courses:</strong>
                    {{ $courses->total() }}
                </p>

                <p>
                    <strong>Student Plans:</strong>
                    {{ $isPlanned ? 'At least one course from this term is in a student plan' : 'No courses from this term are currently in student plans' }}
                </p>

                <h2>Courses Offered</h2>

                {{ $courses->links() }}

                @if ($courses->isEmpty())
                    <p>No courses are currently associated with this term.</p>
                @else
                    <table>
                        <thead>
                            <tr>
                                <th>Course Number</th>
                                <th>Course Name</th>
                                <th>Credits</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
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
                        </tbody>
                    </table>
                @endif
            </section>

            <div style="margin-top: 20px;">
                <a href="{{ route('admin.terms.edit', $term) }}" class="button-links">
                    Edit Term
                </a>
            </div>
        </main>
    </div>
@endsection