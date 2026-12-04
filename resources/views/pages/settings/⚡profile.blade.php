<?php

use App\Concerns\ProfileValidationRules;
use App\Models\User;
/* @chisel-email-verification */
use Illuminate\Contracts\Auth\MustVerifyEmail;
/* @end-chisel-email-verification */
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';
    public string $school_level = '';
    public string $school_name = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->school_level = $user->school_level ?? '';
        $this->school_name = $user->school_name ?? '';
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate([
            ...$this->profileRules($user->id),
            'school_level' => ['nullable', 'string', Rule::in(User::SCHOOL_LEVELS)],
            'school_name' => ['nullable', 'string', 'max:120'],
        ]);

        if (($validated['school_level'] ?? '') === '') {
            $validated['school_level'] = $user->school_level;
        }
        $validated['school_name'] = trim((string) ($validated['school_name'] ?? '')) ?: null;

        $user->fill($validated);

        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $sent = $user->sendEmailVerificationNotification();
            Flux::toast(
                variant: $sent ? 'success' : 'danger',
                text: $sent
                    ? __('Profile updated. Verification email sent to :email. Check your inbox and spam folder.', ['email' => $user->email])
                    : __('Profile updated, but we could not send the verification email. Please retry in a moment.'),
            );

            return;
        }

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /* @chisel-email-verification */
    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        Session::flash('status', $user->sendEmailVerificationNotification()
            ? 'verification-link-sent'
            : 'verification-link-failed');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
    /* @end-chisel-email-verification */
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name, email address, and school level')">
        <form wire:submit="updateProfileInformation">
            <label for="settings-name">{{ __('Name') }}</label>
            <input id="settings-name" wire:model="name" type="text" required autofocus autocomplete="name">
            @error('name')<div class="error">{{ $message }}</div>@enderror

            <label for="settings-email">{{ __('Email') }}</label>
            <input id="settings-email" wire:model="email" type="email" required autocomplete="email">
            @error('email')<div class="error">{{ $message }}</div>@enderror

            <label for="settings-school-level">{{ __('School Level') }}</label>
            <select id="settings-school-level" wire:model="school_level">
                <option value="">{{ __('Select school level') }}</option>
                @foreach(\App\Models\User::SCHOOL_LEVELS as $level)
                    <option value="{{ $level }}">{{ $level }}</option>
                @endforeach
            </select>
            @error('school_level')<div class="error">{{ $message }}</div>@enderror

            <label for="settings-school-name">{{ __('School Name (optional)') }}</label>
            <input id="settings-school-name" wire:model="school_name" type="text" placeholder="e.g. Lincoln High School">
            @error('school_name')<div class="error">{{ $message }}</div>@enderror

            <div>
                {{-- @chisel-email-verification --}}
                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('Verification email sent to :email. Check your inbox and spam folder.', ['email' => auth()->user()->email]) }}
                            </flux:text>
                        @elseif (session('status') === 'verification-link-failed')
                            <flux:text class="mt-2 font-medium text-red-600 dark:text-red-400">
                                {{ __('We could not send your verification email right now. Please retry in a moment.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
                {{-- @end-chisel-email-verification --}}
            </div>

            <div style="margin-top:18px;display:flex;align-items:center;gap:12px">
                <button class="button" type="submit" data-test="update-profile-button" wire:loading.attr="disabled">
                    <span class="button-label">{{ __('Save') }}</span>
                </button>
                <span wire:loading wire:target="updateProfileInformation" class="lab">Saving...</span>
            </div>
        </form>

        {{-- @chisel-email-verification --}}
        @if ($this->showDeleteUser)
        {{-- @end-chisel-email-verification --}}
            <livewire:pages::settings.delete-user-form />
        {{-- @chisel-email-verification --}}
        @endif
        {{-- @end-chisel-email-verification --}}
    </x-pages::settings.layout>
</section>
