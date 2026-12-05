<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KonektaFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_and_logout(): void
    {
        $this->post(route('register.store'), [
            'name'=>'Test Student','email'=>'student@test.local','password'=>'Password123!','password_confirmation'=>'Password123!',
            'school_level'=>'College','school_name'=>'Metro University','terms'=>'1',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();

        $this->post(route('login.store'), ['email'=>'student@test.local','password'=>'Password123!'])->assertRedirect('/dashboard');
    }

    public function test_guest_is_redirected_from_private_pages(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('requests.store'))->assertRedirect(route('login'));
        $this->get('/students/1/edit')->assertRedirect(route('login'));
    }

    public function test_create_request_validation_and_success(): void
    {
        $user=User::factory()->create();
        $this->actingAs($user)->post(route('requests.store'), ['title'=>'','subject'=>'Math','description'=>'short'])->assertSessionHasErrors(['title','description']);
        $this->actingAs($user)->post(route('requests.store'), ['title'=>'Calculus question','subject'=>'Math','description'=>'Please explain this limit problem in detail.'])->assertRedirect();
        $this->assertDatabaseHas('help_requests',['title'=>'Calculus question','user_id'=>$user->id]);
    }

    public function test_non_owner_cannot_edit_delete_request_profile_or_resource(): void
    {
        $owner=User::factory()->create(); $other=User::factory()->create();
        $request=HelpRequest::forceCreate(['user_id'=>$owner->id,'title'=>'Owner request','subject'=>'Math','description'=>'A sufficiently detailed question.','status'=>'open']);
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Owner resource','description'=>'Notes','category'=>'Notes','file_path'=>'private/file.txt','original_file_name'=>'file.txt','mime_type'=>'text/plain','file_size'=>10]);

        $this->actingAs($other)->put(route('requests.update',$request),['title'=>'Changed','subject'=>'Math','description'=>'A sufficiently detailed question.'])->assertForbidden();
        $this->actingAs($other)->delete(route('requests.destroy',$request))->assertForbidden();
        $this->actingAs($other)->get(route('profile.edit.public',$owner))->assertForbidden();
        $this->actingAs($other)->delete(route('resources.destroy',$resource))->assertForbidden();
    }

    public function test_response_and_owner_only_resolution(): void
    {
        $owner=User::factory()->create(); $responder=User::factory()->create();
        $request=HelpRequest::forceCreate(['user_id'=>$owner->id,'title'=>'Python loop','subject'=>'Programming','description'=>'My loop skips the last item.','status'=>'open']);
        $this->actingAs($responder)->post(route('requests.respond',$request),['response'=>'Use a range based on the list length.'])->assertRedirect();
        $this->assertDatabaseHas('help_responses',['help_request_id'=>$request->id,'user_id'=>$responder->id]);
        $this->assertDatabaseHas('help_requests',['id'=>$request->id,'status'=>'in_progress']);
        $this->actingAs($responder)->patch(route('requests.resolve',$request))->assertForbidden();
        $this->actingAs($owner)->patch(route('requests.resolve',$request))->assertRedirect();
        $this->assertDatabaseHas('help_requests',['id'=>$request->id,'status'=>'resolved']);
    }

    public function test_resource_upload_validation_download_and_delete_policy(): void
    {
        Storage::fake('private');
        $owner=User::factory()->create(); $other=User::factory()->create();
        $valid=UploadedFile::fake()->create('notes.pdf',100,'application/pdf');
        $this->actingAs($owner)->post(route('resources.store'),['title'=>'Calculus Notes','description'=>'A detailed set of calculus notes covering limits and derivatives.','category'=>'Notes','file'=>$valid])->assertRedirect();
        $resource=AcademicResource::first();
        Storage::disk('private')->assertExists($resource->file_path);
        $this->actingAs($owner)->get(route('resources.download',$resource))->assertOk();

        $invalid=UploadedFile::fake()->create('virus.exe',100,'application/octet-stream');
        $this->actingAs($owner)->post(route('resources.store'),['title'=>'Bad','category'=>'Notes','file'=>$invalid])->assertSessionHasErrors('file');
        $this->actingAs($other)->delete(route('resources.destroy',$resource))->assertForbidden();
        $this->actingAs($owner)->delete(route('resources.destroy',$resource))->assertRedirect();
    }

    public function test_appreciation_blocks_self_and_sends_to_other(): void
    {
        $sender=User::factory()->create(); $recipient=User::factory()->create();
        $this->actingAs($sender)->post(route('appreciations.store'),['recipient_id'=>$sender->id,'message'=>'Thanks for your help'])->assertSessionHasErrors('recipient_id');
        $this->actingAs($sender)->post(route('appreciations.store'),['recipient_id'=>$recipient->id,'message'=>'Thanks for explaining that clearly'])->assertRedirect();
        $this->assertDatabaseHas('appreciations',['sender_id'=>$sender->id,'recipient_id'=>$recipient->id]);
    }

    public function test_dashboard_stats_are_accurate(): void
    {
        $user=User::factory()->create(['name'=>'Maria Reyes']);
        $request=HelpRequest::forceCreate(['user_id'=>$user->id,'title'=>'Stats request','subject'=>'Math','description'=>'A detailed request description','status'=>'open']);
        $request->responses()->forceCreate(['user_id'=>$user->id,'response'=>'My own response']);
        AcademicResource::forceCreate(['user_id'=>$user->id,'title'=>'Stats resource','description'=>'Notes','category'=>'Notes','file_path'=>'demo.txt','original_file_name'=>'demo.txt','mime_type'=>'text/plain','file_size'=>10]);
        $other=User::factory()->create();
        $request->appreciations()->forceCreate(['sender_id'=>$other->id,'recipient_id'=>$user->id,'message'=>'Helpful!']);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('1')->assertSee('Maria');
    }
}
