@extends('layouts.app')

@section('title', 'Student Degree Plans - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Student Degree Plans</h1>
            <p>View each student's planned courses and degree progress.</p>

            <section>
                <h2>Overview</h2>
                <p><strong>Students with plans:</strong> {{ $students->total() }}</p>

                @if ($students->isEmpty())
                    <p>No student plans have been created yet.</p>
                @else
                    <div style="overflow-x: auto;">
                        <x-table :headers="['Student', 'Planned Courses', 'Planned Credits', 'Actions']">
                                @foreach ($students as $student)
                                    <tr>
                                        <td>
                                            {{ $student->name }}
                                        </td>
                                        <td>{{ $student->planned_courses }}</td>
                                        <td>{{ $student->planned_credits }}</td>
                                        <td>
                                            <a href="{{ route('admin.plans.show', $student) }}" class="button-links">
                                                View Full Plan
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                        </x-table>
                    </div>
                @endif
            </section>
            <x-pagination :items="$students" />
        </main>
    </div>
@endsection