<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAcademicResourceRequest;
use App\Models\AcademicResource;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AcademicResourceController extends Controller
{
    public function index(Request $request){$items=AcademicResource::with('user')->withCount('loves')->when($request->search,fn($q,$s)=>$q->where(fn($x)=>$x->where('title','like',"%{$s}%")->orWhere('description','like',"%{$s}%")))->when($request->category,fn($q,$c)=>$q->where('category',$c))->latest()->paginate(15)->withQueryString();$items->getCollection()->transform(function($item){$item->setAttribute('on_disk',Storage::disk('private')->exists($item->file_path));return $item;});return view('pages.admin.resources.index',compact('items'));}
    public function edit(AcademicResource $resource){$resource->load('user');return view('pages.admin.resources.edit',compact('resource'));}
    public function update(UpdateAcademicResourceRequest $request,AcademicResource $resource){$before=$resource->only(['title','description','category']);$resource->update($request->validated());$this->audit($request->user(),'update_resource',$resource,$before,$resource->only(['title','description','category']));return redirect()->route('admin.resources.index')->with('success','Resource updated.');}
    public function destroy(AcademicResource $resource){$admin=request()->user();Storage::disk('private')->delete($resource->file_path);$this->audit($admin,'delete_resource',$resource,['title'=>$resource->title]);$resource->delete();return redirect()->route('admin.resources.index')->with('success','Resource deleted.');}
    private function audit($admin,$action,$model,array $before,array $after=[]){AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>$action,'subject_type'=>$model::class,'subject_id'=>$model->id,'meta'=>['before'=>$before,'after'=>$after],'created_at'=>now()]);}
}
