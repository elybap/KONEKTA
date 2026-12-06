<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReleaseReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_notice_shows_delivery_copy_and_hides_mailpit_outside_local(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSeeText('Verification email sent to '.$user->email.'. Check your inbox and spam folder.')
            ->assertDontSee('localhost:8025')
            ->assertDontSee('Mailpit');
    }

    public function test_verification_notice_never_shows_mailpit_hint(): void
    {
        $this->app['env'] = 'local';
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertDontSee('localhost:8025')
            ->assertDontSee('Mailpit');
    }

    public function test_guest_resend_shows_success_message_and_sends_notification(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->post(route('verification.resend'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('success', 'If that address belongs to an account that needs verification, a new link will be sent.');

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_guest_resend_shows_friendly_error_when_delivery_fails(): void
    {
        $user = User::factory()->unverified()->create();
        Mail::shouldReceive('mailer')->once()->andThrow(new \RuntimeException('smtp delivery failed'));

        $this->post(route('verification.resend'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
    }

    public function test_demo_seeder_is_skipped_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['email' => 'maria@konekta.test']);
    }

    public function test_demo_seeder_marks_users_verified(): void
    {
        Storage::fake('private');

        $this->seed(\Database\Seeders\DemoSeeder::class);

        $user = User::query()->where('email', 'maria@konekta.test')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_unknown_path_returns_branded_404(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('KONEKTA');
    }

    public function test_free_access_route_is_available(): void
    {
        $this->get('/free-access')
            ->assertOk()
            ->assertSee('Free for every student');
    }
}
