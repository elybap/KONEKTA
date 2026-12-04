<div class="container" style="padding-top:16px">

    {{-- Back link so the user can return to their profile after editing --}}
    <div style="margin-bottom:16px">
        <a class="settings-back-link" href="{{ route('profile.show', auth()->user()) }}">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            <span>Back to my profile</span>
        </a>
    </div>

    <div class="settings-shell">
        <nav class="settings-nav" aria-label="{{ __('Settings') }}">
            <a class="{{ request()->routeIs('profile.edit') ? 'is-active' : '' }}" href="{{ route('profile.edit') }}" wire:navigate>{{ __('Profile') }}</a>
            <a class="{{ request()->routeIs('security.edit') ? 'is-active' : '' }}" href="{{ route('security.edit') }}" wire:navigate>{{ __('Security') }}</a>
            <a class="{{ request()->routeIs('appearance.edit') ? 'is-active' : '' }}" href="{{ route('appearance.edit') }}" wire:navigate>{{ __('Appearance') }}</a>
            <a href="{{ route('profile.edit.public', auth()->user()) }}">{{ __('Avatar & Bio') }}</a>
        </nav>

        <div class="settings-card">
            <h2 style="margin-bottom:4px">{{ $heading ?? '' }}</h2>
            <p style="margin-top:0;color:var(--muted)">{{ $subheading ?? '' }}</p>

            <div style="margin-top:20px;max-width:520px">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
