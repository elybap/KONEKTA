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
        if ($request->hasFile('attachment')) {
            $file=$request->file('attachment');
            $data['attachment']=$file->store('request-attachments','private');
            $data['attachment_original_name']=$file->getClientOriginalName();
            $data['attachment_mime']=$file->getMimeType();
            $data['attachment_size']=$file->getSize();
        }
        $item=$request->user()->helpRequests()->create($data);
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
        if ($request->hasFile('attachment')) {
            $file=$request->file('attachment');
            if ($helpRequest->attachment) Storage::disk('private')->delete($helpRequest->attachment);
            $data['attachment']=$file->store('request-attachments','private');
            $data['attachment_original_name']=$file->getClientOriginalName();
            $data['attachment_mime']=$file->getMimeType();
            $data['attachment_size']=$file->getSize();
        }
        $helpRequest->update($data);
        return back()->with('success','Help request updated.');
    }

    public function destroy(HelpRequest $helpRequest)
    {
        Gate::authorize('delete',$helpRequest); if ($helpRequest->attachment) Storage::disk('private')->delete($helpRequest->attachment); $helpRequest->delete();
        return redirect()->route('requests.index')->with('success','Help request deleted.');
    }

    public function previewAttachment(HelpRequest $helpRequest)
    {
        Gate::authorize('view',$helpRequest);
        if (!$helpRequest->attachment || !Storage::disk('private')->exists($helpRequest->attachment)) {
            \Illuminate\Support\Facades\Log::warning('Missing help request attachment', ['help_request_id'=>$helpRequest->id]);
            return view('pages.previews.unavailable', ['title'=>$helpRequest->title,'backUrl'=>route('requests.show',$helpRequest)]);
        }
        $mime=$helpRequest->attachment_mime ?: 'application/octet-stream';
        $name=$helpRequest->attachment_original_name ?: 'attachment';
        $safe=['application/pdf','image/png','image/jpeg','text/plain'];
        if (!in_array($mime,$safe,true)) return view('pages.previews.file',['kind'=>'unsupported','resource'=>$helpRequest,'title'=>$helpRequest->title,'downloadRoute'=>'requests.attachments.download']);
        if ($mime==='text/plain') return view('pages.previews.file',['kind'=>'text','resource'=>$helpRequest,'title'=>$helpRequest->title,'downloadRoute'=>'requests.attachments.download','content'=>Storage::disk('private')->get($helpRequest->attachment)]);
        return view('pages.previews.file',['kind'=>in_array($mime,['image/png','image/jpeg'])?'image':'pdf','resource'=>$helpRequest,'title'=>$helpRequest->title,'downloadRoute'=>'requests.attachments.download','previewUrl'=>route('requests.attachments.preview.inline',$helpRequest)]);
    }

    public function previewAttachmentInline(HelpRequest $helpRequest)
    {
        Gate::authorize('view',$helpRequest);
        if (!$helpRequest->attachment || !Storage::disk('private')->exists($helpRequest->attachment)) return view('pages.previews.unavailable', ['title'=>$helpRequest->title,'backUrl'=>route('requests.show',$helpRequest)]);
        $mime=$helpRequest->attachment_mime ?: 'application/octet-stream';
        if (!in_array($mime,['application/pdf','image/png','image/jpeg'],true)) abort(404);
        $stream=Storage::disk('private')->readStream($helpRequest->attachment);
        $headers=['Content-Type'=>$mime,'Content-Disposition'=>'inline; filename="'.str_replace(['"','\\'],['',''],basename($helpRequest->attachment_original_name ?: 'attachment')).'"','X-Content-Type-Options'=>'nosniff'];
        if ($mime==='application/pdf') $headers['Content-Security-Policy']='sandbox';
        return response()->stream(fn()=>fpassthru($stream),200,$headers);
    }

    public function downloadAttachment(HelpRequest $helpRequest)
    {
        Gate::authorize('view',$helpRequest);
        if (!$helpRequest->attachment || !Storage::disk('private')->exists($helpRequest->attachment)) { \Illuminate\Support\Facades\Log::warning('Missing help request attachment for download',['help_request_id'=>$helpRequest->id]); return view('pages.previews.unavailable', ['title'=>$helpRequest->title,'backUrl'=>route('requests.show',$helpRequest)]); }
        return Storage::disk('private')->download($helpRequest->attachment,$helpRequest->attachment_original_name ?: 'attachment',['X-Content-Type-Options'=>'nosniff']);
    }

    public function respond(StoreHelpResponseRequest $request, HelpRequest $helpRequest)
    {
        $response=$helpRequest->responses()->make(['response'=>$request->validated('response')]); $response->user_id=$request->user()->id; $response->save();
        if ($helpRequest->status==='open') $helpRequest->update(['status'=>'in_progress']);
        $helpRequest->user->notifications()->create(['id'=>(string)Str::uuid(),'type'=>'App\\Notifications\\ResponseNotification','data'=>['type'=>'response','message'=>'A student responded to your help request','request_id'=>$helpRequest->id,'request_title'=>$helpRequest->title,'link'=>route('requests.show',$helpRequest)],'read_at'=>null]);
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
