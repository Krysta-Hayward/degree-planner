@extends('layouts.app')

@section('title', 'Create Course - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

            <x-page-header title="Create Course" description="Enter the course number, name, and credits." />

            <form action="{{ route('admin.courses.store') }}" method="POST">

                @csrf

                @include('admin.courses.courses-form')
            </form>
        </main>
    </div>
@endsection