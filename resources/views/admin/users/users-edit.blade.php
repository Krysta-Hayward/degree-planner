@extends('layouts.app')

@section('title', 'Edit User: ' . $user->name . ' - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            
            <x-page-header title="Edit User: {{ $user->name }}" description="Update the user's account information."/>

            <form action="{{ route('admin.users.update', $user) }}" method="POST">
                @csrf
                @method('PUT')

                @include('admin.users.users-form')
            </form>
        </main>
    </div>
@endsection
