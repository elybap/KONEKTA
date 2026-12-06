<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\Conversation;
use App\Models\HelpRequest;
use App\Models\HelpResponse;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Permanent safety net for the whole application surface.
 *
 * Every application GET route is requested as a guest, an unverified student,
 * a verified student and an admin. The suite also exercises the critical
 * flows: Blade compilation, uploads/downloads/previews, login throttling,
 * remember-me, email verification and cross-user authorization.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $other;

    private User $unverified;

    private User $inactive;

    private User $admin;

    private HelpRequest $helpRequest;

    private HelpResponse $helpResponse;

    private AcademicResource $resource;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::disk('private')->put('request-attachments/smoke.txt', 'smoke attachment body');
        Storage::disk('private')->put('academic-resources/smoke.pdf', '%PDF-1.4 smoke resource');

        $this->student = User::factory()->create(['role' => 'student']);
        $this->other = User::factory()->create(['role' => 'student']);
        $this->unverified = User::factory()->unverified()->create(['role' => 'student']);
        $this->inactive = User::factory()->create(['role' => 'student', 'is_active' => false]);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->helpRequest = HelpRequest::forceCreate([
            'user_id' => $this->student->id,
            'title' => 'Smoke test help request',
            'subject' => 'Math',
            'description' => 'A request created for the permanent smoke test.',
            'status' => 'open',
            'attachment' => 'request-attachments/smoke.txt',
            'attachment_original_name' => 'smoke.txt',
            'attachment_mime' => 'text/plain',
            'attachment_size' => 21,
        ]);

        $this->helpResponse = new HelpResponse(['response' => 'A smoke test answer.']);
        $this->helpResponse->help_request_id = $this->helpRequest->id;
        $this->helpResponse->user_id = $this->other->id;
        $this->helpResponse->save();

        $this->resource = AcademicResource::forceCreate([
            'user_id' => $this->student->id,
            'title' => 'Smoke test resource',
            'description' => 'A resource created for the permanent smoke test.',
            'category' => 'Notes',
            'file_path' => 'academic-resources/smoke.pdf',
            'original_file_name' => 'smoke.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 22,
        ]);

        $this->conversation = Conversation::findOrCreateBetween($this->student, $this->other);
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>}>
     */
    private function applicationGetRoutes(): array
    {
        return [
            'home' => ['home', []],
            'about' => ['about', []],
            'how-it-works' => ['how-it-works', []],
            'access' => ['access', []],
            'free-access' => ['free-access', []],
            'contact' => ['contact', []],
            'style-guide' => ['style-guide', []],
            'requests.index' => ['requests.index', []],
            'requests.show' => ['requests.show', ['helpRequest' => $this->helpRequest]],
            'resources.index' => ['resources.index', []],
            'resources.preview' => ['resources.preview', ['resource' => $this->resource]],
            'resources.preview.inline' => ['resources.preview.inline', ['resource' => $this->resource]],
            'resources.presentation-preview.inline' => ['resources.presentation-preview.inline', ['resource' => $this->resource]],
            'resources.download' => ['resources.download', ['resource' => $this->resource]],
            'requests.attachments.preview' => ['requests.attachments.preview', ['helpRequest' => $this->helpRequest]],
            'requests.attachments.preview.inline' => ['requests.attachments.preview.inline', ['helpRequest' => $this->helpRequest]],
            'requests.attachments.download' => ['requests.attachments.download', ['helpRequest' => $this->helpRequest]],
            'students.index' => ['students.index', []],
            'profile.show' => ['profile.show', ['user' => $this->other]],
            'profile.edit.public' => ['profile.edit.public', ['user' => $this->student]],
            'dashboard' => ['dashboard', []],
            'connections.index' => ['connections.index', []],
            'messages.index' => ['messages.index', []],
            'messages.show' => ['messages.show', ['conversation' => $this->conversation]],
            'profile.edit' => ['profile.edit', []],
            'appearance.edit' => ['appearance.edit', []],
            'security.edit' => ['security.edit', []],
            'login' => ['login', []],
            'register' => ['register', []],
            'password.request' => ['password.request', []],
            'password.reset' => ['password.reset', ['token' => 'dummy-token']],
            'verification.notice' => ['verification.notice', []],
            'verification.verify' => ['verification.verify', [
                'id' => $this->unverified->id,
                'hash' => sha1($this->unverified->getEmailForVerification()),
            ]],
            'two-factor.login' => ['two-factor.login', []],
            'password.confirm' => ['password.confirm', []],
            'password.confirmation' => ['password.confirmation', []],
            'two-factor.qr-code' => ['two-factor.qr-code', []],
            'two-factor.recovery-codes' => ['two-factor.recovery-codes', []],
            'two-factor.secret-key' => ['two-factor.secret-key', []],
            'passkey.confirm-options' => ['passkey.confirm-options', []],
            'passkey.login-options' => ['passkey.login-options', []],
            'passkey.registration-options' => ['passkey.registration-options', []],
            'admin.dashboard' => ['admin.dashboard', []],
            'admin.appreciations.index' => ['admin.appreciations.index', []],
            'admin.feedback.index' => ['admin.feedback.index', []],
            'admin.help-requests.index' => ['admin.help-requests.index', []],
            'admin.help-requests.edit' => ['admin.help-requests.edit', ['helpRequest' => $this->helpRequest]],
            'admin.resources.index' => ['admin.resources.index', []],
            'admin.resources.edit' => ['admin.resources.edit', ['resource' => $this->resource]],
            'admin.responses.index' => ['admin.responses.index', []],
            'admin.responses.edit' => ['admin.responses.edit', ['response' => $this->helpResponse]],
            'admin.users.index' => ['admin.users.index', []],
            'admin.users.edit' => ['admin.users.edit', ['user' => $this->other]],
            'well-known.passkeys' => ['well-known.passkeys', []],
        ];
    }

    public function test_every_get_route_responds_without_server_errors_for_every_user_type(): void
    {
        $roles = [
            'guest' => null,
            'unverified' => $this->unverified,
            'student' => $this->student,
            'admin' => $this->admin,
        ];

        foreach ($roles as $role => $user) {
            if ($user !== null) {
                $this->actingAs($user);
            }

            foreach ($this->applicationGetRoutes() as $label => [$name, $params]) {
                $response = $this->get(route($name, $params));

                $this->assertLessThan(
                    500,
                    $response->getStatusCode(),
                    "GET [{$label}] as {$role} returned {$response->getStatusCode()}.",
                );
            }

            $this->get('/up')->assertOk();
        }
    }

    public function test_public_pages_are_reachable_for_guests(): void
    {
        foreach ([
            'home',
            'about',
            'how-it-works',
            'access',
            'free-access',
            'contact',
            'style-guide',
            'requests.index',
            'resources.index',
        ] as $name) {
            $this->get(route($name))->assertOk();
        }

        $this->get(route('requests.show', $this->helpRequest))->assertOk();
        $this->get(route('profile.show', $this->other))->assertOk();
    }

    public function test_guests_are_redirected_from_authenticated_pages(): void
    {
        foreach ([
            'dashboard',
            'connections.index',
            'messages.index',
            'students.index',
            'profile.edit',
            'appearance.edit',
            'security.edit',
            'password.confirm',
        ] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_unverified_users_are_sent_to_the_verification_notice(): void
    {
        foreach ([
            'dashboard',
            'connections.index',
            'messages.index',
            'students.index',
            'profile.edit',
            'appearance.edit',
        ] as $name) {
            $this->actingAs($this->unverified)
                ->get(route($name))
                ->assertRedirect(route('verification.notice'));
        }
    }

    public function test_verified_students_can_reach_student_pages(): void
    {
        foreach ([
            'dashboard',
            'connections.index',
            'messages.index',
            'students.index',
            'profile.edit',
            'appearance.edit',
        ] as $name) {
            $this->actingAs($this->student)->get(route($name))->assertOk();
        }

        $this->actingAs($this->student)
            ->get(route('profile.edit.public', $this->student))
            ->assertOk();
    }

    public function test_students_cannot_reach_admin_pages(): void
    {
        foreach ([
            'admin.dashboard',
            'admin.appreciations.index',
            'admin.feedback.index',
            'admin.help-requests.index',
            'admin.resources.index',
            'admin.responses.index',
            'admin.users.index',
        ] as $name) {
            $this->actingAs($this->student)->get(route($name))->assertForbidden();
        }

        $this->actingAs($this->student)
            ->get(route('admin.users.edit', $this->other))
            ->assertForbidden();
    }

    public function test_admin_can_reach_every_admin_page(): void
    {
        foreach ([
            'admin.dashboard',
            'admin.appreciations.index',
            'admin.feedback.index',
            'admin.help-requests.index',
            'admin.resources.index',
            'admin.responses.index',
            'admin.users.index',
        ] as $name) {
            $this->actingAs($this->admin)->get(route($name))->assertOk();
        }

        $this->actingAs($this->admin)
            ->get(route('admin.help-requests.edit', $this->helpRequest))
            ->assertOk();
        $this->actingAs($this->admin)
            ->get(route('admin.resources.edit', $this->resource))
            ->assertOk();
        $this->actingAs($this->admin)
            ->get(route('admin.responses.edit', $this->helpResponse))
            ->assertOk();
        $this->actingAs($this->admin)
            ->get(route('admin.users.edit', $this->other))
            ->assertOk();
    }

    public function test_a_student_cannot_edit_another_students_profile_or_content(): void
    {
        $this->actingAs($this->other)
            ->get(route('profile.edit.public', $this->student))
            ->assertForbidden();

        $this->actingAs($this->other)
            ->delete(route('requests.destroy', $this->helpRequest))
            ->assertForbidden();

        $this->actingAs($this->other)
            ->delete(route('resources.destroy', $this->resource))
            ->assertForbidden();
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $this->inactive->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $payload = ['email' => 'throttle@konekta.test', 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $payload)->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), $payload)->assertStatus(429);
    }

    public function test_remember_me_issues_a_remember_cookie(): void
    {
        $response = $this->post(route('login.store'), [
            'email' => $this->student->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));

        $rememberCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web'));

        $this->assertNotNull($rememberCookie, 'A successful remember-me login must set a remember cookie.');
    }

    public function test_a_signed_verification_link_verifies_the_user(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->get($url)
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_invalid_verification_link_shows_a_friendly_page(): void
    {
        $this->get(route('verification.verify', [
            'id' => $this->unverified->id,
            'hash' => 'not-the-right-hash',
        ]))
            ->assertOk()
            ->assertSee('This link is not valid.');
    }

    public function test_unverified_users_can_request_a_new_verification_email(): void
    {
        Notification::fake();

        $this->post(route('verification.resend'), ['email' => $this->unverified->email])
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertSentTo($this->unverified, VerifyEmailNotification::class);
    }

    public function test_resource_upload_preview_download_and_delete_flow(): void
    {
        $this->actingAs($this->student)
            ->post(route('resources.store'), [
                'title' => 'Smoke uploaded notes',
                'description' => 'Notes uploaded by the permanent smoke test suite.',
                'category' => 'Notes',
                'file' => UploadedFile::fake()->createWithContent('smoke-notes.txt', 'smoke resource body'),
            ])
            ->assertRedirect(route('resources.index'));

        $resource = AcademicResource::where('title', 'Smoke uploaded notes')->firstOrFail();

        Storage::disk('private')->assertExists($resource->file_path);

        $this->actingAs($this->student)
            ->get(route('resources.preview', $resource))
            ->assertOk()
            ->assertSee('smoke');

        $this->actingAs($this->student)
            ->get(route('resources.download', $resource))
            ->assertOk()
            ->assertHeader('Content-Disposition');

        $this->actingAs($this->student)
            ->delete(route('resources.destroy', $resource))
            ->assertRedirect();

        $this->assertDatabaseMissing('academic_resources', ['id' => $resource->id]);
        Storage::disk('private')->assertMissing($resource->file_path);
    }

    public function test_help_request_attachment_preview_download_and_delete_flow(): void
    {
        $this->actingAs($this->student)
            ->post(route('requests.store'), [
                'title' => 'Smoke request with attachment',
                'subject' => 'Programming',
                'description' => 'A request submitted by the permanent smoke test suite.',
                'attachment' => UploadedFile::fake()->createWithContent('smoke-request.txt', 'smoke attachment body'),
            ])
            ->assertRedirect();

        $request = HelpRequest::where('title', 'Smoke request with attachment')->firstOrFail();

        Storage::disk('private')->assertExists($request->attachment);

        $this->actingAs($this->student)
            ->get(route('requests.attachments.preview', $request))
            ->assertOk()
            ->assertSee('smoke');

        $this->actingAs($this->student)
            ->get(route('requests.attachments.preview.inline', $request))
            ->assertNotFound();

        $this->actingAs($this->student)
            ->get(route('requests.attachments.download', $request))
            ->assertOk()
            ->assertHeader('Content-Disposition');

        $this->actingAs($this->student)
            ->delete(route('requests.destroy', $request))
            ->assertRedirect(route('requests.index'));

        $this->assertDatabaseMissing('help_requests', ['id' => $request->id]);
    }

    public function test_missing_files_show_a_friendly_unavailable_page(): void
    {
        $missing = AcademicResource::forceCreate([
            'user_id' => $this->student->id,
            'title' => 'Missing smoke file',
            'description' => 'This row deliberately points at a file that does not exist.',
            'category' => 'Notes',
            'file_path' => 'academic-resources/does-not-exist.pdf',
            'original_file_name' => 'does-not-exist.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        $this->actingAs($this->student)
            ->get(route('resources.preview', $missing))
            ->assertOk()
            ->assertSee('File unavailable');

        $this->actingAs($this->student)
            ->get(route('resources.download', $missing))
            ->assertOk()
            ->assertSee('File unavailable');
    }

    public function test_upload_routes_are_throttled(): void
    {
        $payload = [
            'title' => 'Throttle smoke request',
            'subject' => 'Math',
            'description' => 'A request created while checking the upload rate limit.',
        ];

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($this->student)
                ->post(route('requests.store'), $payload)
                ->assertRedirect();
        }

        $this->actingAs($this->student)
            ->post(route('requests.store'), $payload)
            ->assertStatus(429);
    }

    public function test_every_blade_template_compiles_and_the_view_cache_builds(): void
    {
        $compiler = Blade::getFacadeRoot();

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $compiler->compileString(File::get($file->getPathname()));
        }

        $this->assertSame(0, Artisan::call('view:cache'), 'php artisan view:cache must succeed.');
    }
}
