@extends('layouts.app')

@section('title', 'Manage Courses - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            
            <x-page-header title="Manage Courses" description="View and manage courses in the Degree Planner." :count="$courses->total()"
                count-label="Total courses" :create-url="route('admin.courses.create')" create-label="Create Course" />

            <x-alert-messages />

            @if ($courses->isEmpty())
                <p>No courses found.</p>
            @else
                    <x-table :headers="['Course Number', 'Course Name', 'Credits', 'Terms', 'Actions']">
                        @foreach ($courses as $course)
                            <tr>
                                <td>{{ $course->courseNumber }}</td>
                                <td>{{ $course->name }}</td>
                                <td>{{ $course->credits }}</td>
                                <td>
                                    @forelse ($course->terms as $termCourse)
                                        <span>{{ $termCourse->termDetails->quarter }} {{ $termCourse->termDetails->year }}</span>@if (!$loop->last), @endif
                                    @empty
                                        None
                                    @endforelse
                                </td>
                                <td><a href="{{  route('admin.courses.edit', $course) }}" class="button-links">Edit</a>
                                    <x-delete-form :action="route('admin.courses.destroy', $course)"
                                        message="Are you sure you want to delete this course?" title="Delete Course" />
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
            @endif
            <x-pagination :items="$courses" />
        </main>
    </div>
@endsection