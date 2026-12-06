@extends('layouts.app')
@section('title','Edit User — Admin')
@section('content')
<div class="container">
    @include('pages.admin.partials.tabs')
    <div class="card form-card">
        <a class="lab" href="{{ route('admin.users.index') }}">← Users</a>
        <h1>Edit user</h1>
        <form method="POST" action="{{ route('admin.users.update',$user) }}">
            @csrf
            @method('PUT')
            <label for="admin-user-name">Name</label>
            <input id="admin-user-name" name="name" value="{{ old('name',$user->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror

            <label for="admin-user-school-level">School Level</label>
            <select id="admin-user-school-level" name="school_level">
                <option value="">Not specified</option>
                @foreach(\App\Models\User::SCHOOL_LEVELS as $level)
                    <option value="{{ $level }}" @selected(old('school_level',$user->school_level)===$level)>{{ $level }}</option>
                @endforeach
            </select>
            @error('school_level')<div class="error">{{ $message }}</div>@enderror

            <label for="admin-user-school-name">School Name</label>
            <input id="admin-user-school-name" name="school_name" value="{{ old('school_name',$user->school_name) }}">
            @error('school_name')<div class="error">{{ $message }}</div>@enderror

            <label for="admin-user-role">Role</label>
            <select id="admin-user-role" name="role">
                <option value="student" @selected(old('role',$user->role)==='student')>Student</option>
                <option value="admin" @selected(old('role',$user->role)==='admin')>Admin</option>
            </select>

            <label for="admin-user-status">Status</label>
            <select id="admin-user-status" name="is_active">
                <option value="1" @selected(old('is_active',$user->is_active)==1)>Active</option>
                <option value="0" @selected(old('is_active',$user->is_active)==0)>Inactive</option>
            </select>
            @error('role')<div class="error">{{ $message }}</div>@enderror

            <button class="button" type="submit" style="margin-top:16px"><span class="button-label">Save user</span></button>
        </form>
        @if(!$user->email_verified_at)
            <form method="POST" action="{{ route('admin.users.verify-email',$user) }}" style="margin-top:16px">
                @csrf
                @method('PATCH')
                <button class="button button-soft" type="submit"><span class="button-label">Mark email verified</span></button>
            </form>
        @endif
    </div>
</div>
@endsection
