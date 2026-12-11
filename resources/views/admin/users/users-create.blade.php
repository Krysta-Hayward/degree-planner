@extends('layouts.app')

@section('title', 'Create User - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">

            <x-page-header title="Create User" description="Enter the information for the new user account."/>

            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf

                @include('admin.users.users-form')
            </form>
        </main>
    </div>
@endsection
