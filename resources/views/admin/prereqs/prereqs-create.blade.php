@extends('layouts.app')

@section('title', 'Create Prerequisite - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

        <x-page-header title="Create Prerequisite" description="Set up a new prerequisite relationship for a course." />

            <form action="{{ route('admin.prereqs.store') }}" method="POST">

                @csrf

                @include('admin.prereqs.prereqs-form')
            </form>
        </main>
    </div>
@endsection
