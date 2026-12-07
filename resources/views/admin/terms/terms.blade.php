@extends('layouts.app')

@section('title', 'Manage Terms - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

            <x-page-header title="Manage Terms" description="View and manage terms in the Degree Planner."
                :count="$terms->total()" count-label="Total terms" :create-url="route('admin.terms.create')"
                create-label="Create Term" />

            <x-alert-messages />

            @if ($terms->isEmpty())
                <p>No terms found.</p>
            @else

                <x-table :headers="['Term ID', 'Quarter / Year', 'Number of Courses', 'Actions']">
                    @foreach ($terms as $term)
                        <tr>
                            <td>{{ $term->id }}</td>
                            <td>{{ $term->quarterYear }}</td>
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
                    @endforeach
                </x-table>

                <x-pagination :items="$terms" />
            @endif
        </main>
    </div>
@endsection