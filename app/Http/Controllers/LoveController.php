<?php

namespace App\Http\Controllers;

use App\Models\AcademicResource;
use App\Models\Love;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoveController extends Controller
{
    public function toggle(Request $request)
    {
        if (!$request->user()->hasVerifiedEmail()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Verify your email to send hearts.'], 403);
            }

            return redirect()->route('verification.notice')->withErrors(['love' => 'Verify your email first to send hearts.']);
        }

        $request->validate([
            'lovable_type'=>'required|in:resource,profile',
            'lovable_id'=>'required|integer',
        ]);

        $map=['resource'=>AcademicResource::class,'profile'=>User::class];
        $model=$map[$request->lovable_type]::findOrFail($request->lovable_id);

        if ($model instanceof User && $model->id === $request->user()->id) {
            return $request->expectsJson()?response()->json(['message'=>'You cannot love your own profile'],422):back()->withErrors(['love'=>'You cannot love your own profile.']);
        }
        if ($model instanceof AcademicResource && $model->user_id === $request->user()->id) {
            return $request->expectsJson()?response()->json(['message'=>'You cannot love your own resource'],422):back()->withErrors(['love'=>'You cannot love your own resource.']);
        }

        try {
            [$loved, $count, $ownerLoveCount] = DB::transaction(function () use ($request, $model) {
                $love = Love::query()
                    ->where('user_id', $request->user()->id)
                    ->where('lovable_type', $request->lovable_type)
                    ->where('lovable_id', $model->id)
                    ->lockForUpdate()
                    ->first();

                if ($love) {
                    $love->delete();
                    $loved = false;
                } else {
                    Love::create([
                        'user_id' => $request->user()->id,
                        'lovable_type' => $request->lovable_type,
                        'lovable_id' => $model->id,
                    ]);
                    $loved = true;
                }

                $count = $request->lovable_type === 'profile'
                    ? $this->profileLoveCount($model)
                    : Love::where('lovable_type', 'resource')->where('lovable_id', $model->id)->count();
                $owner = $model instanceof User ? $model : $model->user;

                return [$loved, $count, $this->profileLoveCount($owner)];
            });
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? (string) $exception->getCode();
            $message = strtolower($exception->getMessage());
            $isUniqueConflict = in_array($sqlState, ['23000', '23505'], true)
                && (str_contains($message, 'unique') || str_contains($message, 'duplicate'));

            if (!$isUniqueConflict) throw $exception;

            return response()->json(['message' => 'That heart changed at the same time. Please try again.'], 409);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'loved' => $loved,
                'count' => $count,
                'owner_love_count' => $ownerLoveCount,
            ]);
        }

        return back()->with('success', $loved ? 'Loved.' : 'Love removed.');
    }

    private function profileLoveCount(User $user): int
    {
        return Love::where('lovable_type', 'profile')->where('lovable_id', $user->id)->count()
            + Love::where('lovable_type', 'resource')
                ->whereIn('lovable_id', AcademicResource::where('user_id', $user->id)->select('id'))
                ->count();
    }
}
