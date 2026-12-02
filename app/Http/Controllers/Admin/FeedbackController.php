<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\FeedbackMessage;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function index(Request $request){$items=FeedbackMessage::query()->when($request->search,fn($q,$s)=>$q->where(fn($x)=>$x->where('name','like',"%{$s}%")->orWhere('email','like',"%{$s}%")->orWhere('subject','like',"%{$s}%")))->latest()->paginate(15)->withQueryString();return view('pages.admin.feedback.index',compact('items'));}
    public function toggle(FeedbackMessage $feedback){$admin=request()->user();$feedback->update(['read_at'=>$feedback->read_at?null:now()]);AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>'toggle_feedback_read','subject_type'=>$feedback::class,'subject_id'=>$feedback->id,'meta'=>['read_at'=>$feedback->read_at],'created_at'=>now()]);return back()->with('success','Feedback status updated.');}
    public function destroy(FeedbackMessage $feedback){$admin=request()->user();AdminAuditLog::create(['admin_id'=>$admin->id,'action'=>'delete_feedback','subject_type'=>$feedback::class,'subject_id'=>$feedback->id,'meta'=>['subject'=>$feedback->subject],'created_at'=>now()]);$feedback->delete();return redirect()->route('admin.feedback.index')->with('success','Feedback deleted.');}
}
