<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageSixCardContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_highlight_uses_category_chip_and_description_instead_of_filename(): void
    {
        $owner = User::factory()->create();
        AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Enterprise routing guide',
            'description' => 'A practical guide to routing protocols and network design.',
            'category' => 'Presentations',
            'file_path' => 'academic-resources/enterprise-routing.pdf',
            'original_file_name' => 'Enterprise-Routing.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 512,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('category-chip', false)
            ->assertSee('Presentations')
            ->assertSee('A practical guide to routing protocols and network design.')
            ->assertDontSee('Enterprise-Routing.pdf');
    }

    public function test_profile_resource_cards_are_marked_to_size_to_content(): void
    {
        Storage::fake('private');
        $owner = User::factory()->create();
        AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Compact guide',
            'description' => 'Short resource details.',
            'category' => 'Study Guides',
            'file_path' => 'academic-resources/compact.pdf',
            'original_file_name' => 'compact.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 128,
        ]);

        $this->get(route('profile.show', $owner))
            ->assertOk()
            ->assertSee('resource-mini-card', false)
            ->assertSee('category-chip', false)
            ->assertSee('description')
            ->assertSee('Study Guides');
    }
}
