<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use App\Services\MessagingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request, MessagingService $service): View
    {
        $user = $request->user();
        $activeConversationId = null;
        $connectionError = null;

        if ($request->filled('conversation')) {
            $conversation = Conversation::findOrFail((int) $request->integer('conversation'));
            Gate::forUser($user)->authorize('view', $conversation);
            $conversation->markAsReadFor($user);
            $activeConversationId = $conversation->id;
        } elseif ($request->filled('with')) {
            $target = User::findOrFail((int) $request->integer('with'));
            if ($target->id === $user->id) {
                $connectionError = 'You cannot message yourself.';
            } elseif (! $user->isConnectedWith($target)) {
                $connectionError = 'Connect with this student first before sending a message.';
            } else {
                try {
                    $conversation = $service->startConversation($user, $target);
                    $conversation->markAsReadFor($user);
                    $activeConversationId = $conversation->id;
                } catch (AuthorizationException $e) {
                    $connectionError = $e->getMessage();
                }
            }
        }

        return view('pages.messages.index', [
            'activeConversationId' => $activeConversationId,
            'connectionError' => $connectionError,
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        Gate::forUser($request->user())->authorize('view', $conversation);
        $conversation->markAsReadFor($request->user());

        return view('pages.messages.index', [
            'activeConversationId' => $conversation->id,
            'connectionError' => null,
        ]);
    }

    public function start(Request $request, User $user, MessagingService $service): RedirectResponse
    {
        $conversation = $service->startConversation($request->user(), $user);

        return redirect()->route('messages.index', ['conversation' => $conversation->id]);
    }

    public function store(Request $request, Conversation $conversation, MessagingService $service): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = $service->sendMessage($request->user(), $conversation, (string) $validated['body']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], 201);
        }

        return redirect()->route('messages.index', ['conversation' => $conversation->id]);
    }
}
