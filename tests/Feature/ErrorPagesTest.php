<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_not_found_page_is_branded_and_helpful(): void
    {
        $response = $this->get('/this-page-does-not-exist-'.uniqid());

        $response->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('KONEKTA')
            ->assertSee('Back to home');
    }

    public function test_forbidden_page_is_rendered(): void
    {
        Route::get('/__error/403', fn () => abort(403));

        $this->get('/__error/403')
            ->assertForbidden()
            ->assertSee('Access denied')
            ->assertSee('KONEKTA');
    }

    public function test_expired_session_page_is_rendered(): void
    {
        Route::get('/__error/419', fn () => abort(419));

        $this->get('/__error/419')
            ->assertStatus(419)
            ->assertSee('Your session expired')
            ->assertSee('Sign in again');
    }

    public function test_too_many_requests_page_is_rendered(): void
    {
        Route::get('/__error/429', fn () => abort(429));

        $this->get('/__error/429')
            ->assertStatus(429)
            ->assertSee('Slow down a little')
            ->assertSee('Back to home');
    }

    public function test_server_error_page_hides_exception_details(): void
    {
        config(['app.debug' => false]);

        Route::get('/__error/500', function () {
            throw new \RuntimeException('Sensitive internal detail should never reach the user.');
        });

        $response = $this->get('/__error/500');

        $response->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertSee('KONEKTA')
            ->assertDontSee('Sensitive internal detail')
            ->assertDontSee('RuntimeException');
    }

    public function test_every_custom_error_view_renders(): void
    {
        foreach (['403', '404', '419', '429', '500'] as $code) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString('KONEKTA', $html, "errors.{$code} should carry KONEKTA branding.");
            $this->assertStringContainsString('Back to home', $html, "errors.{$code} should offer a way home.");
            $this->assertStringNotContainsString('Exception', $html, "errors.{$code} should not leak exception details.");
        }
    }
}
