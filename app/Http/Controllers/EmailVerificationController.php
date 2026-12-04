<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmailVerificationController extends Controller
{
    public function __invoke(Request $request, string $id, string $hash)
    {
        $user = User::find($id);

        if ($request->hasValidSignature() && $user && hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            if ($user->hasVerifiedEmail()) {
                return response()->view('pages.auth.verification-link-status', ['reason' => 'already-verified']);
            }

            $verified = DB::transaction(function () use ($user) {
                if (!$user->markEmailAsVerified()) return false;
                $user->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'App\\Notifications\\AccountVerifiedNotification',
                    'data' => ['message' => 'Your account is verified'],
                    'read_at' => null,
                ]);

                return true;
            });

            if ($verified) event(new Verified($user));

            return redirect()->route('home')
                ->with('success', 'Your email is verified. Welcome to KONEKTA!')
                ->with('email_verified_welcome', true);
        }

        $expired = is_numeric($request->query('expires')) && now()->timestamp > (int) $request->query('expires');
        $reason = !$user || !$request->hasValidSignature() && !$expired || $user && !hash_equals(sha1($user->getEmailForVerification()), $hash)
            ? 'invalid'
            : ($expired ? 'expired' : 'already-verified');

        return response()->view('pages.auth.verification-link-status', compact('reason'));
    }
}
