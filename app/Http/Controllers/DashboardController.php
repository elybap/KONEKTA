<?php

namespace App\Http\Controllers;

use App\Models\AcademicResource;
use App\Models\HelpRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user=$request->user();
        $stats=[
            'requests'=>$user->helpRequests()->count(),
            'responses'=>$user->helpResponses()->count(),
            'resources'=>$user->academicResources()->count(),
            'appreciations'=>$user->receivedAppreciations()->count(),
        ];
        $requests=$user->helpRequests()->withCount('responses')->latest()->take(6)->get();
        $resources=$user->academicResources()->latest()->take(6)->get();
        $appreciations=$user->receivedAppreciations()->with('sender')->latest()->take(6)->get();
        return view('pages.dashboard',compact('user','stats','requests','resources','appreciations'));
    }
}
