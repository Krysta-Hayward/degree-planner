@extends('layouts.app')

@section('title', 'Manage Programs - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Manage Programs</h1>
            <p>View, create, and edit degree programs and their required courses.</p>

            @if (session('success'))
                <div class="alert-success">
                    {{ session('success') }}
                </div>
            @endif

            <div style="display: flex; align-items: center; gap: 20px;">
                <p>
                    <strong>Total programs:</strong> {{ $programs->total() }}
                </p>
                <a href="{{ route('admin.programs.create') }}" class="button-links-primary">Create Program</a>
            </div>

            @if ($programs->isEmpty())
                <p>No programs found.</p>
            @else
                <div class="pagination">
                    {{ $programs->links() }}
                </div>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Program Name</th>
                                <th>Description</th>
                                <th>Required Courses</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($programs as $program)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.programs.details', ['programName' => $program->name]) }}">
                                            {{ $program->name }}
                                        </a>
                                    </td>
                                    <td>{{ \Illuminate\Support\Str::limit($program->description ?? '—', 80) }}</td>
                                    <td>{{ $program->course_count }}</td>
                                    <td>
                                        <a href="{{ route('admin.programs.details', ['programName' => $program->name]) }}"
                                            class="button-links">
                                            View Details
                                        </a>
                                        <a href="{{ route('admin.programs.edit', ['programName' => $program->name]) }}"
                                            class="button-links">
                                            Edit
                                        </a>
                                        <form action="{{ route('admin.programs.destroy', ['programName' => $program->name]) }}"
                                            method="POST" style="display: inline;"
                                            data-confirm="Are you sure you want to delete this program? This will remove its required courses and clear the program assignment from associated users."
                                            data-confirm-title="Delete Program" data-confirm-button="Delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button-links-danger">Delete Program</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="pagination">
                {{ $programs->links() }}
            </div>
        </main>
    </div>
@endsection