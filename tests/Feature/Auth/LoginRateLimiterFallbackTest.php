<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Cache\FailoverStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Rate-limited routes must keep working when the default cache store is down.
 * Production hit a 500 on POST /login because the database cache table was
 * unavailable before validation could run.
 */
class LoginRateLimiterFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_rate_limiter_uses_a_writable_file_fallback(): void
    {
        $this->assertSame('limiter-failover', config('cache.limiter'));
        $this->assertSame(['database', 'limiter-file'], config('cache.stores.limiter-failover.stores'));
        $this->assertTrue(is_writable(sys_get_temp_dir()), 'The system temp directory must be writable for the rate limiter fallback.');

        $key = 'konekta-limiter-'.uniqid();
        $store = Cache::store('limiter-file');

        $store->put($key, 'ok', 60);

        $this->assertSame('ok', $store->get($key));

        $store->forget($key);
    }

    public function test_failover_store_uses_file_when_the_database_cache_table_is_missing(): void
    {
        config([
            'cache.stores.broken-database' => [
                'driver' => 'database',
                'connection' => null,
                'table' => 'missing_cache_table',
            ],
        ]);

        $failover = new FailoverStore(
            app('cache'),
            app('events'),
            ['broken-database', 'limiter-file'],
        );

        $key = 'konekta-failover-'.uniqid();

        $failover->put($key, 'ok', 60);

        $this->assertSame('ok', $failover->get($key));

        $failover->forget($key);
    }

    public function test_login_returns_a_redirect_instead_of_500_when_the_cache_table_is_missing(): void
    {
        $this->breakDatabaseCacheStore();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'nobody@example.invalid',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_valid_login_still_works_when_the_cache_table_is_missing(): void
    {
        $this->breakDatabaseCacheStore();

        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    private function breakDatabaseCacheStore(): void
    {
        config([
            'cache.stores.database.table' => 'missing_cache_table',
            'cache.limiter' => 'limiter-failover',
        ]);

        // The named limiters registered by FortifyServiceProvider live on the
        // RateLimiter singleton, so keep that instance and only reset the
        // backing store. The failover store resolves backing stores lazily.
        Cache::forgetDriver('database');
    }
}
