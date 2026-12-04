<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAcademicResourceRequest;
use App\Models\AcademicResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class AcademicResourceController extends Controller
{
    public function index(Request $request)
    {
        $resources=AcademicResource::query()->with('user')->withCount('loves')->withExists(['loves'=>fn($q)=>$q->where('user_id',auth()->id())])->when($request->search,fn($q,$s)=>$q->where(fn($x)=>$x->where('title','like',"%{$s}%")->orWhere('description','like',"%{$s}%")))->when($request->category,fn($q,$c)=>$q->where('category',$c))->latest()->paginate(12)->withQueryString();
        return view('pages.resources.index',compact('resources'));
    }

    public function store(StoreAcademicResourceRequest $request)
    {
        $file=$request->file('file');
        $path=$file->store('academic-resources','private');
        $resource=AcademicResource::create(['user_id'=>$request->user()->id,'title'=>$request->title,'description'=>$request->description,'category'=>$request->category,'file_path'=>$path,'original_file_name'=>$file->getClientOriginalName(),'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize()]);
        return redirect()->route('resources.index')->with('success','Resource uploaded.');
    }

    public function previewInline(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        if (!Storage::disk('private')->exists($resource->file_path)) {
            \Illuminate\Support\Facades\Log::warning('Missing academic resource file for preview', ['resource_id'=>$resource->id]);
            return view('pages.previews.unavailable', ['title'=>$resource->title,'backUrl'=>route('resources.index')]);
        }
        $mime=$resource->mime_type;
        if (!in_array($mime,['application/pdf','image/png','image/jpeg'],true)) abort(404);
        $stream=Storage::disk('private')->readStream($resource->file_path);
        $headers=['Content-Type'=>$mime,'Content-Disposition'=>'inline; filename="'.str_replace(['"','\\'],['',''],basename($resource->original_file_name)).'"','X-Content-Type-Options'=>'nosniff'];
        if ($mime==='application/pdf') $headers['Content-Security-Policy']='sandbox';
        return response()->stream(fn()=>fpassthru($stream),200,$headers);
    }

    public function preview(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        $resource->loadCount('loves');
        $resource->setAttribute('loved_by_user', auth()->check() ? $resource->loves()->where('user_id',auth()->id())->exists() : false);
        if (!Storage::disk('private')->exists($resource->file_path)) {
            \Illuminate\Support\Facades\Log::warning('Missing academic resource file', ['resource_id'=>$resource->id]);
            return view('pages.previews.unavailable', ['title'=>$resource->title,'backUrl'=>route('resources.index')]);
        }
        $safe=['application/pdf','image/png','image/jpeg','text/plain'];
        $mime=$resource->mime_type;
        if (!in_array($mime,$safe,true)) return view('pages.previews.file', ['kind'=>'unsupported','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download']);
        if ($mime==='text/plain') return view('pages.previews.file', ['kind'=>'text','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download','content'=>Storage::disk('private')->get($resource->file_path)]);
        if ($mime==='image/png'||$mime==='image/jpeg') return view('pages.previews.file', ['kind'=>'image','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download','previewUrl'=>route('resources.preview.inline',$resource)]);
        if ($mime==='application/pdf') return view('pages.previews.file', ['kind'=>'pdf','resource'=>$resource,'title'=>$resource->title,'downloadRoute'=>'resources.download','previewUrl'=>route('resources.preview.inline',$resource)]);
        $filename=$resource->original_file_name;
        $stream=Storage::disk('private')->readStream($resource->file_path);
        $headers=['Content-Type'=>$mime,'Content-Disposition'=>'inline; filename="'.str_replace(['"','\\'],['',''],basename($filename)).'"','X-Content-Type-Options'=>'nosniff'];
        if ($mime==='application/pdf') $headers['Content-Security-Policy']='sandbox';
        return response()->stream(fn()=>fpassthru($stream),200,$headers);
    }

    public function download(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        if (!Storage::disk('private')->exists($resource->file_path)) {
            \Illuminate\Support\Facades\Log::warning('Missing academic resource file for download', ['resource_id'=>$resource->id]);
            return view('pages.previews.unavailable', ['title'=>$resource->title,'backUrl'=>route('resources.index')]);
        }
        return Storage::disk('private')->download($resource->file_path,$resource->original_file_name,['X-Content-Type-Options'=>'nosniff']);
    }

    public function destroy(AcademicResource $resource)
    {
        Gate::authorize('delete',$resource); Storage::disk('private')->delete($resource->file_path); $resource->delete();
        return back()->with('success','Resource deleted.');
    }
}
