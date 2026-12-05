@extends('layouts.app')

@section('title', 'Manage Programs - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

            <x-page-header title="Manage Programs" description="View and manage programs in the Degree Planner." 
            :count="$programs->total()" count-label="Total programs" :create-url="route('admin.programs.create')" create-label="Create Program" />

            <x-alert-messages />

            @if ($programs->isEmpty())
                <p>No programs found.</p>
            @else
                    <x-table :headers="['Program Name', 'Description', 'Required Courses', 'Actions']">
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
                                        <x-delete-form :action="route('admin.programs.destroy', ['programName' => $program->name])"
                                            message="Are you sure you want to delete this program?" title="Delete Program" />
                                    </td>
                                </tr>
                            @endforeach
                    </x-table>
            @endif
            <x-pagination :items="$programs" />
        </main>
    </div>
@endsection