<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Appreciation;
use Illuminate\Http\Request;

class AppreciationController extends Controller
{
    public function index(Request $request){$items=Appreciation::with(['sender','recipient','helpRequest'])->when($request->search,fn($q,$s)=>$q->where('message','like',"%{$s}%"))->latest()->paginate(15)->withQueryString();return view('pages.admin.appreciations.index',compact('items'));}
    public function destroy(Appreciation $appreciation){$admin=request()->user();AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>'delete_appreciation','subject_type'=>$appreciation::class,'subject_id'=>$appreciation->id,'meta'=>['message'=>$appreciation->message],'created_at'=>now()]);$appreciation->delete();return redirect()->route('admin.appreciations.index')->with('success','Appreciation deleted.');}
}
