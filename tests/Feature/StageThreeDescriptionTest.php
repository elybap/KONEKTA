<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageThreeDescriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_upload_requires_a_detailed_description(): void
    {
        Storage::fake('private');
        $user=User::factory()->create();
        $file=UploadedFile::fake()->create('guide.pdf',100,'application/pdf');

        $this->actingAs($user)->post(route('resources.store'),[
            'title'=>'Study Guide','category'=>'Study Guides','description'=>'short','file'=>$file,
        ])->assertSessionHasErrors('description');

        $this->actingAs($user)->post(route('resources.store'),[
            'title'=>'Study Guide','category'=>'Study Guides',
            'description'=>'This guide explains limits and derivatives for a first-year calculus class.',
            'file'=>$file,
        ])->assertRedirect();
        $this->assertDatabaseHas('academic_resources',['title'=>'Study Guide']);
    }

    public function test_resource_card_preview_and_profile_show_descriptions(): void
    {
        $owner=User::factory()->create();
        $resource=AcademicResource::forceCreate([
            'user_id'=>$owner->id,'title'=>'Detailed Resource','description'=>'This resource contains worked examples and practice questions.',
            'category'=>'Notes','file_path'=>'academic-resources/test.pdf','original_file_name'=>'test.pdf','mime_type'=>'application/pdf','file_size'=>100,
        ]);

        $this->actingAs($owner)->get(route('resources.index'))->assertOk()->assertSee('This resource contains worked examples');
        $this->actingAs($owner)->get(route('profile.show',$owner))->assertOk()->assertSee('This resource contains worked examples');
    }

    public function test_preview_shows_details_and_download_action(): void
    {
        Storage::fake('private');
        $owner=User::factory()->create();
        Storage::disk('private')->put('academic-resources/detail.pdf','fake');
        $resource=AcademicResource::forceCreate([
            'user_id'=>$owner->id,'title'=>'Detailed PDF','description'=>'A complete PDF with chapter summaries and review exercises.',
            'category'=>'Notes','file_path'=>'academic-resources/detail.pdf','original_file_name'=>'detail.pdf','mime_type'=>'application/pdf','file_size'=>4,
        ]);

        $this->actingAs($owner)->get(route('resources.preview',$resource))->assertOk()
            ->assertSee($resource->description)->assertSee('Uploaded by')->assertSee('Download');
    }
}
