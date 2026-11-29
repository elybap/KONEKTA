<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedbackMessageRequest;
use App\Models\FeedbackMessage;

class FeedbackController extends Controller
{
    public function store(StoreFeedbackMessageRequest $request)
    {
        FeedbackMessage::create($request->validated());
        return back()->with('success','Your feedback was sent. Thank you!');
    }
}
