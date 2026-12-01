@extends('layouts.app')

@section('title', 'Create Classroom - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <h1>Create Classroom</h1>
            <p>Add a new classroom section to a course.</p>

            <form action="{{ route('admin.classrooms.store') }}" method="POST">
                @csrf

                @include('admin.classrooms.classrooms-form')
            </form>
        </main>
    </div>
@endsection
