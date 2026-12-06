<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Tests\TestCase;

class StageFivePreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_preview_has_responsive_viewer_controls_and_file_details(): void
    {
        Storage::fake('private');
        $owner = User::factory()->create();
        Storage::disk('private')->put('academic-resources/lesson.pdf', '%PDF-1.4 test');
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Lesson slides',
            'description' => 'A clear description for the uploaded file.',
            'category' => 'Notes',
            'file_path' => 'academic-resources/lesson.pdf',
            'original_file_name' => 'lesson.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 13,
        ]);

        $this->actingAs($owner)->get(route('resources.preview', $resource))
            ->assertOk()
            ->assertSee('Open in new tab')
            ->assertSee('Open full screen')
            ->assertSee('Open PDF')
            ->assertSee('A clear description for the uploaded file.')
            ->assertSee('view=FitH')
            ->assertSee('navpanes=0');
    }

    public function test_presentation_without_libreoffice_has_a_clear_download_fallback(): void
    {
        $finder = new ExecutableFinder();
        if ($finder->find('soffice') || $finder->find('libreoffice')) {
            $this->markTestSkipped('LibreOffice is installed, so this server can generate slide previews.');
        }

        Storage::fake('private');
        $owner = User::factory()->create();
        Storage::disk('private')->put('academic-resources/slides.pptx', 'test presentation');
        $resource = AcademicResource::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Presentation',
            'description' => 'A described presentation.',
            'category' => 'Notes',
            'file_path' => 'academic-resources/slides.pptx',
            'original_file_name' => 'slides.pptx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'file_size' => 18,
        ]);

        $this->actingAs($owner)->get(route('resources.preview', $resource))
            ->assertOk()
            ->assertSee('Presentation preview unavailable')
            ->assertSee('LibreOffice is not installed')
            ->assertSee('Download')
            ->assertSee('A described presentation.');
    }
}
