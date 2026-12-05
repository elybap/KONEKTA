<?php

namespace Tests\Feature;

use App\Livewire\ResourceLibraryBrowser;
use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NavigationAndRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_student_workspace_tabs_and_pages_load_cleanly(): void
    {
        $student = User::factory()->create([
            'school_level' => 'Senior High School',
            'school_name' => 'Central High School',
        ]);

        $this->actingAs($student);

        foreach ([
            route('dashboard'),
            route('students.index'),
            route('connections.index'),
            route('messages.index'),
            route('resources.index'),
            route('requests.index'),
            route('profile.show', $student),
            route('profile.edit'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Discover Students')
                ->assertSee('My Connections')
                ->assertSee('Messages');
        }
    }

    public function test_resource_library_tabs_switch_dynamically_and_show_all_active(): void
    {
        $user = User::factory()->create(['school_level' => 'College']);

        AcademicResource::forceCreate([
            'user_id' => $user->id,
            'title' => 'Algebra Notes',
            'description' => 'Detailed algebra notes covering quadratic equations.',
            'category' => 'Notes',
            'file_path' => 'academic-resources/algebra.pdf',
            'original_file_name' => 'algebra.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 256,
        ]);

        AcademicResource::forceCreate([
            'user_id' => $user->id,
            'title' => 'Biology Reviewer',
            'description' => 'Comprehensive reviewer on cell biology and genetics.',
            'category' => 'Reviewers',
            'file_path' => 'academic-resources/bio.pdf',
            'original_file_name' => 'bio.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 512,
        ]);

        $this->actingAs($user);

        Livewire::test(ResourceLibraryBrowser::class)
            ->assertSee('Algebra Notes')
            ->assertSee('Biology Reviewer')
            ->call('selectCategory', 'Reviewers')
            ->assertSee('Biology Reviewer')
            ->assertDontSee('Algebra Notes')
            ->call('selectCategory', 'All')
            ->assertSee('Algebra Notes')
            ->assertSee('Biology Reviewer');
    }

    public function test_profile_update_allows_changing_school_level_and_preserves_legacy_accounts(): void
    {
        $legacy = User::factory()->create([
            'course' => 'BS Computer Science',
            'year_level' => '3rd',
            'section' => 'A',
            'school_level' => null,
        ]);

        $this->actingAs($legacy)->get(route('profile.show', $legacy))
            ->assertOk()
            ->assertSee('BS Computer Science');

        $this->actingAs($legacy)->put(route('profile.update'), [
            'name' => $legacy->name,
            'school_level' => 'College',
            'school_name' => 'National University',
            'bio' => 'Updated bio',
        ])->assertRedirect(route('profile.show', $legacy));

        $legacy->refresh();
        $this->assertSame('College', $legacy->school_level);
        $this->assertSame('National University', $legacy->school_name);
        $this->assertSame('BS Computer Science', $legacy->course);
    }
}
