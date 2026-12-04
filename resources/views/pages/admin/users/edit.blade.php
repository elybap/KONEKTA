@extends('layouts.app')
@section('title','Edit User — Admin')
@section('content')
<div class="container">@include('pages.admin.partials.tabs')<div class="card form-card"><a class="lab" href="{{ route('admin.users.index') }}">← Users</a><h1>Edit user</h1><form method="POST" action="{{ route('admin.users.update',$user) }}">@csrf @method('PUT')<label>Name</label><input name="name" value="{{ old('name',$user->name) }}" required>@error('name')<div class="error">{{ $message }}</div>@enderror<label>Course</label><input name="course" value="{{ old('course',$user->course) }}"><label>Year level</label><input name="year_level" value="{{ old('year_level',$user->year_level) }}"><label>Section</label><input name="section" value="{{ old('section',$user->section) }}"><label>Role</label><select name="role"><option value="student" @selected(old('role',$user->role)==='student')>Student</option><option value="admin" @selected(old('role',$user->role)==='admin')>Admin</option></select><label>Status</label><select name="is_active"><option value="1" @selected(old('is_active',$user->is_active)==1)>Active</option><option value="0" @selected(old('is_active',$user->is_active)==0)>Inactive</option></select>@error('role')<div class="error">{{ $message }}</div>@enderror<button class="button" type="submit"><span class="button-label">Save user</span></button></form>
@if(!$user->email_verified_at)
<form method="POST" action="{{ route('admin.users.verify-email',$user) }}" style="margin-top:16px">@csrf @method('PATCH')<button class="button button-soft" type="submit"><span class="button-label">Mark email verified</span></button></form>
@endif
</div></div>
@endsection
