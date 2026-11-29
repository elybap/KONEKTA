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
        $resources=AcademicResource::query()->with('user')->when($request->search,fn($q,$s)=>$q->where(fn($x)=>$x->where('title','like',"%{$s}%")->orWhere('description','like',"%{$s}%")))->when($request->category,fn($q,$c)=>$q->where('category',$c))->latest()->paginate(12)->withQueryString();
        return view('pages.resources.index',compact('resources'));
    }

    public function store(StoreAcademicResourceRequest $request)
    {
        $file=$request->file('file');
        $path=$file->store('academic-resources','private');
        $resource=AcademicResource::create(['user_id'=>$request->user()->id,'title'=>$request->title,'description'=>$request->description,'category'=>$request->category,'file_path'=>$path,'original_file_name'=>$file->getClientOriginalName(),'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize()]);
        return redirect()->route('resources.index')->with('success','Resource uploaded.');
    }

    public function download(AcademicResource $resource)
    {
        Gate::authorize('view',$resource);
        return Storage::disk('private')->download($resource->file_path,$resource->original_file_name,['Content-Type'=>$resource->mime_type]);
    }

    public function destroy(AcademicResource $resource)
    {
        Gate::authorize('delete',$resource); Storage::disk('private')->delete($resource->file_path); $resource->delete();
        return back()->with('success','Resource deleted.');
    }
}
