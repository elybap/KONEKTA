<?php

use App\Http\Controllers\AcademicResourceController;
use App\Http\Controllers\AppreciationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HelpRequestController;
use App\Http\Controllers\ProfileController;
use App\Models\Appreciation;
use App\Models\HelpRequest;
use App\Models\AcademicResource;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $stats=['members'=>\App\Models\User::count(),'requests'=>HelpRequest::count(),'answered'=>HelpRequest::whereNotNull('id')->has('responses')->count(),'resources'=>AcademicResource::count()];
    $featuredRequests=HelpRequest::with('user')->withCount('responses')->latest()->take(2)->get();
    $featuredResources=AcademicResource::with('user')->latest()->take(3)->get();
    $appreciations=Appreciation::with(['sender','recipient'])->latest()->take(3)->get();
    return view('pages.home',compact('stats','featuredRequests','featuredResources','appreciations'));
})->name('home');

Route::view('/about', 'pages.about')->name('about');
Route::view('/how-it-works', 'pages.about')->name('how-it-works');
Route::view('/access', 'pages.access')->name('access');
Route::view('/contact', 'pages.contact')->name('contact');
Route::view('/style-guide', 'pages.style')->name('style-guide');

Route::get('/requests', [HelpRequestController::class,'index'])->name('requests.index');
Route::get('/requests/{helpRequest}', [HelpRequestController::class,'show'])->name('requests.show');
Route::get('/resources', [AcademicResourceController::class,'index'])->name('resources.index');
Route::get('/students/{user}', [ProfileController::class,'show'])->name('profile.show');

Route::middleware(['auth','verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/requests', [HelpRequestController::class,'store'])->middleware('throttle:uploads')->name('requests.store');
    Route::put('/requests/{helpRequest}', [HelpRequestController::class,'update'])->name('requests.update');
    Route::delete('/requests/{helpRequest}', [HelpRequestController::class,'destroy'])->name('requests.destroy');
    Route::post('/requests/{helpRequest}/respond', [HelpRequestController::class,'respond'])->name('requests.respond');
    Route::patch('/requests/{helpRequest}/resolve', [HelpRequestController::class,'resolve'])->name('requests.resolve');
    Route::delete('/responses/{response}', [HelpRequestController::class,'deleteResponse'])->name('responses.destroy');

    Route::post('/resources', [AcademicResourceController::class,'store'])->middleware('throttle:uploads')->name('resources.store');
    Route::get('/resources/{resource}/download', [AcademicResourceController::class,'download'])->name('resources.download');
    Route::delete('/resources/{resource}', [AcademicResourceController::class,'destroy'])->name('resources.destroy');

    Route::get('/students/{user}/edit', [ProfileController::class,'edit'])->name('profile.edit.public');
    Route::put('/profile', [ProfileController::class,'update'])->name('profile.update');
    Route::post('/appreciations', [AppreciationController::class,'store'])->name('appreciations.store');

    Route::post('/notifications/read-all', function () { auth()->user()->unreadNotifications->markAsRead(); return back(); })->name('notifications.readAll');
});

Route::post('/contact', [FeedbackController::class,'store'])->middleware('throttle:feedback')->name('contact.store');

require __DIR__.'/settings.php';
