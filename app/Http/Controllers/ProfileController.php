<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(User $user)
    {
        $user->loadCount(['helpRequests','helpResponses','academicResources','receivedAppreciations','profileLoves']);
        $user->setAttribute('loved_by_user', auth()->check() ? $user->profileLoves()->where('user_id',auth()->id())->exists() : false);
        $user->setAttribute('total_loves', $user->profile_loves_count + \App\Models\Love::where('lovable_type','resource')->whereIn('lovable_id',$user->academicResources()->select('id'))->count());
        $requests=$user->helpRequests()->withCount('responses')->latest()->take(6)->get();
        $resources=$user->academicResources()->withCount('loves')->withExists(['loves'=>fn($q)=>$q->where('user_id',auth()->id())])->latest()->take(6)->get();
        $appreciations=$user->receivedAppreciations()->with('sender')->latest()->get();
        $connectionsCount=$user->acceptedConnectionsCount();
        $connectedStudents=$user->connectedUsersQuery()->orderBy('name')->take(12)->get();
        return view('pages.profile.show',compact('user','requests','resources','appreciations','connectionsCount','connectedStudents'));
    }

    public function edit(User $user)
    {
        abort_unless(auth()->id() === $user->id, 403);
        return view('pages.profile.edit',['user'=>$user]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user=$request->user(); $data=$request->validated(); unset($data['avatar']);
        if ($request->hasFile('avatar')) {
            if ($user->profile_picture) Storage::disk('public')->delete($user->profile_picture);
            $data['profile_picture']=$request->file('avatar')->store('avatars',['disk'=>'public']);
        }
        $user->update($data);
        return redirect()->route('profile.show',$user)->with('success','Profile updated.');
    }
}
