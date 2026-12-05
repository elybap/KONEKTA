<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppreciationRequest;
use App\Models\Appreciation;
use Illuminate\Support\Str;

class AppreciationController extends Controller
{
    public function store(StoreAppreciationRequest $request)
    {
        $appreciation=Appreciation::create(['sender_id'=>$request->user()->id,'recipient_id'=>$request->recipient_id,'message'=>$request->message,'help_request_id'=>$request->help_request_id]);
        $recipient=$appreciation->recipient;
        $recipient->notifications()->create(['id'=>(string)Str::uuid(),'type'=>'App\\Notifications\\AppreciationNotification','data'=>['type'=>'appreciation','message'=>'You received an appreciation message','sender'=>$request->user()->name,'sender_id'=>$request->user()->id,'appreciation'=>$request->message,'link'=>route('profile.show',$recipient)],'read_at'=>null]);
        return back()->with('success','Your appreciation was sent.');
    }
}
