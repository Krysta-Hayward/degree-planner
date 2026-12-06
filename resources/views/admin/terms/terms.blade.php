@extends('layouts.app')

@section('title', 'Manage Terms - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Manage Terms</h1>
            <p>View and manage terms available in the Degree Planner.</p>

            <x-alert-messages />

            <div style="display: flex; align-items: center; gap: 20px;">
                <p>
                    <strong>Total terms:</strong> {{ $terms->total() }}
                </p>

                <a href="{{ route('admin.terms.create') }}" class="button-links-primary">
                    Create Term
                </a>
            </div>

            @if ($terms->isEmpty())
                <p>No terms found.</p>
            @else
                <div class="pagination">
                    {{ $terms->links() }}
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Term ID</th>
                            <th>Quarter / Year</th>
                            <th>Number of Courses</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($terms as $term)
                            <tr>
                                <td>{{ $term->id }}</td>
                                <td>{{ $term->quarter }} {{ $term->year }}</td>
                                <td>{{ $term->course_count }}</td>
                                <td>
                                    <a href="{{ route('admin.terms.edit', $term) }}" class="button-links">
                                        Edit
                                    </a>

                                    <x-delete-form :action="route('admin.terms.destroy', $term)"
                                        message="Are you sure you want to delete this term?" title="Delete Term" />
                                        
                                    <a href="{{ route('admin.terms.details', $term) }}" class="button-links">
                                        View Term Details
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="pagination">
                    {{ $terms->links() }}
                </div>
            @endif
        </main>
    </div>
@endsection