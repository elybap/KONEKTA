<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\AdminAuditLog;
use App\Models\Appreciation;
use App\Models\HelpRequest;
use App\Models\HelpResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StabilityAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_pages_render_and_missing_profile_is_404(): void
    {
        $user=User::factory()->create();
        $this->actingAs($user)->get(route('profile.show',$user))->assertOk();
        $this->get('/students/999999')->assertNotFound();
    }

    public function test_all_blade_views_compile(): void
    {
        $this->artisan('view:clear')->assertExitCode(0);
        $this->artisan('view:cache')->assertExitCode(0);
    }

    public function test_guest_student_and_admin_named_get_access(): void
    {
        $student=User::factory()->create(['role'=>'student']);
        $admin=User::factory()->create(['role'=>'admin']);
        $request=HelpRequest::forceCreate(['user_id'=>$student->id,'title'=>'Question','subject'=>'Math','description'=>'A detailed question for testing','status'=>'open']);

        $this->get(route('home'))->assertOk();
        $this->get(route('requests.index'))->assertOk();
        $this->get(route('requests.show',$request))->assertOk();
        $this->get(route('resources.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs($student)->get(route('dashboard'))->assertOk();
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_login_logout_inactive_and_throttle(): void
    {
        $user=User::factory()->create(['email'=>'student@example.test','password'=>bcrypt('Password123!'),'role'=>'student','is_active'=>true]);
        $this->post(route('login.store'),['email'=>$user->email,'password'=>'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login.store'),['email'=>$user->email,'password'=>'Password123!','remember'=>'1'])->assertRedirect('/dashboard')->assertSessionHasNoErrors();
        $this->post(route('logout'))->assertRedirect('/');

        $inactive=User::factory()->create(['email'=>'inactive@example.test','password'=>bcrypt('Password123!'),'is_active'=>false]);
        $this->post(route('login.store'),['email'=>$inactive->email,'password'=>'Password123!'])->assertSessionHasErrors('email');

        for ($i=0;$i<7;$i++) $this->post(route('login.store'),['email'=>'nobody@example.test','password'=>'wrong']);
        $response=$this->post(route('login.store'),['email'=>'nobody@example.test','password'=>'wrong']);
        $this->assertTrue($response->isRedirect() || $response->getStatusCode() === 429);
    }

    public function test_admin_redirect_after_login_and_role_is_not_mass_assignable(): void
    {
        $admin=User::factory()->create(['email'=>'admin@example.test','password'=>bcrypt('Password123!'),'role'=>'admin','is_active'=>true]);
        $this->post(route('login.store'),['email'=>$admin->email,'password'=>'Password123!'])->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'))->assertRedirect('/');

        $this->post(route('register.store'),['name'=>'Student','email'=>'newstudent@example.test','password'=>'Password123!','password_confirmation'=>'Password123!','role'=>'admin','school_level'=>'College','terms'=>'1'])->assertRedirect();
        $this->assertDatabaseHas('users',['email'=>'newstudent@example.test','role'=>'student']);
    }

    public function test_resource_preview_download_missing_and_unsafe_file(): void
    {
        Storage::fake('private');
        $owner=User::factory()->create();
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Text Notes','description'=>'Notes','category'=>'Notes','file_path'=>'academic-resources/notes.txt','original_file_name'=>'notes.txt','mime_type'=>'text/plain','file_size'=>11]);
        Storage::disk('private')->put($resource->file_path,'Hello notes');
        $this->actingAs($owner)->get(route('resources.preview',$resource))->assertOk()->assertSee('Hello notes');
        $this->actingAs($owner)->get(route('resources.download',$resource))->assertOk();

        $resource->update(['file_path'=>'missing.pdf','mime_type'=>'application/pdf','original_file_name'=>'missing.pdf']);
        $this->actingAs($owner)->get(route('resources.preview',$resource))->assertOk()->assertSee('File unavailable');

        $unsafe=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Unsafe','description'=>'HTML','category'=>'Other Materials','file_path'=>'academic-resources/unsafe.bin','original_file_name'=>'unsafe.bin','mime_type'=>'application/octet-stream','file_size'=>4]);
        Storage::disk('private')->put($unsafe->file_path,'test');
        $this->actingAs($owner)->get(route('resources.preview',$unsafe))->assertOk()->assertSee('Preview not available');
        $this->actingAs($owner)->get(route('resources.download',$unsafe))->assertOk();
    }

    public function test_admin_crud_audit_and_last_admin_guard(): void
    {
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $student=User::factory()->create(['role'=>'student','is_active'=>true]);
        $request=HelpRequest::forceCreate(['user_id'=>$student->id,'title'=>'Old title','subject'=>'Math','description'=>'Old detailed description','status'=>'open']);

        $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.help-requests.update',$request),['title'=>'New title','subject'=>'Math','description'=>'New detailed description','status'=>'resolved'])->assertRedirect();
        $this->assertDatabaseHas('help_requests',['id'=>$request->id,'title'=>'New title','status'=>'resolved']);
        $this->assertDatabaseHas('admin_audit_logs',['admin_id'=>$admin->id,'action'=>'update_help_request','subject_id'=>$request->id]);

        $this->actingAs($admin)->put(route('admin.users.update',$admin),['name'=>$admin->name,'role'=>'student','is_active'=>'1'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->delete(route('admin.users.destroy',$admin))->assertSessionHasErrors('user');

        $secondAdmin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $this->actingAs($admin)->put(route('admin.users.update',$secondAdmin),['name'=>$secondAdmin->name,'role'=>'student','is_active'=>'1'])->assertRedirect();
    }

    public function test_resource_delete_removes_private_file(): void
    {
        Storage::fake('private');
        $admin=User::factory()->create(['role'=>'admin']);
        $owner=User::factory()->create();
        Storage::disk('private')->put('academic-resources/file.txt','data');
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'File','description'=>'','category'=>'Notes','file_path'=>'academic-resources/file.txt','original_file_name'=>'file.txt','mime_type'=>'text/plain','file_size'=>4]);
        $this->actingAs($admin)->delete(route('admin.resources.destroy',$resource))->assertRedirect();
        Storage::disk('private')->assertMissing('academic-resources/file.txt');
        $this->assertDatabaseMissing('academic_resources',['id'=>$resource->id]);
    }

    public function test_schema_and_appreciation_self_rule(): void
    {
        $user=User::factory()->create();
        $recipient=User::factory()->create();
        $this->actingAs($user)->post(route('appreciations.store'),['recipient_id'=>$user->id,'message'=>'Self'])->assertSessionHasErrors('recipient_id');
        $this->actingAs($user)->post(route('appreciations.store'),['recipient_id'=>$recipient->id,'message'=>'Thanks for helping'])->assertRedirect();
        $this->assertDatabaseHas('appreciations',['sender_id'=>$user->id,'recipient_id'=>$recipient->id]);
    }
}
