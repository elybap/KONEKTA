<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHelpRequestRequest;
use App\Http\Requests\UpdateHelpRequestRequest;
use App\Http\Requests\StoreHelpResponseRequest;
use App\Models\HelpRequest;
use App\Models\HelpResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HelpRequestController extends Controller
{
    public function index(Request $request)
    {
        $requests = HelpRequest::query()->with('user')->withCount('responses')
            ->when($request->search, fn($q,$s)=>$q->where(fn($x)=>$x->where('title','like',"%{$s}%")->orWhere('description','like',"%{$s}%")))
            ->when($request->subject, fn($q,$s)=>$q->where('subject',$s))
            ->when($request->status, fn($q,$s)=>$q->where('status',$s))
            ->orderBy('created_at',$request->sort==='oldest'?'asc':'desc')->paginate(9)->withQueryString();
        return view('pages.requests.index', compact('requests'));
    }

    public function store(StoreHelpRequestRequest $request)
    {
        $data=$request->validated();
        if ($request->hasFile('attachment')) $data['attachment']=$request->file('attachment')->store('request-attachments','public');
        $data['user_id']=$request->user()->id;
        $item=HelpRequest::create($data);
        return redirect()->route('requests.show',$item)->with('success','Your help request was posted.');
    }

    public function show(HelpRequest $helpRequest)
    {
        $helpRequest->load(['user','responses'=>fn($q)=>$q->with('user')->latest()]);
        $helpRequest->loadCount('responses');
        return view('pages.requests.show', compact('helpRequest'));
    }

    public function update(UpdateHelpRequestRequest $request, HelpRequest $helpRequest)
    {
        $data=$request->validated();
        if ($request->hasFile('attachment')) $data['attachment']=$request->file('attachment')->store('request-attachments','public');
        $helpRequest->update($data);
        return back()->with('success','Help request updated.');
    }

    public function destroy(HelpRequest $helpRequest)
    {
        Gate::authorize('delete',$helpRequest); Storage::disk('public')->delete($helpRequest->attachment); $helpRequest->delete();
        return redirect()->route('requests.index')->with('success','Help request deleted.');
    }

    public function respond(StoreHelpResponseRequest $request, HelpRequest $helpRequest)
    {
        $helpRequest->responses()->create(['user_id'=>$request->user()->id,'response'=>$request->validated('response')]);
        if ($helpRequest->status==='open') $helpRequest->update(['status'=>'in_progress']);
        $helpRequest->user->notifications()->create(['id'=>(string)Str::uuid(),'type'=>'App\\Notifications\\ResponseNotification','data'=>['message'=>'A student responded to your help request','request_id'=>$helpRequest->id,'request_title'=>$helpRequest->title],'read_at'=>null]);
        return back()->with('success','Your response was posted.');
    }

    public function resolve(HelpRequest $helpRequest)
    {
        Gate::authorize('update',$helpRequest); $helpRequest->update(['status'=>'resolved']);
        return back()->with('success','Request marked as resolved.');
    }

    public function deleteResponse(HelpResponse $response)
    {
        abort_unless(auth()->id()===$response->user_id,403); $response->delete();
        return back()->with('success','Response deleted.');
    }
}
