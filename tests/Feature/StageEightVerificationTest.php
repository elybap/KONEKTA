<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\Love;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageEightVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_dry_run_preserves_data_and_only_lists_missing_files(): void
    {
        Storage::fake('private');
        $owner = User::factory()->create();
        $existing = AcademicResource::forceCreate([
            'user_id' => $owner->id, 'title' => 'Existing file row', 'description' => 'A valid resource description.',
            'category' => 'Notes', 'file_path' => 'academic-resources/present.txt', 'original_file_name' => 'present.txt',
            'mime_type' => 'text/plain', 'file_size' => 7,
        ]);
        $missing = AcademicResource::forceCreate([
            'user_id' => $owner->id, 'title' => 'Missing file row', 'description' => 'Another valid description.',
            'category' => 'Notes', 'file_path' => 'academic-resources/missing.txt', 'original_file_name' => 'missing.txt',
            'mime_type' => 'text/plain', 'file_size' => 0,
        ]);
        Storage::disk('private')->put($existing->file_path, 'present');

        $this->assertSame(0, Artisan::call('resources:prune-missing', ['--dry-run' => true]));
        $output = Artisan::output();

        $this->assertStringContainsString('Missing file row', $output);
        $this->assertStringNotContainsString('Existing file row', $output);
        $this->assertDatabaseHas('academic_resources', ['id' => $existing->id]);
        $this->assertDatabaseHas('academic_resources', ['id' => $missing->id]);
        Storage::disk('private')->assertExists($existing->file_path);
    }

    public function test_admin_cannot_clear_resource_description_during_edit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id, 'title' => 'Study notes', 'description' => 'A detailed existing description.',
            'category' => 'Notes', 'file_path' => 'academic-resources/notes.txt', 'original_file_name' => 'notes.txt',
            'mime_type' => 'text/plain', 'file_size' => 10,
        ]);

        $this->actingAs($admin)->put(route('admin.resources.update', $resource), [
            'title' => $resource->title, 'description' => '', 'category' => $resource->category,
        ])->assertSessionHasErrors('description');

        $this->assertSame('A detailed existing description.', $resource->fresh()->description);
    }

    public function test_database_rejects_duplicate_loves_for_the_same_user_and_target(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id, 'title' => 'Shared notes', 'description' => 'A detailed shared resource description.',
            'category' => 'Notes', 'file_path' => 'academic-resources/shared.txt', 'original_file_name' => 'shared.txt',
            'mime_type' => 'text/plain', 'file_size' => 10,
        ]);
        $love = ['user_id' => $user->id, 'lovable_type' => 'resource', 'lovable_id' => $resource->id];
        Love::create($love);

        try {
            Love::create($love);
            $this->fail('The loves unique constraint should reject a duplicate.');
        } catch (QueryException) {
            $this->assertDatabaseCount('loves', 1);
        }
    }

    public function test_admin_profile_displays_administrator_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'course' => null]);

        $this->get(route('profile.show', $admin))
            ->assertOk()
            ->assertSee('Administrator profile')
            ->assertSeeText('Administrator');
    }
}
