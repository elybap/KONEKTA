<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\Love;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageFourLoveTest extends TestCase
{
    use RefreshDatabase;

    public function test_love_toggle_is_idempotent_and_returns_counts(): void
    {
        Storage::fake('private');
        $owner=User::factory()->create();
        $lover=User::factory()->create();
        $resource=AcademicResource::create(['user_id'=>$owner->id,'title'=>'Loved PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/loved.pdf','original_file_name'=>'loved.pdf','mime_type'=>'application/pdf','file_size'=>4]);

        $this->actingAs($lover)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertOk()->assertJson(['loved'=>true,'count'=>1]);
        $this->actingAs($lover)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertOk()->assertJson(['loved'=>false,'count'=>0]);
        $this->assertDatabaseCount('loves',0);
    }

    public function test_users_cannot_love_their_own_resource_or_profile(): void
    {
        $owner=User::factory()->create();
        $resource=AcademicResource::create(['user_id'=>$owner->id,'title'=>'Own PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/own.pdf','original_file_name'=>'own.pdf','mime_type'=>'application/pdf','file_size'=>4]);

        $this->actingAs($owner)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertStatus(422);
        $this->actingAs($owner)->postJson(route('loves.toggle'),['lovable_type'=>'profile','lovable_id'=>$owner->id])->assertStatus(422);
        $this->assertDatabaseCount('loves',0);
    }

    public function test_guest_love_redirects_to_login(): void
    {
        $owner=User::factory()->create();
        $resource=AcademicResource::create(['user_id'=>$owner->id,'title'=>'Public PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/public.pdf','original_file_name'=>'public.pdf','mime_type'=>'application/pdf','file_size'=>4]);
        $this->post(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertRedirect(route('login'));
    }

    public function test_admin_shortcut_is_only_visible_to_admins(): void
    {
        $student=User::factory()->create(['role'=>'student']);
        $admin=User::factory()->create(['role'=>'admin']);

        $this->actingAs($student)->get(route('home'))->assertOk()->assertDontSee('Admin Dashboard');
        $this->actingAs($admin)->get(route('home'))->assertOk()->assertSee('Admin Dashboard')->assertSee('ADMIN PROFILE');
    }

    public function test_profile_and_resource_love_counts_are_available(): void
    {
        $owner=User::factory()->create();
        $lover=User::factory()->create();
        $resource=AcademicResource::create(['user_id'=>$owner->id,'title'=>'Counted PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/count.pdf','original_file_name'=>'count.pdf','mime_type'=>'application/pdf','file_size'=>4]);
        Love::create(['user_id'=>$lover->id,'lovable_type'=>'profile','lovable_id'=>$owner->id]);
        Love::create(['user_id'=>$lover->id,'lovable_type'=>'resource','lovable_id'=>$resource->id]);

        $this->actingAs($lover)->get(route('profile.show',$owner))->assertOk()->assertSee('2');
        $this->actingAs($lover)->get(route('resources.preview',$resource))->assertOk()->assertSee('1');
    }
}
