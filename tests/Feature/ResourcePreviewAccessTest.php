<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResourcePreviewAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_different_user_can_preview_resource(): void
    {
        Storage::fake('private');
        
        // User A uploads a resource
        $owner = User::factory()->create(['email' => 'owner@example.test']);
        Storage::disk('private')->put('academic-resources/test.pdf', '%PDF-1.4 test content');
        
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Test Resource',
            'description' => 'Test description',
            'category' => 'Notes',
            'file_path' => 'academic-resources/test.pdf',
            'original_file_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        // User B (different verified user) tries to preview
        $otherUser = User::factory()->create(['email' => 'other@example.test', 'email_verified_at' => now()]);
        
        $response = $this->actingAs($otherUser)->get(route('resources.preview', $resource));
        
        // Should be 200, not 500
        $response->assertOk();
    }

    public function test_different_user_can_preview_inline_resource(): void
    {
        Storage::fake('private');
        
        $owner = User::factory()->create(['email' => 'owner@example.test']);
        Storage::disk('private')->put('academic-resources/test.pdf', '%PDF-1.4 test content');
        
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Test Resource',
            'description' => 'Test description',
            'category' => 'Notes',
            'file_path' => 'academic-resources/test.pdf',
            'original_file_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        $otherUser = User::factory()->create(['email' => 'other@example.test', 'email_verified_at' => now()]);
        
        $response = $this->actingAs($otherUser)->get(route('resources.preview.inline', $resource));
        
        // Should be 200 with PDF content
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_guest_redirected_on_preview(): void
    {
        Storage::fake('private');
        
        $owner = User::factory()->create();
        Storage::disk('private')->put('academic-resources/test.pdf', '%PDF-1.4 test content');
        
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Test Resource',
            'description' => 'Test description',
            'category' => 'Notes',
            'file_path' => 'academic-resources/test.pdf',
            'original_file_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        $response = $this->get(route('resources.preview', $resource));
        $response->assertRedirect(route('login'));
    }

    public function test_unverified_user_redirected_on_preview(): void
    {
        Storage::fake('private');
        
        $owner = User::factory()->create();
        Storage::disk('private')->put('academic-resources/test.pdf', '%PDF-1.4 test content');
        
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Test Resource',
            'description' => 'Test description',
            'category' => 'Notes',
            'file_path' => 'academic-resources/test.pdf',
            'original_file_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        $unverifiedUser = User::factory()->create(['email' => 'unverified@example.test', 'email_verified_at' => null]);
        
        $response = $this->actingAs($unverifiedUser)->get(route('resources.preview', $resource));
        $response->assertRedirect(route('verification.notice'));
    }
}
