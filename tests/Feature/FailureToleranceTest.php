<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Guards the promise that a broken mailer, queue or storage disk never turns a
 * page or the login form into an HTTP 500.
 */
class FailureToleranceTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_public_pages_survive_mail_queue_and_storage_failures(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 1,
            'queue.default' => 'redis',
            'database.redis.default.host' => '127.0.0.1',
            'database.redis.default.port' => 1,
            'filesystems.disks.private.root' => storage_path('app/broken-private-disk'),
        ]);

        foreach ([
            'home',
            'login',
            'register',
            'password.request',
            'contact',
            'requests.index',
            'resources.index',
        ] as $name) {
            $this->get(route($name))->assertOk("GET [{$name}] must not fail when mail, queue and storage are broken.");
        }

        $user = User::factory()->create(['password' => bcrypt('password')]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_forgot_password_shows_a_safe_error_when_mail_delivery_fails(): void
    {
        $user = User::factory()->create();
        $secret = 'SMTP_PASS=private-test-value';

        Log::spy();
        Mail::shouldReceive('mailer')->once()->andThrow(new \RuntimeException($secret));

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        Log::shouldHaveReceived('warning')->once()->with(
            'Password reset email delivery failed.',
            \Mockery::on(fn (array $context) => $context['user_id'] === $user->id
                && $context['exception_class'] === \RuntimeException::class
                && ! array_key_exists('exception', $context)),
        );

        $this->get(route('password.request'))
            ->assertOk()
            ->assertDontSee($secret);
    }

    public function test_resource_pages_degrade_gracefully_when_storage_is_broken(): void
    {
        config(['filesystems.disks.private.root' => storage_path('app/broken-private-disk')]);

        $user = User::factory()->create();

        $resource = AcademicResource::forceCreate([
            'user_id' => $user->id,
            'title' => 'Storage failure resource',
            'description' => 'A resource whose files cannot be reached.',
            'category' => 'Notes',
            'file_path' => 'academic-resources/unreachable.pdf',
            'original_file_name' => 'unreachable.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        $this->actingAs($user)->get(route('resources.index'))->assertOk();

        $this->actingAs($user)
            ->get(route('resources.preview', $resource))
            ->assertOk()
            ->assertSee('File unavailable');

        $this->actingAs($user)
            ->get(route('resources.download', $resource))
            ->assertOk()
            ->assertSee('File unavailable');
    }
}
