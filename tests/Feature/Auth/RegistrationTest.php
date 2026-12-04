<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('School Level')
            ->assertSee('Elementary')
            ->assertSee('High School')
            ->assertSee('Senior High School')
            ->assertSee('College')
            ->assertDontSee('Year level')
            ->assertDontSee('Section (optional)');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'test@example.com',
            'school_level' => 'College',
            'school_name' => 'State University',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'school_level' => 'College',
            'school_name' => 'State University',
        ]);
    }

    public function test_school_level_is_required_and_supports_all_four_levels(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Missing Level',
            'email' => 'missing-level@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('school_level');

        $this->post(route('register.store'), [
            'name' => 'Invalid Level',
            'email' => 'invalid-level@example.com',
            'school_level' => 'Graduate School',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('school_level');

        foreach (['Elementary', 'High School', 'Senior High School', 'College'] as $index => $level) {
            $email = "student{$index}@example.com";
            $this->post(route('register.store'), [
                'name' => "Student {$index}",
                'email' => $email,
                'school_level' => $level,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

            $this->assertDatabaseHas('users', [
                'email' => $email,
                'school_level' => $level,
            ]);

            $this->post(route('logout'));
        }
    }
}
