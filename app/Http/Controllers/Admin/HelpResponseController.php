<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHelpResponseRequest;
use App\Models\AdminAuditLog;
use App\Models\HelpResponse;
use Illuminate\Http\Request;

class HelpResponseController extends Controller
{
    public function index(Request $request){$items=HelpResponse::with(['user','request'])->when($request->search,fn($q,$s)=>$q->where('response','like',"%{$s}%"))->latest()->paginate(15)->withQueryString();return view('pages.admin.responses.index',compact('items'));}
    public function edit(HelpResponse $response){$response->load(['user','request']);return view('pages.admin.responses.edit',compact('response'));}
    public function update(UpdateHelpResponseRequest $request,HelpResponse $response){$before=$response->response;$response->update($request->validated());$this->audit($request->user(),'update_response',$response,['response'=>$before],$response->only(['response']));return redirect()->route('admin.responses.index')->with('success','Response updated.');}
    public function destroy(HelpResponse $response){$admin=request()->user();$this->audit($admin,'delete_response',$response,['response'=>$response->response]);$response->delete();return redirect()->route('admin.responses.index')->with('success','Response deleted.');}
    private function audit($admin,$action,$model,array $before,array $after=[]){AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>$action,'subject_type'=>$model::class,'subject_id'=>$model->id,'meta'=>['before'=>$before,'after'=>$after],'created_at'=>now()]);}
}
