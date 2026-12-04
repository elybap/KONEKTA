<?php

namespace Tests\Feature;

use App\Livewire\ConnectButton;
use App\Livewire\ConnectionsManager;
use App\Livewire\DiscoverStudents;
use App\Models\Connection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConnectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_send_accept_decline_and_cancel_connection_requests(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Student', 'school_level' => 'College']);
        $bob = User::factory()->create(['name' => 'Bob Student', 'school_level' => 'Senior High School', 'school_name' => 'Oakridge High']);

        // Alice sends request to Bob via Connect Us
        $this->actingAs($alice);
        Livewire::test(ConnectButton::class, ['targetUserId' => $bob->id])
            ->assertSee('Connect Us')
            ->call('sendRequest')
            ->assertSee('Request Sent')
            ->assertSee('Cancel Request');

        $connection = Connection::query()->forPair($alice->id, $bob->id)->firstOrFail();
        $this->assertSame(Connection::STATUS_PENDING, $connection->status);

        // Pending request does NOT increment accepted connection counts
        $this->assertSame(0, $alice->acceptedConnectionsCount());
        $this->assertSame(0, $bob->acceptedConnectionsCount());

        // Bob sees incoming request and accepts it
        $this->actingAs($bob);
        Livewire::test(ConnectButton::class, ['targetUserId' => $alice->id])
            ->assertSee('Accept Request')
            ->assertSee('Decline Request')
            ->call('acceptRequest')
            ->assertSee('Connected')
            ->assertSee('Message');

        $this->assertSame(Connection::STATUS_ACCEPTED, $connection->fresh()->status);
        $this->assertSame(1, $alice->acceptedConnectionsCount());
        $this->assertSame(1, $bob->acceptedConnectionsCount());

        // Both students appear on each other's My Connections list and profile count
        $this->actingAs($alice)->get(route('connections.index'))
            ->assertOk()
            ->assertSee('1')
            ->assertSee('Bob Student')
            ->assertSee('Senior High School')
            ->assertSee('Oakridge High');

        $this->actingAs($bob)->get(route('profile.show', $alice))
            ->assertOk()
            ->assertSee('1')
            ->assertSee('Connected Student');
    }

    public function test_student_can_decline_and_cancel_requests_without_affecting_counts(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $charlie = User::factory()->create();

        // Alice sends to Bob, then cancels
        $this->actingAs($alice);
        Livewire::test(ConnectButton::class, ['targetUserId' => $bob->id])
            ->call('sendRequest')
            ->call('cancelRequest')
            ->assertSee('Connect Us');

        $this->assertDatabaseCount('connections', 0);

        // Alice sends to Charlie, Charlie declines
        $this->actingAs($alice)->post(route('connections.store'), ['receiver_id' => $charlie->id])->assertRedirect();
        $connection = Connection::query()->forPair($alice->id, $charlie->id)->firstOrFail();

        $this->actingAs($charlie)->patch(route('connections.decline', $connection))->assertRedirect();
        $this->assertSame(Connection::STATUS_DECLINED, $connection->fresh()->status);
        $this->assertSame(0, $alice->acceptedConnectionsCount());
        $this->assertSame(0, $charlie->acceptedConnectionsCount());
    }

    public function test_duplicate_self_and_unauthorized_connection_actions_are_blocked(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $intruder = User::factory()->create();

        // Cannot connect with self
        $this->actingAs($alice)
            ->post(route('connections.store'), ['receiver_id' => $alice->id])
            ->assertSessionHasErrors('receiver_id');

        // Send initial request
        $this->actingAs($alice)
            ->post(route('connections.store'), ['receiver_id' => $bob->id])
            ->assertRedirect();

        // Duplicate request from Alice or reverse request from Bob is rejected
        $this->actingAs($alice)
            ->post(route('connections.store'), ['receiver_id' => $bob->id])
            ->assertSessionHasErrors('connection');

        $this->actingAs($bob)
            ->post(route('connections.store'), ['receiver_id' => $alice->id])
            ->assertSessionHasErrors('connection');

        $this->assertDatabaseCount('connections', 1);

        $connection = Connection::firstOrFail();

        // Sender cannot accept their own outgoing request; intruder cannot accept/decline/cancel
        $this->actingAs($alice)->patch(route('connections.accept', $connection))->assertForbidden();
        $this->actingAs($intruder)->patch(route('connections.accept', $connection))->assertForbidden();
        $this->actingAs($intruder)->patch(route('connections.decline', $connection))->assertForbidden();
        $this->actingAs($bob)->delete(route('connections.cancel', $connection))->assertForbidden();
        $this->actingAs($intruder)->delete(route('connections.cancel', $connection))->assertForbidden();
    }

    public function test_discover_students_and_empty_connections_state(): void
    {
        $alice = User::factory()->create(['name' => 'Alice', 'school_level' => 'College']);
        $highSchooler = User::factory()->create(['name' => 'Sam HS', 'school_level' => 'High School']);
        $collegeStudent = User::factory()->create(['name' => 'Kim College', 'school_level' => 'College']);

        $this->actingAs($alice);

        Livewire::test(ConnectionsManager::class)
            ->assertSee('No connections yet. Discover students and start building your network!');

        Livewire::test(DiscoverStudents::class)
            ->assertSee('Sam HS')
            ->assertSee('Kim College')
            ->call('selectSchoolLevel', 'High School')
            ->assertSee('Sam HS')
            ->assertDontSee('Kim College');
    }
}
