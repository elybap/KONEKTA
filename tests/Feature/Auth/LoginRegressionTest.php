<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Regression coverage for the login 500 caused by a missing database and
 * database-backed sessions/cache tables, plus the deleted controller/views
 * that made route resolution fail.
 */
class LoginRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_works_when_sessions_are_stored_in_the_database(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertGreaterThanOrEqual(1, DB::table('sessions')->count(), 'The database session driver must persist a session row.');
    }

    public function test_student_is_redirected_to_the_student_dashboard(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->post(route('login.store'), [
            'email' => $student->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($student);
    }

    public function test_admin_is_redirected_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_wrong_password_shows_the_expected_friendly_error(): void
    {
        $user = User::factory()->create();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

        $this->assertGuest();
    }

    public function test_unverified_user_is_sent_to_the_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors(['email' => 'This account is inactive. Please contact an administrator.']);

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $payload = ['email' => 'throttle@konekta.test', 'password' => 'bad-password'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $payload)->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), $payload)->assertStatus(429);
    }

    public function test_remember_me_sets_a_remember_cookie(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $rememberCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => Str::startsWith($cookie->getName(), 'remember_web'));

        $this->assertNotNull($rememberCookie, 'Remember-me login should queue a remember cookie.');
    }

    public function test_every_route_controller_class_exists(): void
    {
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();

            if ($action === 'Closure') {
                continue;
            }

            $class = Str::contains($action, '@') ? Str::before($action, '@') : $action;

            $this->assertTrue(
                class_exists($class),
                sprintf('Route [%s] points to missing controller [%s].', $route->uri(), $class),
            );
        }
    }
}
