<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(User $user)
    {
        $user->loadCount(['helpRequests','helpResponses','academicResources','receivedAppreciations']);
        $requests=$user->helpRequests()->withCount('responses')->latest()->take(6)->get();
        $resources=$user->academicResources()->latest()->take(6)->get();
        $appreciations=$user->receivedAppreciations()->with('sender')->latest()->get();
        return view('pages.profile.show',compact('user','requests','resources','appreciations'));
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
            $data['profile_picture']=$request->file('avatar')->store('avatars','public');
        }
        $user->update($data);
        return redirect()->route('profile.show',$user)->with('success','Profile updated.');
    }
}
