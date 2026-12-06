<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHelpRequestRequest;
use App\Models\AdminAuditLog;
use App\Models\HelpRequest;
use Illuminate\Http\Request;

class HelpRequestController extends Controller
{
    public function index(Request $request){$items=HelpRequest::with('user')->withCount('responses')->when($request->search,fn($q,$s)=>$q->where(fn($x)=>$x->where('title','like',"%{$s}%")->orWhere('description','like',"%{$s}%")))->when($request->status,fn($q,$s)=>$q->where('status',$s))->when($request->subject,fn($q,$s)=>$q->where('subject',$s))->latest()->paginate(15)->withQueryString();return view('pages.admin.help-requests.index',compact('items'));}
    public function edit(HelpRequest $helpRequest){$helpRequest->load('user');return view('pages.admin.help-requests.edit',compact('helpRequest'));}
    public function update(UpdateHelpRequestRequest $request,HelpRequest $helpRequest){$before=$helpRequest->only(['title','subject','description','status']);$helpRequest->update($request->validated());$this->audit($request->user(),'update_help_request',$helpRequest,$before,$helpRequest->only(['title','subject','description','status']));return redirect()->route('admin.help-requests.index')->with('success','Help request updated.');}
    public function destroy(HelpRequest $helpRequest){$admin=request()->user();$this->audit($admin,'delete_help_request',$helpRequest,['title'=>$helpRequest->title]);$helpRequest->delete();return redirect()->route('admin.help-requests.index')->with('success','Help request deleted.');}
    private function audit($admin,$action,$model,array $before,array $after=[]){AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>$action,'subject_type'=>$model::class,'subject_id'=>$model->id,'meta'=>['before'=>$before,'after'=>$after],'created_at'=>now()]);}
}
