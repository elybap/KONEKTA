<?php

namespace Tests\Feature;

use App\Livewire\MessagesWorkspace;
use App\Models\Connection;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    private function connect(User $a, User $b): void
    {
        Connection::create([
            'sender_id' => $a->id,
            'receiver_id' => $b->id,
            'status' => Connection::STATUS_ACCEPTED,
        ]);
    }

    public function test_connected_students_can_message_and_unread_state_updates(): void
    {
        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $this->connect($alice, $bob);

        // Alice starts a conversation with Bob and sends two messages
        $this->actingAs($alice)
            ->post(route('messages.start', $bob))
            ->assertRedirect();

        $conversation = Conversation::firstOrFail();

        $this->actingAs($alice);
        Livewire::test(MessagesWorkspace::class, ['activeConversationId' => $conversation->id])
            ->set('draft', 'Hi Bob, need help with calculus?')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->set('draft', '<script>alert(1)</script> Let us study!')
            ->call('sendMessage')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $this->assertDatabaseCount('messages', 2);

        // Bob has 2 unread messages before opening the conversation
        $this->assertSame(2, $conversation->unreadCountFor($bob));
        $this->assertSame(2, $bob->unreadMessagesCount());

        // Opening the conversation marks messages as read for Bob and shows chronological order
        $this->actingAs($bob);
        $response = $this->get(route('messages.index', ['conversation' => $conversation->id]));
        $response->assertOk()
            ->assertSee('Hi Bob, need help with calculus?')
            ->assertSeeInOrder(['Hi Bob, need help with calculus?', 'Let us study!']);

        $this->assertSame(0, $conversation->unreadCountFor($bob));
        $this->assertSame(0, $bob->unreadMessagesCount());
    }

    public function test_non_connected_users_cannot_start_or_send_messages(): void
    {
        $alice = User::factory()->create();
        $stranger = User::factory()->create();

        // Pending request does NOT allow messaging
        Connection::create([
            'sender_id' => $alice->id,
            'receiver_id' => $stranger->id,
            'status' => Connection::STATUS_PENDING,
        ]);

        $this->actingAs($alice)
            ->post(route('messages.start', $stranger))
            ->assertForbidden();

        $this->assertDatabaseCount('conversations', 0);

        $this->actingAs($alice)
            ->get(route('messages.index', ['with' => $stranger->id]))
            ->assertOk()
            ->assertSee('Connect with this student first before sending a message.');
    }

    public function test_user_cannot_access_or_send_to_another_users_conversation(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $intruder = User::factory()->create();

        $this->connect($alice, $bob);
        $conversation = Conversation::findOrCreateBetween($alice, $bob);

        $this->actingAs($intruder)
            ->get(route('messages.show', $conversation))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->get(route('messages.index', ['conversation' => $conversation->id]))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->post(route('messages.store', $conversation), ['body' => 'Sneaky message'])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_empty_messages_are_rejected(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->connect($alice, $bob);
        $conversation = Conversation::findOrCreateBetween($alice, $bob);

        $this->actingAs($alice)
            ->post(route('messages.store', $conversation), ['body' => '   '])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_no_duplicate_conversation_participant_on_repeated_access(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->connect($alice, $bob);

        // First visit creates conversation and participants
        $this->actingAs($alice)
            ->get(route('messages.index', ['with' => $bob->id]))
            ->assertOk();

        $conversation = Conversation::firstOrFail();
        $participantsBefore = \Illuminate\Support\Facades\DB::table('conversation_user')
            ->where('conversation_id', $conversation->id)
            ->count();

        // Second visit by both users must NOT insert duplicate participant rows
        $this->actingAs($alice)
            ->get(route('messages.index', ['with' => $bob->id]))
            ->assertOk();

        $this->actingAs($bob)
            ->get(route('messages.index', ['with' => $alice->id]))
            ->assertOk();

        $participantsAfter = \Illuminate\Support\Facades\DB::table('conversation_user')
            ->where('conversation_id', $conversation->id)
            ->count();

        $this->assertSame($participantsBefore, $participantsAfter, 'Duplicate conversation participants were inserted.');
    }

    public function test_mark_as_read_does_not_insert_duplicate_for_participant_with_null_read_state(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->connect($alice, $bob);

        $conversation = Conversation::findOrCreateBetween($alice, $bob);

        // Bob's row exists but has NULL last_read_at / last_read_message_id
        $this->assertDatabaseHas('conversation_user', [
            'conversation_id' => $conversation->id,
            'user_id'         => $bob->id,
        ]);

        // This was the trigger for the original Duplicate entry '1-14' bug
        $conversation->markAsReadFor($bob);
        $conversation->markAsReadFor($bob); // calling twice must not throw

        $count = \Illuminate\Support\Facades\DB::table('conversation_user')
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $bob->id)
            ->count();

        $this->assertSame(1, $count, 'markAsReadFor inserted a duplicate participant row.');
    }
}
