@extends('layouts.app')

@section('title', 'Manage Prerequisites - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            
            <x-page-header title="Manage Prerequisites" description="View and manage prerequisite requirements for courses in the Degree Planner." :count="$prereqs->total()"
                count-label="Total prerequisite relationships" :create-url="route('admin.prereqs.create')" create-label="Create Prerequisite" />

            <x-alert-messages />

            @if ($prereqs->isEmpty())
                <p>No prerequisites found.</p>
            @else
                <div style="overflow-x: auto;">
                    <x-table :headers="['Course Number', 'Course Name', 'Prerequisite Number', 'Prerequisite Name', 'Actions']">
                            @foreach ($prereqs as $prereq)
                                <tr>
                                    <td>{{ $prereq->courseDetails?->courseNumber ?? 'Unknown course' }}</td>
                                    <td>{{ $prereq->courseDetails?->name ?? 'Unknown course' }}</td>
                                    <td>{{ $prereq->prerequisiteDetails?->courseNumber ?? 'Unknown course' }}</td>
                                    <td>{{ $prereq->prerequisiteDetails?->name ?? 'Unknown course' }}</td>
                                    <td>
                                        <a href="{{ route('admin.prereqs.edit', $prereq) }}" class="button-links">
                                            Edit
                                        </a>
                                            <x-delete-form :action="route('admin.prereqs.destroy', $prereq)"
                                                message="Are you sure you want to delete this prerequisite?" title="Delete Prerequisite" />
                                    </td>
                                </tr>
                            @endforeach
                    </x-table>
                </div>

                <x-pagination :items="$prereqs" />
            @endif
        </main>
    </div>
@endsection