<div>
    @if($state === 'self')
        {{-- Own profile: do not render Connect Us --}}
    @elseif($state === 'guest')
        <a class="button button-primary {{ $compact ? 'button-small' : '' }}" href="{{ route('login') }}">
            <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
            <span>Connect Us</span>
        </a>
    @elseif($state === 'none')
        <button
            type="button"
            class="button button-primary {{ $compact ? 'button-small' : '' }}"
            wire:click="sendRequest"
            wire:loading.attr="disabled"
            wire:target="sendRequest"
        >
            <span class="material-symbols-outlined" aria-hidden="true" wire:loading.remove wire:target="sendRequest">person_add</span>
            <span class="spinner" wire:loading wire:target="sendRequest" aria-hidden="true"></span>
            <span class="button-label">Connect Us</span>
        </button>
    @elseif($state === 'pending_outgoing')
        <div class="connect-actions">
            <span class="connect-status-badge is-pending">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px">schedule</span>
                <span>Request Sent</span>
            </span>
            <button
                type="button"
                class="button button-soft button-small"
                wire:click="cancelRequest"
                wire:loading.attr="disabled"
                wire:target="cancelRequest"
            >
                <span class="spinner" wire:loading wire:target="cancelRequest" aria-hidden="true"></span>
                <span class="button-label">Cancel Request</span>
            </button>
        </div>
    @elseif($state === 'pending_incoming')
        <div class="connect-actions">
            <button
                type="button"
                class="button button-accent {{ $compact ? 'button-small' : '' }}"
                wire:click="acceptRequest"
                wire:loading.attr="disabled"
                wire:target="acceptRequest,declineRequest"
            >
                <span class="spinner" wire:loading wire:target="acceptRequest" aria-hidden="true"></span>
                <span class="button-label">Accept Request</span>
            </button>
            <button
                type="button"
                class="button button-ghost button-small"
                wire:click="declineRequest"
                wire:loading.attr="disabled"
                wire:target="acceptRequest,declineRequest"
            >
                <span class="spinner" wire:loading wire:target="declineRequest" aria-hidden="true"></span>
                <span class="button-label">Decline Request</span>
            </button>
        </div>
    @elseif($state === 'connected')
        <div class="connect-actions">
            <span class="connect-status-badge">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px">check_circle</span>
                <span>Connected</span>
            </span>
            <a class="button button-accent {{ $compact ? 'button-small' : '' }}" href="{{ route('messages.index', ['with' => $targetUserId]) }}">
                <span class="material-symbols-outlined" aria-hidden="true">chat</span>
                <span>Message</span>
            </a>
        </div>
    @elseif($state === 'declined_outgoing')
        <span class="connect-status-badge is-declined">
            <span>Request Declined</span>
        </span>
    @endif

    @if($feedback)
        <p class="connect-feedback {{ $isError ? 'is-error' : '' }}" role="status">{{ $feedback }}</p>
    @endif
</div>
