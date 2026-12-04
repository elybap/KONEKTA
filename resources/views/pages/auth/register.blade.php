@extends('layouts.app')
@section('title','Join KONEKTA')
@section('content')
<div class="auth-shell">
    <div class="auth-form" style="max-width:620px">
        <x-logo variant="full" tone="dark" />
        <span class="eyebrow" style="display:block;margin-top:32px">Create account</span>
        <h1 style="font-size:clamp(2rem,5vw,3.25rem)">Join KONEKTA</h1>
        <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid g2">
                <div>
                    <label for="register-name">Full name</label>
                    <input id="register-name" name="name" value="{{ old('name') }}" required autocomplete="name">
                    @error('name')<div class="error">{{ $message }}</div>@enderror

                    <label for="register-email">Email address</label>
                    <input id="register-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                    @error('email')<div class="error">{{ $message }}</div>@enderror

                    <label for="register-password">Password</label>
                    <input id="register-password" type="password" name="password" required autocomplete="new-password">
                    @error('password')<div class="error">{{ $message }}</div>@enderror

                    <label for="register-password-confirmation">Confirm password</label>
                    <input id="register-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
                <div>
                    <label for="register-school-level">School Level</label>
                    <select id="register-school-level" name="school_level" required>
                        <option value="" disabled @selected(! old('school_level'))>Select school level</option>
                        @foreach(\App\Models\User::SCHOOL_LEVELS as $level)
                            <option value="{{ $level }}" @selected(old('school_level') === $level)>{{ $level }}</option>
                        @endforeach
                    </select>
                    @error('school_level')<div class="error">{{ $message }}</div>@enderror

                    <label for="register-school-name">School Name (optional)</label>
                    <input id="register-school-name" name="school_name" value="{{ old('school_name') }}" placeholder="e.g. Central High School">
                    @error('school_name')<div class="error">{{ $message }}</div>@enderror

                    <label for="register-picture">Profile picture (optional)</label>
                    <input id="register-picture" type="file" name="profile_picture" accept="image/*">
                    @error('profile_picture')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <label style="text-transform:none;letter-spacing:0">
                <input type="checkbox" name="terms" value="1" style="width:auto;min-height:auto;margin-right:8px" @checked(old('terms'))>
                I agree to the Terms and Conditions
            </label>
            @error('terms')<div class="error">{{ $message }}</div>@enderror
            <button class="button" type="submit" style="margin-top:16px"><span class="button-label">Create account</span></button>
        </form>
        <p>Already have an account? <a href="{{ route('login') }}"><b>Login</b></a></p>
    </div>
    <aside class="auth-visual gradient-grain film-grain" style="background-image:linear-gradient(rgba(10,31,85,.12),rgba(10,31,85,.12)),url('{{ asset('images/brand/gradient-grain-yellow-blue.webp') }}');background-size:cover;background-position:center">
        <span class="outlined-word" aria-hidden="true">SHARE</span>
        <div>
            <x-logo variant="full" tone="light" />
            <h2>Ask freely. Connect anywhere.</h2>
        </div>
    </aside>
</div>
@endsection
