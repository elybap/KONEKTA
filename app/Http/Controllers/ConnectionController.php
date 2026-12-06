<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\User;
use App\Services\ConnectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConnectionController extends Controller
{
    public function index(): View
    {
        return view('pages.connections.index');
    }

    public function store(Request $request, ConnectionService $service): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'receiver_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $receiver = User::findOrFail((int) $validated['receiver_id']);
        $connection = $service->sendRequest($request->user(), $receiver);

        if ($request->expectsJson()) {
            return response()->json([
                'connection' => $connection,
                'status' => $connection->status,
            ], 201);
        }

        return back()->with('success', 'Connection request sent.');
    }

    public function accept(Request $request, Connection $connection, ConnectionService $service): RedirectResponse|JsonResponse
    {
        $updated = $service->acceptRequest($request->user(), $connection);

        if ($request->expectsJson()) {
            return response()->json([
                'connection' => $updated,
                'status' => $updated->status,
            ]);
        }

        return back()->with('success', 'Connection request accepted.');
    }

    public function decline(Request $request, Connection $connection, ConnectionService $service): RedirectResponse|JsonResponse
    {
        $updated = $service->declineRequest($request->user(), $connection);

        if ($request->expectsJson()) {
            return response()->json([
                'connection' => $updated,
                'status' => $updated->status,
            ]);
        }

        return back()->with('success', 'Connection request declined.');
    }

    public function destroy(Request $request, Connection $connection, ConnectionService $service): RedirectResponse|JsonResponse
    {
        $service->cancelRequest($request->user(), $connection);

        if ($request->expectsJson()) {
            return response()->json(['canceled' => true]);
        }

        return back()->with('success', 'Connection request canceled.');
    }
}
