<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $counts = [
            'users'=>\App\Models\User::count(),
            'requests'=>\App\Models\HelpRequest::count(),
            'open'=>\App\Models\HelpRequest::where('status','open')->count(),
            'in_progress'=>\App\Models\HelpRequest::where('status','in_progress')->count(),
            'resolved'=>\App\Models\HelpRequest::where('status','resolved')->count(),
            'responses'=>\App\Models\HelpResponse::count(),
            'resources'=>\App\Models\AcademicResource::count(),
            'appreciations'=>\App\Models\Appreciation::count(),
            'feedback'=>\App\Models\FeedbackMessage::count(),
        ];
        $activity=\App\Models\AdminAuditLog::with('admin')->latest('created_at')->take(12)->get();
        $recentRequests=\App\Models\HelpRequest::with('user')->withCount('responses')->latest()->take(8)->get();
        return view('pages.admin.dashboard', compact('counts','activity','recentRequests'));
    }
}
