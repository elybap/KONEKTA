<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class ResendVerificationController extends Controller
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate(['email' => 'required|email|max:254']);
        $email = mb_strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user && !$user->hasVerifiedEmail()) {
            if (! $user->sendEmailVerificationNotification()) {
                return back()->withErrors([
                    'email' => 'We could not send a verification email right now. If this is your account, please try again shortly.',
                ])->withInput();
            }
        }

        return back()->with('success', 'If that address belongs to an account that needs verification, a new link will be sent.');
    }
}
