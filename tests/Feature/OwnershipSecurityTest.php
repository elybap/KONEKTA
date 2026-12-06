<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnershipSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_request_ownership_cannot_be_overridden_from_request(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($author)->post(route('requests.store'), [
            'user_id' => $other->id,
            'title' => 'Ownership check',
            'subject' => 'Math',
            'description' => 'A sufficiently detailed question about limits.',
        ])->assertRedirect();

        $this->assertDatabaseHas('help_requests', [
            'title' => 'Ownership check',
            'user_id' => $author->id,
        ]);
        $this->assertDatabaseMissing('help_requests', [
            'title' => 'Ownership check',
            'user_id' => $other->id,
        ]);
    }

    public function test_help_response_ownership_cannot_be_overridden_from_request(): void
    {
        $author = User::factory()->create();
        $responder = User::factory()->create();
        $helpRequest = HelpRequest::forceCreate([
            'user_id' => $author->id,
            'title' => 'Response ownership',
            'subject' => 'Math',
            'description' => 'A sufficiently detailed question about limits.',
            'status' => 'open',
        ]);

        $this->actingAs($responder)->post(route('requests.respond', $helpRequest), [
            'user_id' => $author->id,
            'response' => 'Try substitution first.',
        ])->assertRedirect();

        $this->assertDatabaseHas('help_responses', [
            'help_request_id' => $helpRequest->id,
            'user_id' => $responder->id,
        ]);
        $this->assertDatabaseMissing('help_responses', [
            'help_request_id' => $helpRequest->id,
            'user_id' => $author->id,
        ]);
        $this->assertDatabaseHas('help_requests', [
            'id' => $helpRequest->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_academic_resource_ownership_cannot_be_overridden_from_request(): void
    {
        Storage::fake('private');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post(route('resources.store'), [
            'user_id' => $other->id,
            'title' => 'Ownership notes',
            'description' => 'A sufficiently detailed description of the notes.',
            'category' => 'Notes',
            'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $resource = AcademicResource::query()->where('title', 'Ownership notes')->firstOrFail();

        $this->assertSame($owner->id, $resource->user_id);
        $this->assertNotSame($other->id, $resource->user_id);
        Storage::disk('private')->assertExists($resource->file_path);
    }

    public function test_appreciation_ownership_cannot_be_overridden_from_request(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();

        $this->actingAs($sender)->post(route('appreciations.store'), [
            'sender_id' => $recipient->id,
            'recipient_id' => $recipient->id,
            'message' => 'Thanks for the clear explanation.',
        ])->assertRedirect();

        $this->assertDatabaseHas('appreciations', [
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
        ]);
        $this->assertDatabaseMissing('appreciations', [
            'sender_id' => $recipient->id,
            'recipient_id' => $recipient->id,
        ]);
    }

    public function test_appreciation_cannot_target_self(): void
    {
        $sender = User::factory()->create();

        $this->actingAs($sender)->post(route('appreciations.store'), [
            'recipient_id' => $sender->id,
            'message' => 'Thanks to myself.',
        ])->assertSessionHasErrors('recipient_id');

        $this->assertDatabaseMissing('appreciations', [
            'sender_id' => $sender->id,
            'recipient_id' => $sender->id,
        ]);
    }

    public function test_database_seeder_keeps_demo_data_outside_local(): void
    {
        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['email' => 'maria@konekta.test']);
    }
}
