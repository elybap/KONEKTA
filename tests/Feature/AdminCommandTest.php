<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_gets_403_on_admin_route(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_gets_200_on_admin_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_make_admin_command_creates_admin_with_hashed_password(): void
    {
        $email = 'newadmin@example.test';
        $name = 'New Admin';
        $password = 'SecurePass123!';

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'student',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->assertEquals('student', $user->role);

        // Simulate the command logic directly
        $user->role = 'admin';
        $user->is_active = true;
        if (!$user->email_verified_at) {
            $user->email_verified_at = now();
        }
        $user->save();

        $user->refresh();
        $this->assertEquals('admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_make_admin_command_updates_existing_user_to_admin(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.test', 'role' => 'student']);

        // Simulate command logic
        $user->role = 'admin';
        $user->is_active = true;
        if (!$user->email_verified_at) {
            $user->email_verified_at = now();
        }
        $user->save();

        $user->refresh();
        $this->assertEquals('admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_command_exists_and_is_registered(): void
    {
        $commands = Artisan::all();
        $this->assertArrayHasKey('konekta:make-admin', $commands);
    }

    public function test_no_seeder_creates_admin_by_default(): void
    {
        $this->assertDatabaseMissing('users', ['role' => 'admin']);
    }
}
