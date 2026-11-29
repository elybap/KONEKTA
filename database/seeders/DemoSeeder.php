<?php

namespace Database\Seeders;

use App\Models\AcademicResource;
use App\Models\Appreciation;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $users = collect([
            ['Maria Reyes','maria@konekta.test','BS Computer Science','2nd','B','Loves algorithms, coffee, and explaining things twice.'],
            ['Ana Cruz','ana@konekta.test','BS Education','3rd','A','Math and science helper.'],
            ['Leo Mercado','leo@konekta.test','BS Physics','2nd','C','Physics notes enthusiast.'],
            ['Jo Dela Cruz','jo@konekta.test','BS Computer Science','1st','A','Python beginner and tutor.'],
            ['Lea Santos','lea@konekta.test','BA English','4th','B','Writing reviewer.'],
            ['Kai Tan','kai@konekta.test','BS Chemistry','2nd','A','Chemistry practice coach.'],
            ['Rae Palma','rae@konekta.test','BS Mathematics','3rd','C','Linear algebra fan.'],
            ['Mia Flores','mia@konekta.test','BS Biology','1st','B','Biology lab helper.'],
            ['Ben Torres','ben@konekta.test','BS Engineering','2nd','A','Problem solving and calculus.'],
            ['Ivy Garcia','ivy@konekta.test','BS IT','3rd','C','Web development tutor.'],
            ['Sam Luna','sam@konekta.test','BS Accountancy','2nd','B','Statistics and finance.'],
            ['Nico Ramos','nico@konekta.test','BS English','1st','A','Essay feedback and grammar.'],
        ]);

        $created = $users->map(fn($u) => User::factory()->create([
            'name'=>$u[0], 'email'=>$u[1], 'password'=>Hash::make('password'),
            'email_verified_at'=>now(), 'course'=>$u[2], 'year_level'=>$u[3], 'section'=>$u[4], 'bio'=>$u[5],
        ]));

        $maria=$created[0];
        $requests = [
            ['Help with limits in Calculus','Math','Stuck on epsilon-delta proofs. Can someone walk me through one example?','open'],
            ['Understanding Newton’s 3rd law','Science','Why don’t action-reaction pairs cancel out?','in_progress'],
            ['Debugging a Python loop','Programming','My loop skips the last item in the list.','open'],
            ['Thesis statement feedback','English','Can someone read my thesis statement and give feedback?','resolved'],
            ['Matrix multiplication steps','Math','I keep mixing up row and column order.','open'],
            ['Balancing chemical equations','Science','Need a trick for redox equations.','resolved'],
        ];
        $reqModels=[];
        foreach ($requests as $i=>$r) {
            $reqModels[] = HelpRequest::create(['user_id'=>$created[$i % 12]->id,'title'=>$r[0],'subject'=>$r[1],'description'=>$r[2],'status'=>$r[3]]);
        }

        foreach ($reqModels as $i=>$req) {
            $req->responses()->create(['user_id'=>$created[($i+1)%12]->id,'response'=>'Here is a friendly step-by-step explanation you can try.']);
            if ($req->status === 'open') $req->update(['status'=>'in_progress']);
        }

        $resources = [
            ['Calculus Quick Notes','Notes','demo/calculus.pdf','text/plain'],
            ['Physics Midterm Reviewer','Reviewers','demo/physics.pdf','text/plain'],
            ['Intro to Python Slides','Presentations','demo/python.txt','text/plain'],
            ['Essay Writing Guide','Study Guides','demo/essay.txt','text/plain'],
            ['Chem Practice Set','Practice Activities','demo/chem.txt','text/plain'],
            ['Study Schedule Template','Other Materials','demo/schedule.txt','text/plain'],
        ];
        foreach ($resources as $i=>$r) {
            AcademicResource::create(['user_id'=>$created[$i]->id,'title'=>$r[0],'description'=>'A shared demo learning resource for students.','category'=>$r[1],'file_path'=>$r[2],'original_file_name'=>basename($r[2]),'mime_type'=>$r[3],'file_size'=>1024]);
        }

        Appreciation::create(['sender_id'=>$created[1]->id,'recipient_id'=>$maria->id,'message'=>'Your explanation saved my quiz!','help_request_id'=>$reqModels[0]->id]);
        Appreciation::create(['sender_id'=>$created[3]->id,'recipient_id'=>$maria->id,'message'=>'Great reviewer, so clear.']);
        Appreciation::create(['sender_id'=>$created[4]->id,'recipient_id'=>$maria->id,'message'=>'Thanks for the quick help!']);
    }
}
