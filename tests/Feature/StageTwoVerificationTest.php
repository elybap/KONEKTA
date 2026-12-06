<?php

namespace Tests\Feature;

use App\Mail\KonektaMailTestMessage;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\Request;
use Tests\TestCase;

class StageTwoVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_email_has_branded_content_and_a_temporary_signed_url(): void
    {
        $user = User::factory()->unverified()->create();
        $notification = new VerifyEmailNotification();
        $message = $notification->toMail($user);

        $this->assertSame('Verify your KONEKTA account', $message->subject);
        $this->assertSame('KONEKTA', $message->from[1]);
        $this->assertSame(config('mail.from.address'), $message->from[0]);
        $this->assertSame('emails.verify-account', $message->view['html']);
        $this->assertSame('emails.verify-account-text', $message->view['text']);
        $this->assertSame(60, $message->viewData['expiresMinutes']);
        $this->assertTrue(URL::hasValidSignature(Request::create($message->viewData['url'])));
        $this->assertFalse($notification instanceof \Illuminate\Contracts\Queue\ShouldQueue);
    }

    public function test_verification_email_html_and_plain_text_views_render(): void
    {
        config(['mail.default' => 'array']);
        $user = User::factory()->unverified()->create();

        Notification::sendNow($user, new VerifyEmailNotification());

        $sent = Mail::mailer('array')->getSymfonyTransport()->messages();
        $email = $sent->first()->getOriginalMessage();
        $this->assertStringContainsString('VERIFY MY EMAIL', $email->getHtmlBody());
        $this->assertStringContainsString('background:#f5f23a;color:#0a1f55', $email->getHtmlBody());
        $this->assertStringContainsString('expires in 60 minutes', $email->getHtmlBody());
        $this->assertStringContainsString('Verify your email address', $email->getTextBody());
        $this->assertStringContainsString('cid:', $email->getHtmlBody());
    }

    public function test_signed_link_verifies_without_authentication_and_notifies_in_app(): void
    {
        $user = User::factory()->unverified()->create();
        Event::fake([Verified::class]);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'Your email is verified. Welcome to KONEKTA!')
            ->assertSessionHas('email_verified_welcome', true);

        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'App\\Notifications\\AccountVerifiedNotification',
        ]);
        Event::assertDispatched(Verified::class);
    }

    public function test_tampered_and_expired_verification_links_show_resend_page(): void
    {
        $user = User::factory()->unverified()->create();
        $tampered = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1('different@example.test'),
        ]);
        $this->get($tampered)->assertOk()->assertSee('This link is not valid')->assertSee('Resend verification email');

        $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($expired)->assertOk()->assertSee('This link expired')->assertSee('Resend verification email');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_already_verified_link_shows_friendly_page_and_does_not_repeat_notification(): void
    {
        $user = User::factory()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertOk()->assertSee('Your email is verified')->assertSee('Resend verification email');
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_guest_can_resend_verification_with_a_throttle(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('verification.resend'), ['email' => $user->email])->assertRedirect();
        }
        $this->post(route('verification.resend'), ['email' => $user->email])->assertTooManyRequests();

        Notification::assertSentTo($user, VerifyEmailNotification::class, 6);
    }

    public function test_resend_does_not_send_to_an_already_verified_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('verification.resend'), ['email' => $user->email])->assertRedirect();

        Notification::assertNothingSent();
    }

    public function test_authenticated_resend_shows_delivery_success_for_the_account_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get(route('verification.notice'))->assertOk();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('verification_delivery', 'sent');

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSeeText('Verification email sent to '.$user->email.'. Check your inbox and spam folder.');
    }

    public function test_mailer_failure_shows_safe_retry_message_and_logs_no_secret(): void
    {
        $user = User::factory()->unverified()->create();
        $secret = 'SMTP_PASS=private-test-value';
        Log::spy();
        Mail::shouldReceive('mailer')->once()->andThrow(new \RuntimeException($secret));
        $this->actingAs($user)->get(route('verification.notice'))->assertOk();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('verification_delivery', 'failed');

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSeeText('We couldn’t send your verification email right now. Please retry in a moment.')
            ->assertDontSee($secret);

        Log::shouldHaveReceived('warning')->once()->with(
            'Verification email delivery failed.',
            \Mockery::on(fn (array $context) => $context['user_id'] === $user->id
                && $context['exception_class'] === \RuntimeException::class
                && ! array_key_exists('exception', $context)),
        );
    }

    public function test_mail_test_command_reports_mail_configuration_and_sends_message(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1025]);

        $this->assertSame(0, Artisan::call('konekta:mail-test', ['email' => 'qa@example.test']));
        $output = Artisan::output();

        $this->assertStringContainsString('Mailer: smtp', $output);
        $this->assertStringContainsString('Host: 127.0.0.1', $output);
        $this->assertStringContainsString('Port: 1025', $output);
        Mail::assertSent(KonektaMailTestMessage::class, fn ($mail) => $mail->hasTo('qa@example.test'));
    }

    public function test_mail_test_command_reports_nodemailer_health_mode_and_message_id(): void
    {
        config([
            'mail.default' => 'nodemailer',
            'mail.mailers.nodemailer.service_url' => 'http://127.0.0.1:3001',
            'mail.mailers.nodemailer.token' => 'test-command-token-not-a-real-secret',
        ]);
        Http::fake([
            'http://127.0.0.1:3001/health' => Http::response(['ok' => true, 'smtp' => true, 'mode' => 'Mailpit'], 200),
            'http://127.0.0.1:3001/send' => Http::response(['ok' => true, 'messageId' => 'mail-test-message-id'], 200),
        ]);

        $this->assertSame(0, Artisan::call('konekta:mail-test', ['email' => 'qa@example.test']));
        $output = Artisan::output();

        $this->assertStringContainsString('Mailer: nodemailer', $output);
        $this->assertStringContainsString('Node service reachable: yes', $output);
        $this->assertStringContainsString('SMTP mode: Mailpit', $output);
        $this->assertStringContainsString('SMTP ready: yes', $output);
        $this->assertStringContainsString('Message ID: mail-test-message-id', $output);
        $this->assertStringContainsString('http://localhost:8025', $output);
        Http::assertSent(fn (HttpClientRequest $request) => str_ends_with($request->url(), '/send')
            && $request->hasHeader('Authorization', 'Bearer test-command-token-not-a-real-secret'));
    }
}
