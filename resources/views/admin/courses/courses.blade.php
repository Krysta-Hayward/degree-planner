@extends('layouts.app')

@section('title', 'Manage Courses - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Manage Courses</h1>
            <p>View courses available in the Degree Planner.</p>

            <div style="display: flex; align-items: center; gap: 20px;">
                <p>
                    <strong>Total courses:</strong> {{ $courses->total() }}
                </p>
                <a href="{{ route('admin.courses.create') }}" class="button-links-primary">Create Course</a>
            </div>

            @if (session('success'))
                <div class="alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert-error">
                    {{ session('error') }}
                </div>
            @endif

            @if ($courses->isEmpty())
                <p>No courses found.</p>
            @else
                <div class="pagination">
                    {{ $courses->links() }}
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Course Number</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                            <th>Terms</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($courses as $course)
                            <tr>
                                <td>{{ $course->courseNumber }}</td>
                                <td>{{ $course->name }}</td>
                                <td>{{ $course->credits }}</td>
                                <td>
                                    @forelse ($course->terms as $term)
                                        <span>{{ $term->quarterYear }}</span>@if (!$loop->last), @endif
                                    @empty
                                        None
                                    @endforelse
                                </td>
                                <td><a href="{{  route('admin.courses.edit', $course) }}" class="button-links">Edit</a>
                                    <form method="POST" action="{{ route('admin.courses.destroy', $course) }}"
                                        data-confirm="Are you sure you want to delete this course?"
                                        data-confirm-title="Delete Course" data-confirm-button="Delete" style="display: inline;">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="button-links-danger">
                                            Delete
                                        </button>
                                    </form>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            <div class="pagination">
                {{ $courses->links() }}
            </div>
        </main>
    </div>
@endsection