<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users=User::query()->withCount(['profileLoves','academicResources'])->when($request->search,fn($q,$s)=>$q->where(fn($x)=>$x->where('name','like',"%{$s}%")->orWhere('email','like',"%{$s}%")))->when($request->role,fn($q,$role)=>$q->where('role',$role))->when($request->filled('active'),fn($q)=>$q->where('is_active',(bool)$request->boolean('active')))->latest()->paginate(15)->withQueryString();
        $users->getCollection()->transform(function ($user) {
            $resourceIds=$user->academicResources()->pluck('id');
            $resourceLoveCount=\App\Models\Love::where('lovable_type','resource')->whereIn('lovable_id',$resourceIds)->count();
            $user->setAttribute('admin_love_count',$user->profile_loves_count+$resourceLoveCount);
            return $user;
        });
        return view('pages.admin.users.index',compact('users'));
    }

    public function edit(User $user){return view('pages.admin.users.edit',compact('user'));}

    public function update(UpdateUserRequest $request, User $user)
    {
        $admin=$request->user();
        if ($admin->id === $user->id && (($request->role !== 'admin') || !$request->boolean('is_active'))) return back()->withErrors(['role'=>'You cannot demote or deactivate yourself.']);
        if ($user->role==='admin' && $request->role==='student' && User::where('role','admin')->where('is_active',true)->count()<=1) return back()->withErrors(['role'=>'The last active admin cannot be demoted.']);
        $before=$user->only(['name','course','year_level','section','role','is_active']);
        $user->update($request->validated());
        $this->audit($admin,'update_user',$user,$before,$user->only(['name','course','year_level','section','role','is_active']));
        return redirect()->route('admin.users.index')->with('success','User updated.');
    }

    public function markEmailVerified(User $user)
    {
        $admin=request()->user();
        $user->forceFill(['email_verified_at'=>now()])->save();
        AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>'mark_email_verified','subject_type'=>$user::class,'subject_id'=>$user->id,'meta'=>['email'=>$user->email],'created_at'=>now()]);
        return back()->with('success','Email marked as verified.');
    }

    public function destroy(User $user)
    {
        $admin=request()->user();
        if ($admin->id === $user->id) return back()->withErrors(['user'=>'You cannot delete yourself.']);
        if ($user->role==='admin' && User::where('role','admin')->where('is_active',true)->count()<=1) return back()->withErrors(['user'=>'The last active admin cannot be deleted.']);
        $this->audit($admin,'delete_user',$user,['email'=>$user->email]);
        $user->delete();
        return redirect()->route('admin.users.index')->with('success','User deleted.');
    }

    private function audit(User $admin,string $action,$model,array $before=array(),array $after=array()):void
    {
        AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>$action,'subject_type'=>$model::class,'subject_id'=>$model->id,'meta'=>['before'=>$before,'after'=>$after],'created_at'=>now()]);
    }
}
