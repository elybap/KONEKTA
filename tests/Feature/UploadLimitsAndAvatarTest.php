<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadLimitsAndAvatarTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_resource_exactly_at_limit_is_accepted(): void
    {
        Storage::fake('private');
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->post(route('resources.store'), [
            'title' => 'At limit',
            'description' => 'A description that is comfortably over twenty characters.',
            'category' => 'Notes',
            'file' => UploadedFile::fake()->create('notes.pdf', 4096, 'application/pdf'),
        ]);

        $response->assertRedirect(route('resources.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_resources', ['title' => 'At limit']);
    }

    public function test_resource_above_limit_is_rejected_with_real_limit(): void
    {
        Storage::fake('private');
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->post(route('resources.store'), [
            'title' => 'Too big',
            'description' => 'A description that is comfortably over twenty characters.',
            'category' => 'Notes',
            'file' => UploadedFile::fake()->create('big.pdf', 4097, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('file');
        $response->assertSessionHasErrors(['file' => 'The file must be 4 MB or smaller.']);
    }

    public function test_avatar_above_limit_is_rejected_with_real_limit(): void
    {
        Storage::fake('public');
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'school_level' => $user->school_level,
            'school_name' => $user->school_name,
            'bio' => $user->bio,
            'avatar' => UploadedFile::fake()->create('big.jpg', 2049, 'image/jpeg'),
        ]);

        $response->assertSessionHasErrors(['avatar' => 'The profile picture must be 2 MB or smaller.']);
    }

    public function test_valid_avatar_is_saved_and_rendered(): void
    {
        Storage::fake('public');
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'school_level' => $user->school_level,
            'school_name' => $user->school_name,
            'bio' => $user->bio,
            'avatar' => UploadedFile::fake()->create('me.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('profile.show', $user));
        $response->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->profile_picture);
        $this->assertStringStartsWith('avatars/', $user->profile_picture);
        Storage::disk('public')->assertExists($user->profile_picture);

        $this->actingAs($user)->get(route('profile.show', $user))
            ->assertOk()
            ->assertSee('avatars/'.basename($user->profile_picture), false);
    }

    public function test_invalid_avatar_type_is_rejected(): void
    {
        Storage::fake('public');
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'school_level' => $user->school_level,
            'school_name' => $user->school_name,
            'bio' => $user->bio,
            'avatar' => UploadedFile::fake()->create('doc.txt', 10, 'text/plain'),
        ]);

        $response->assertSessionHasErrors('avatar');
    }

    public function test_missing_avatar_file_shows_initials_fallback(): void
    {
        Storage::fake('public');
        $user = $this->verifiedUser();
        $user->update(['profile_picture' => 'avatars/missing.png']);

        $this->actingAs($user)->get(route('profile.show', $user))
            ->assertOk()
            ->assertSee($user->initials())
            ->assertDontSee('avatars/missing.png', false);
    }
}