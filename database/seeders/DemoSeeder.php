<?php

namespace Database\Seeders;

use App\Models\AcademicResource;
use App\Models\Appreciation;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $users = collect([
            ['Maria Reyes','maria@konekta.test','College','Metro Institute of Technology','Loves algorithms, coffee, and explaining things twice.'],
            ['Ana Cruz','ana@konekta.test','College','National State University','Math and science helper.'],
            ['Leo Mercado','leo@konekta.test','Senior High School','Rizal Science High School','Physics notes enthusiast.'],
            ['Jo Dela Cruz','jo@konekta.test','Senior High School','Oakridge Academy','Python beginner and tutor.'],
            ['Lea Santos','lea@konekta.test','College','Harborview College','Writing reviewer.'],
            ['Kai Tan','kai@konekta.test','High School','Northside High School','Chemistry practice coach.'],
            ['Rae Palma','rae@konekta.test','College','Pacific Polytechnic','Linear algebra fan.'],
            ['Mia Flores','mia@konekta.test','High School','Maplewood High School','Biology lab helper.'],
            ['Ben Torres','ben@konekta.test','Senior High School','Valley Prep Academy','Problem solving and calculus.'],
            ['Ivy Garcia','ivy@konekta.test','College','Summit University','Web development tutor.'],
            ['Sam Luna','sam@konekta.test','Elementary','Sunrise Elementary School','Enjoys math puzzles and reading clubs.'],
            ['Nico Ramos','nico@konekta.test','High School','Eastwood National High School','Essay feedback and grammar.'],
        ]);

        $created = $users->map(fn($u) => User::factory()->create([
            'name'=>$u[0], 'email'=>$u[1], 'password'=>Hash::make('password'),
            'email_verified_at'=>now(), 'school_level'=>$u[2], 'school_name'=>$u[3], 'bio'=>$u[4],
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

        $path='academic-resources/demo-study-guide.txt';
        $contents="KONEKTA Demo Study Guide\n\nTopics: study planning, notes review, and peer collaboration.\n";
        Storage::disk('private')->put($path,$contents);
        AcademicResource::create([
            'user_id'=>$created[0]->id,
            'title'=>'KONEKTA Demo Study Guide',
            'description'=>'A demo text guide for organizing study sessions and sharing notes.',
            'category'=>'Study Guides',
            'file_path'=>$path,
            'original_file_name'=>'konekta-demo-study-guide.txt',
            'mime_type'=>'text/plain',
            'file_size'=>strlen($contents),
        ]);

        Appreciation::create(['sender_id'=>$created[1]->id,'recipient_id'=>$maria->id,'message'=>'Your explanation saved my quiz!','help_request_id'=>$reqModels[0]->id]);
        Appreciation::create(['sender_id'=>$created[3]->id,'recipient_id'=>$maria->id,'message'=>'Great reviewer, so clear.']);
        Appreciation::create(['sender_id'=>$created[4]->id,'recipient_id'=>$maria->id,'message'=>'Thanks for the quick help!']);
    }
}
