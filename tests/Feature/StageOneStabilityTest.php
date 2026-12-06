<?php

namespace Tests\Feature;

use App\Models\AcademicResource;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageOneStabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_uses_transaction_and_sends_verification_notification(): void
    {
        Notification::fake();

        $response=$this->post(route('register.store'),[
            'name'=>'New Student','email'=>'new.student@example.test','password'=>'Password123!',
            'password_confirmation'=>'Password123!','school_level'=>'College','terms'=>'1',
        ]);

        $response->assertRedirect();
        $user=User::where('email','new.student@example.test')->firstOrFail();
        $this->assertSame('student',$user->role);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_registration_remains_consistent_when_mail_transport_fails_and_shows_retry(): void
    {
        $secret = 'SMTP_PASS=private-test-value';
        Mail::shouldReceive('mailer')->once()->andThrow(new \RuntimeException($secret));

        $this->post(route('register.store'),[
            'name'=>'Mail Failure Student','email'=>'mail.failure@example.test','password'=>'Password123!',
            'password_confirmation'=>'Password123!','school_level'=>'Senior High School','terms'=>'1',
        ])->assertRedirect()->assertSessionHas('verification_delivery', 'failed');

        $this->assertDatabaseHas('users',['email'=>'mail.failure@example.test','role'=>'student']);
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSeeText('We couldn’t send your verification email right now. Please retry in a moment.')
            ->assertDontSee($secret);
    }

    public function test_missing_resource_preview_and_download_show_friendly_page(): void
    {
        Storage::fake('private');
        $owner=User::factory()->create();
        $resource=AcademicResource::forceCreate([
            'user_id'=>$owner->id,'title'=>'Missing File','description'=>'Test row','category'=>'Notes',
            'file_path'=>'demo/missing.pdf','original_file_name'=>'missing.pdf','mime_type'=>'application/pdf','file_size'=>100,
        ]);

        $this->actingAs($owner)->get(route('resources.preview',$resource))->assertOk()->assertSee('File unavailable');
        $this->actingAs($owner)->get(route('resources.download',$resource))->assertOk()->assertSee('File unavailable');
        $this->assertDatabaseHas('academic_resources',['id'=>$resource->id]);
    }

    public function test_admin_can_mark_unverified_email_verified_and_action_is_audited(): void
    {
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $student=User::factory()->create(['email'=>'unverified@example.test','email_verified_at'=>null,'role'=>'student']);

        $this->actingAs($admin)->patch(route('admin.users.verify-email',$student))->assertRedirect();
        $this->assertNotNull($student->fresh()->email_verified_at);
        $this->assertDatabaseHas('admin_audit_logs',['admin_id'=>$admin->id,'action'=>'mark_email_verified','subject_id'=>$student->id]);

        $student->refresh();
        $this->actingAs($student)->patch(route('admin.users.verify-email',$admin))->assertForbidden();
    }
}
