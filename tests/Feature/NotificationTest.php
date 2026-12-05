<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\Connection;
use App\Models\Conversation;
use App\Models\HelpRequest;
use App\Models\Love;
use App\Models\User;
use App\Notifications\LoveReceivedNotification;
use App\Notifications\SharedFileActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    // ----------------------------------------------------------------
    // Love notifications
    // ----------------------------------------------------------------

    public function test_love_notification_sent_to_profile_owner(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $sender = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($sender)->post(route('loves.toggle'), [
            'lovable_type' => 'profile',
            'lovable_id'   => $owner->id,
        ])->assertRedirect();

        Notification::assertSentTo($owner, LoveReceivedNotification::class, function ($n) use ($sender) {
            return $n->sender->id === $sender->id && $n->lovableType === 'profile';
        });
    }

    public function test_love_notification_not_sent_to_self(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('loves.toggle'), [
            'lovable_type' => 'profile',
            'lovable_id'   => $user->id,
        ])->assertRedirect(); // non-JSON returns redirect with validation errors

        Notification::assertNothingSent();
    }

    public function test_love_notification_not_sent_on_removal(): void
    {
        $owner = User::factory()->create();
        $sender = User::factory()->create(['email_verified_at' => now()]);

        // First toggle = love (sends a notification — count it)
        Notification::fake();
        $this->actingAs($sender)->post(route('loves.toggle'), [
            'lovable_type' => 'profile',
            'lovable_id'   => $owner->id,
        ]);
        // Mark that notification read so the dedup check sees it as read
        $owner->notifications()->update(['read_at' => now()]);

        // Second toggle = remove love → no new notification
        Notification::fake(); // fresh fake, nothing recorded yet
        $this->actingAs($sender)->post(route('loves.toggle'), [
            'lovable_type' => 'profile',
            'lovable_id'   => $owner->id,
        ]);

        Notification::assertNothingSent();
    }

    // ----------------------------------------------------------------
    // Shared file activity notifications
    // ----------------------------------------------------------------

    public function test_file_view_notification_sent_to_owner(): void
    {
        Notification::fake();
        Storage::fake('private');

        $owner = User::factory()->create();
        $viewer = User::factory()->create(['email_verified_at' => now()]);

        $file = UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf');
        Storage::disk('private')->put('academic-resources/notes.pdf', $file->get());

        $resource = AcademicResource::forceCreate([
            'user_id'            => $owner->id,
            'title'              => 'Networking Activity 2',
            'description'        => 'Test resource',
            'category'           => 'Other',
            'file_path'          => 'academic-resources/notes.pdf',
            'original_file_name' => 'notes.pdf',
            'mime_type'          => 'application/pdf',
            'file_size'          => 50 * 1024,
        ]);

        $this->actingAs($viewer)
            ->get(route('resources.preview', $resource));

        Notification::assertSentTo($owner, SharedFileActivityNotification::class, function ($n) use ($viewer, $resource) {
            return $n->actor->id === $viewer->id
                && $n->resource->id === $resource->id
                && $n->action === 'viewed';
        });
    }

    public function test_file_view_notification_not_sent_to_own_file(): void
    {
        Notification::fake();
        Storage::fake('private');

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $file = UploadedFile::fake()->create('mine.pdf', 50, 'application/pdf');
        Storage::disk('private')->put('academic-resources/mine.pdf', $file->get());

        $resource = AcademicResource::forceCreate([
            'user_id'            => $owner->id,
            'title'              => 'My Resource',
            'description'        => '',
            'category'           => 'Other',
            'file_path'          => 'academic-resources/mine.pdf',
            'original_file_name' => 'mine.pdf',
            'mime_type'          => 'application/pdf',
            'file_size'          => 50 * 1024,
        ]);

        $this->actingAs($owner)
            ->get(route('resources.preview', $resource));

        Notification::assertNothingSent();
    }

    // ----------------------------------------------------------------
    // Appreciation and help response notifications
    // ----------------------------------------------------------------

    public function test_appreciation_creates_notification_with_recipient_profile_link(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();

        $this->actingAs($sender)->post(route('appreciations.store'), [
            'recipient_id' => $recipient->id,
            'message'      => 'Thanks for explaining that clearly',
        ])->assertRedirect();

        $notification = $recipient->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('appreciation', $notification->data['type']);
        $this->assertSame(route('profile.show', $recipient), $notification->data['link']);
    }

    public function test_help_response_creates_notification_with_request_link(): void
    {
        $owner = User::factory()->create();
        $responder = User::factory()->create();

        $helpRequest = HelpRequest::forceCreate([
            'user_id'     => $owner->id,
            'title'       => 'Need help with arrays',
            'subject'     => 'Programming',
            'description' => 'I need a detailed explanation of array indexing.',
            'status'      => 'open',
        ]);

        $this->actingAs($responder)->post(route('requests.respond', $helpRequest), [
            'response' => 'Use a range based on the list length.',
        ])->assertRedirect();

        $notification = $owner->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('response', $notification->data['type']);
        $this->assertSame(route('requests.show', $helpRequest), $notification->data['link']);
    }

    // ----------------------------------------------------------------
    // Notification read state
    // ----------------------------------------------------------------

    public function test_mark_all_notifications_read(): void
    {
        $user = User::factory()->create();

        // Seed two notifications
        $user->notify(new LoveReceivedNotification(
            User::factory()->create(),
            'profile'
        ));
        $user->notify(new LoveReceivedNotification(
            User::factory()->create(),
            'profile'
        ));

        $this->assertSame(2, $user->unreadNotifications()->count());

        $this->actingAs($user)
            ->post(route('notifications.readAll'))
            ->assertRedirect();

        $user->refresh();
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_mark_single_notification_read_and_redirect(): void
    {
        $owner = User::factory()->create();
        $sender = User::factory()->create();

        $owner->notify(new LoveReceivedNotification($sender, 'profile'));
        $notification = $owner->unreadNotifications()->first();

        $this->assertNotNull($notification);

        $this->actingAs($owner)
            ->patch(route('notifications.markRead', $notification->id))
            ->assertRedirect();

        $notification->refresh();
        $this->assertNotNull($notification->read_at);
    }
}
