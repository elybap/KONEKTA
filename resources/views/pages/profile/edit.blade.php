@extends('layouts.app')
@section('title','Edit Profile — KONEKTA')
@section('content')
<div class="container">
    <x-student-tabs />
    <div class="card form-card">
        <span class="eyebrow">Student profile</span>
        <h1>Edit profile</h1>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <label for="profile-name">Full name</label>
            <input id="profile-name" name="name" value="{{ old('name',$user->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror

            <label for="profile-school-level">School Level</label>
            <select id="profile-school-level" name="school_level" required>
                <option value="" disabled @selected(! old('school_level', $user->school_level))>Select school level</option>
                @foreach(\App\Models\User::SCHOOL_LEVELS as $level)
                    <option value="{{ $level }}" @selected(old('school_level', $user->school_level) === $level)>{{ $level }}</option>
                @endforeach
            </select>
            @error('school_level')<div class="error">{{ $message }}</div>@enderror

            <label for="profile-school-name">School Name (optional)</label>
            <input id="profile-school-name" name="school_name" value="{{ old('school_name',$user->school_name) }}" placeholder="e.g. National High School">
            @error('school_name')<div class="error">{{ $message }}</div>@enderror

            <label for="profile-bio">Bio</label>
            <textarea id="profile-bio" name="bio" rows="4">{{ old('bio',$user->bio) }}</textarea>
            @error('bio')<div class="error">{{ $message }}</div>@enderror

            <label for="profile-avatar">Profile picture</label>
            <input id="profile-avatar" type="file" name="avatar" accept="image/*">
            @error('avatar')<div class="error">{{ $message }}</div>@enderror

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
                <button class="button" type="submit"><span class="button-label">Save profile</span></button>
                <a class="button button-soft" href="{{ route('profile.show', $user) }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
