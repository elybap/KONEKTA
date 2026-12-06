<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\Love;
use App\Models\User;
use Illuminate\Database\QueryException;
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
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Loved PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/loved.pdf','original_file_name'=>'loved.pdf','mime_type'=>'application/pdf','file_size'=>4]);

        $this->actingAs($lover)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertOk()->assertJson(['loved'=>true,'count'=>1]);
        $this->actingAs($lover)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertOk()->assertJson(['loved'=>false,'count'=>0]);
        $this->assertDatabaseCount('loves',0);
    }

    public function test_users_cannot_love_their_own_resource_or_profile(): void
    {
        $owner=User::factory()->create();
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Own PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/own.pdf','original_file_name'=>'own.pdf','mime_type'=>'application/pdf','file_size'=>4]);

        $this->actingAs($owner)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertStatus(422);
        $this->actingAs($owner)->postJson(route('loves.toggle'),['lovable_type'=>'profile','lovable_id'=>$owner->id])->assertStatus(422);
        $this->assertDatabaseCount('loves',0);
    }

    public function test_guest_love_redirects_to_login(): void
    {
        $owner=User::factory()->create();
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Public PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/public.pdf','original_file_name'=>'public.pdf','mime_type'=>'application/pdf','file_size'=>4]);
        $this->post(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])->assertRedirect(route('login'));
    }

    public function test_guest_json_love_request_gets_a_clear_401_response(): void
    {
        $owner=User::factory()->create();
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Public PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/guest.pdf','original_file_name'=>'guest.pdf','mime_type'=>'application/pdf','file_size'=>4]);

        $this->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])
            ->assertUnauthorized()->assertJsonPath('message','Unauthenticated.');
    }

    public function test_unverified_user_gets_a_clear_403_without_creating_a_love(): void
    {
        $owner=User::factory()->create();
        $unverified=User::factory()->unverified()->create();
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Needs verification','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/unverified.pdf','original_file_name'=>'unverified.pdf','mime_type'=>'application/pdf','file_size'=>4]);

        $this->actingAs($unverified)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])
            ->assertForbidden()->assertJsonPath('message','Verify your email to send hearts.');
        $this->assertDatabaseCount('loves',0);
    }

    public function test_conflicting_database_insert_returns_409_json(): void
    {
        $owner=User::factory()->create();
        $lover=User::factory()->create();
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Conflict PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/conflict.pdf','original_file_name'=>'conflict.pdf','mime_type'=>'application/pdf','file_size'=>4]);
        $duplicate=new QueryException('sqlite','insert into loves',[],new \PDOException('SQLSTATE[23000]: UNIQUE constraint failed: loves.user_id',23000));
        Love::creating(fn()=>throw $duplicate);

        $this->actingAs($lover)->postJson(route('loves.toggle'),['lovable_type'=>'resource','lovable_id'=>$resource->id])
            ->assertStatus(409)->assertJsonPath('message','That heart changed at the same time. Please try again.');
        $this->assertDatabaseCount('loves',0);
    }

    public function test_profile_love_response_returns_combined_profile_and_resource_total(): void
    {
        $owner=User::factory()->create();
        $lover=User::factory()->create();
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Profile total PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/profile-total.pdf','original_file_name'=>'profile-total.pdf','mime_type'=>'application/pdf','file_size'=>4]);
        Love::create(['user_id'=>User::factory()->create()->id,'lovable_type'=>'resource','lovable_id'=>$resource->id]);

        $this->actingAs($lover)->postJson(route('loves.toggle'),['lovable_type'=>'profile','lovable_id'=>$owner->id])
            ->assertOk()->assertJson(['loved'=>true,'count'=>2,'owner_love_count'=>2]);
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
        $resource=AcademicResource::forceCreate(['user_id'=>$owner->id,'title'=>'Counted PDF','description'=>'A detailed resource description','category'=>'Notes','file_path'=>'academic-resources/count.pdf','original_file_name'=>'count.pdf','mime_type'=>'application/pdf','file_size'=>4]);
        Love::create(['user_id'=>$lover->id,'lovable_type'=>'profile','lovable_id'=>$owner->id]);
        Love::create(['user_id'=>$lover->id,'lovable_type'=>'resource','lovable_id'=>$resource->id]);

        $this->actingAs($lover)->get(route('profile.show',$owner))->assertOk()->assertSee('2');
        $this->actingAs($lover)->get(route('resources.preview',$resource))->assertOk()->assertSee('1');
    }
}
