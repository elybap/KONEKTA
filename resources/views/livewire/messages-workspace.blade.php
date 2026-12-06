<div wire:poll.4s="refreshWorkspace">
    <div class="messages-shell {{ $activeConversation ? 'has-active-thread' : '' }}">
        <aside class="messages-sidebar" aria-label="Conversations">
            <div class="messages-sidebar-head">
                <span class="eyebrow">Direct messaging</span>
                <h2>Messages</h2>
                <div class="search-box">
                    <span class="material-symbols-outlined">search</span>
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Search conversations"
                        aria-label="Search conversations"
                    >
                </div>
            </div>

            <div class="messages-list">
                @forelse($conversations as $conv)
                    @php
                        $other = $conv->otherParticipant($currentUser);
                        $unread = $conv->unreadCountFor($currentUser);
                        $latest = $conv->latestMessage;
                        $isSelected = $activeConversation && $activeConversation->id === $conv->id;
                    @endphp
                    @if($other)
                        <button
                            type="button"
                            wire:key="conv-{{ $conv->id }}"
                            wire:click="selectConversation({{ $conv->id }})"
                            class="conversation-item {{ $isSelected ? 'is-active' : '' }} {{ $unread > 0 ? 'has-unread' : '' }}"
                        >
                            <x-student-avatar :user="$other" :size="44" />
                            <div class="conversation-item-copy">
                                <div class="conversation-item-top">
                                    <b>{{ $other->name }}</b>
                                    <small>{{ ($latest?->created_at ?? $conv->created_at)?->shortAbsoluteDiffForHumans() }}</small>
                                </div>
                                <div class="conversation-preview">
                                    <span>
                                        @if($latest)
                                            {{ $latest->sender_id === $currentUser->id ? 'You: ' : '' }}{{ Str::limit($latest->body, 42) }}
                                        @else
                                            Start the conversation
                                        @endif
                                    </span>
                                    @if($unread > 0)
                                        <span class="nav-badge nav-badge-alert">{{ $unread }}</span>
                                    @endif
                                </div>
                            </div>
                        </button>
                    @endif
                @empty
                    @if($availableConnections->isEmpty())
                        <div style="padding:24px;text-align:center">
                            <p style="margin:0 0 12px;color:var(--muted)">No conversations yet. Connect with students to start messaging.</p>
                            <a class="button button-accent button-small" href="{{ route('students.index') }}">Discover Students</a>
                        </div>
                    @endif
                @endforelse

                @if($availableConnections->isNotEmpty())
                    <div style="padding:12px 16px 6px;border-top:1px solid rgba(201,216,244,.55)">
                        <span class="lab">Start a chat with connections</span>
                    </div>
                    @foreach($availableConnections as $connection)
                        <button
                            type="button"
                            wire:key="start-chat-{{ $connection->id }}"
                            wire:click="startWithStudent({{ $connection->id }})"
                            class="conversation-item"
                        >
                            <x-student-avatar :user="$connection" :size="40" />
                            <div class="conversation-item-copy">
                                <div class="conversation-item-top">
                                    <b>{{ $connection->name }}</b>
                                    <small>New</small>
                                </div>
                                <div class="conversation-preview">
                                    <span>{{ $connection->academicLabel() }}</span>
                                </div>
                            </div>
                        </button>
                    @endforeach
                @endif
            </div>
        </aside>

        <section class="chat-panel" aria-label="Chat window">
            @if($activeConversation && $activeRecipient)
                <header class="chat-header">
                    <div class="chat-header-user">
                        <button type="button" class="icon-button chat-mobile-back" wire:click="clearSelection" aria-label="Back to conversations">
                            <span class="material-symbols-outlined">arrow_back</span>
                        </button>
                        <x-student-avatar :user="$activeRecipient" :size="44" />
                        <div>
                            <h3><a href="{{ route('profile.show', $activeRecipient) }}" style="text-decoration:none">{{ $activeRecipient->name }}</a></h3>
                            <small>{{ $activeRecipient->academicLabel() }}</small>
                        </div>
                    </div>
                    <a class="button button-soft button-small" href="{{ route('profile.show', $activeRecipient) }}">Profile</a>
                </header>

                <div class="chat-history" id="chat-history">
                    @forelse($messages as $msg)
                        @php($isMine = $msg->sender_id === $currentUser->id)
                        <div class="chat-message-row {{ $isMine ? 'is-mine' : '' }}" wire:key="msg-{{ $msg->id }}">
                            <div class="chat-bubble">{{ $msg->body }}</div>
                            <span class="chat-time">{{ $msg->created_at?->format('M j, g:i A') }}</span>
                        </div>
                    @empty
                        <div class="chat-empty">
                            <div>
                                <span class="eyebrow">Connected</span>
                                <h3 style="margin-top:6px">Say hello to {{ explode(' ', $activeRecipient->name)[0] }}</h3>
                                <p style="color:var(--muted);margin-bottom:0">Your messages appear here in chronological order.</p>
                            </div>
                        </div>
                    @endforelse
                </div>

                @if($errorMessage)
                    <div style="padding:8px 18px;color:#B72B20;font-size:13px;font-weight:700" role="alert">{{ $errorMessage }}</div>
                @endif

                @if($canSend)
                    <form class="chat-composer" wire:submit="sendMessage">
                        <label class="sr-only" for="chat-message-input">Message</label>
                        <textarea
                            id="chat-message-input"
                            wire:model="draft"
                            rows="1"
                            maxlength="2000"
                            placeholder="Write a message..."
                            required
                        ></textarea>
                        <button
                            class="button button-primary"
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="sendMessage"
                        >
                            <span class="spinner" wire:loading wire:target="sendMessage" aria-hidden="true"></span>
                            <span class="button-label">Send</span>
                        </button>
                    </form>
                @else
                    <div style="padding:14px 18px;border-top:1px solid var(--line);background:var(--canvas-bg);color:var(--muted);font-size:13px">
                        Messaging is available only while both students are connected.
                    </div>
                @endif
            @else
                <div class="chat-empty">
                    <div>
                        <span class="eyebrow">KONEKTA Messages</span>
                        <h3 style="margin-top:8px">Select a conversation</h3>
                        <p style="color:var(--muted);max-width:380px;margin:0 auto 16px">
                            Choose an existing chat on the left or pick a connected student to start messaging.
                        </p>
                        @if($errorMessage)
                            <p class="error" role="alert">{{ $errorMessage }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>
</div>

@script
<script>
    const scrollChat = () => {
        const el = document.getElementById('chat-history');
        if (el) el.scrollTop = el.scrollHeight;
    };
    scrollChat();
    $wire.on('chat-updated', () => requestAnimationFrame(scrollChat));
</script>
@endscript
