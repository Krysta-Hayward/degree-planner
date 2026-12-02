@extends('layouts.app')

@section('title', 'Edit Prerequisite - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

        <x-page-header title="Edit Prerequisites for: {{ $prereq->courseDetails->courseNumber }}
            - {{ $prereq->courseDetails->name }}" description="Update the prerequisite requirement for this course." />

            <form action="{{ route('admin.prereqs.update', $prereq) }}" method="POST">
                @csrf
                @method('PUT')

                @include('admin.prereqs.prereqs-form')
            </form>
        </main>
    </div>
@endsection
