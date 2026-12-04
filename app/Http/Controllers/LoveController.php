<?php

namespace App\Http\Controllers;

use App\Models\AcademicResource;
use App\Models\Love;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoveController extends Controller
{
    public function toggle(Request $request)
    {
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

        $result=DB::transaction(function () use ($request,$model) {
            $love=Love::where('user_id',$request->user()->id)->where('lovable_type',$request->lovable_type)->where('lovable_id',$model->id)->first();
            if ($love) {
                $love->delete(); $loved=false;
            } else {
                Love::create(['user_id'=>$request->user()->id,'lovable_type'=>$request->lovable_type,'lovable_id'=>$model->id]); $loved=true;
            }
            $count=Love::where('lovable_type',$request->lovable_type)->where('lovable_id',$model->id)->count();
            return [$loved,$count];
        });

        if ($request->expectsJson()) return response()->json(['loved'=>$result[0],'count'=>$result[1]]);
        return back()->with('success',$result[0]?'Loved.':'Love removed.');
    }
}
