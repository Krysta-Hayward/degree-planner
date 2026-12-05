@extends('layouts.app')

@section('title', 'Manage Users - Degree Planner')

@section('content')
    <div class="admin-layout">
        @include('partials.sidebar')

        <main class="admin-content">
            <x-page-header title="Manage Users" description="View and manage user accounts in the Degree Planner."
                :count="$users->total()" count-label="Total users" :create-url="route('admin.users.create')"
                create-label="Create User" />
                
    <x-alert-messages />

    <x-table :headers="['Role', 'Name', 'Email', 'Actions']">
        @forelse ($users as $user)
            <tr>
                <td>{{ ucfirst($user->role) }}</td>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>
                    <a href="{{ route('admin.users.edit', $user) }}" class="button-links">
                        Edit
                    </a>

                    @if ($user->id !== auth()->id())

                        <x-delete-form :action="route('admin.users.destroy', $user)"
                            message="Are you sure you want to delete this user?" title="Delete User" />

                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">No user accounts found.</td>
            </tr>
        @endforelse
    </x-table>

    <x-pagination :items="$users" />
    </main>
    </div>
@endsection