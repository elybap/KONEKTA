<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageFourStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_storage_info_lists_files_missing_references_and_orphans(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        $owner = User::factory()->create(['profile_picture' => 'avatars/missing.png']);
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id, 'title' => 'Present', 'description' => 'A detailed resource description.',
            'category' => 'Notes', 'file_path' => 'academic-resources/present.txt', 'original_file_name' => 'present.txt',
            'mime_type' => 'text/plain', 'file_size' => 7,
        ]);
        AcademicResource::forceCreate([
            'user_id' => $owner->id, 'title' => 'Missing', 'description' => 'Another resource description.',
            'category' => 'Notes', 'file_path' => 'academic-resources/missing.pdf', 'original_file_name' => 'missing.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 0,
        ]);
        HelpRequest::forceCreate([
            'user_id' => $owner->id, 'title' => 'Question', 'subject' => 'Math', 'description' => 'A detailed question for storage reporting.',
            'status' => 'open', 'attachment' => 'request-attachments/question.pdf',
            'attachment_original_name' => 'question.pdf', 'attachment_mime' => 'application/pdf', 'attachment_size' => 12,
        ]);

        Storage::disk('private')->put($resource->file_path, 'present');
        Storage::disk('private')->put('academic-resources/orphan.txt', 'orphan');
        Storage::disk('public')->put('avatars/orphan.png', 'avatar orphan');

        $this->assertSame(0, Artisan::call('konekta:storage-info'));
        $output = Artisan::output();

        $this->assertStringContainsString('Academic resources', $output);
        $this->assertStringContainsString('Help request attachments', $output);
        $this->assertStringContainsString('Profile avatars', $output);
        $this->assertStringContainsString('academic-resources/missing.pdf', $output);
        $this->assertStringContainsString('request-attachments/question.pdf', $output);
        $this->assertStringContainsString('avatars/missing.png', $output);
        $this->assertStringContainsString('academic-resources/orphan.txt', $output);
        $this->assertStringContainsString('avatars/orphan.png', $output);
        $this->assertDatabaseCount('academic_resources', 2);
        $this->assertDatabaseCount('help_requests', 1);
        Storage::disk('private')->assertExists($resource->file_path);
    }

    public function test_admin_resource_page_shows_relative_path_size_disk_status_and_loves(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $resource = AcademicResource::forceCreate([
            'user_id' => $student->id, 'title' => 'Admin details', 'description' => 'A detailed resource description.',
            'category' => 'Notes', 'file_path' => 'academic-resources/admin-details.pdf', 'original_file_name' => 'admin-details.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 2048,
        ]);
        Storage::disk('private')->put($resource->file_path, 'pdf');

        $this->actingAs($admin)->get(route('admin.resources.index'))
            ->assertOk()
            ->assertSee('Stored path')
            ->assertSee('academic-resources/admin-details.pdf')
            ->assertSee('2.0 KB')
            ->assertSee('On disk')
            ->assertSee('Love 0');

        $this->actingAs($student)->get(route('admin.resources.index'))->assertForbidden();
    }
}
