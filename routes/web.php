<?php

use App\Http\Controllers\AcademicResourceController;
use App\Http\Controllers\AppreciationController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\LoveController;
use App\Http\Controllers\HelpRequestController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResendVerificationController;
use App\Http\Controllers\StudentDirectoryController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\HelpRequestController as AdminHelpRequestController;
use App\Http\Controllers\Admin\HelpResponseController as AdminHelpResponseController;
use App\Http\Controllers\Admin\AcademicResourceController as AdminAcademicResourceController;
use App\Http\Controllers\Admin\AppreciationController as AdminAppreciationController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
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
Route::view('/free-access', 'pages.access')->name('free-access');
Route::view('/contact', 'pages.contact')->name('contact');
Route::view('/style-guide', 'pages.style')->name('style-guide');

// Replace Fortify's authenticated verification URL with signed, email-hash
// validation so opening the link on another device never requires a login.
Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware('throttle:6,1')
    ->name('verification.verify');
Route::post('/email/verification/resend', ResendVerificationController::class)
    ->middleware('throttle:6,1')
    ->name('verification.resend');

Route::get('/requests', [HelpRequestController::class,'index'])->name('requests.index');
Route::get('/requests/{helpRequest}', [HelpRequestController::class,'show'])->name('requests.show');
Route::get('/resources', [AcademicResourceController::class,'index'])->name('resources.index');
Route::get('/resources/{resource}/preview', [AcademicResourceController::class,'preview'])->middleware(['auth', 'verified'])->name('resources.preview');
Route::get('/resources/{resource}/preview-inline', [AcademicResourceController::class,'previewInline'])->middleware(['auth', 'verified'])->name('resources.preview.inline');
Route::get('/resources/{resource}/presentation-preview-inline', [AcademicResourceController::class,'presentationPreviewInline'])->middleware(['auth', 'verified'])->name('resources.presentation-preview.inline');
Route::get('/students', [StudentDirectoryController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('students.index');
Route::get('/students/{user}', [ProfileController::class,'show'])->name('profile.show');

Route::middleware(['auth','verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/connections', [ConnectionController::class, 'index'])->name('connections.index');
    Route::post('/connections', [ConnectionController::class, 'store'])->name('connections.store');
    Route::patch('/connections/{connection}/accept', [ConnectionController::class, 'accept'])->name('connections.accept');
    Route::patch('/connections/{connection}/decline', [ConnectionController::class, 'decline'])->name('connections.decline');
    Route::delete('/connections/{connection}', [ConnectionController::class, 'destroy'])->name('connections.cancel');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/start/{user}', [MessageController::class, 'start'])->name('messages.start');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->name('messages.store');
    Route::post('/requests', [HelpRequestController::class,'store'])->middleware('throttle:uploads')->name('requests.store');
    Route::get('/requests/{helpRequest}/attachment/preview', [HelpRequestController::class,'previewAttachment'])->name('requests.attachments.preview');
    Route::get('/requests/{helpRequest}/attachment/preview-inline', [HelpRequestController::class,'previewAttachmentInline'])->name('requests.attachments.preview.inline');
    Route::get('/requests/{helpRequest}/attachment/download', [HelpRequestController::class,'downloadAttachment'])->name('requests.attachments.download');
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
    Route::patch('/notifications/{id}/read', function (string $id) {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        $link = $notification->data['link'] ?? null;
        return $link ? redirect($link) : back();
    })->name('notifications.markRead');
});

// Keep love toggles behind authentication but let the endpoint return a
// specific JSON verification error instead of the generic verified redirect.
Route::post('/loves/toggle', [LoveController::class,'toggle'])
    ->middleware(['auth','throttle:60,1'])
    ->name('loves.toggle');

Route::post('/contact', [FeedbackController::class,'store'])->middleware('throttle:feedback')->name('contact.store');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'admin'])->group(function () {
    Route::get('/', [AdminController::class,'dashboard'])->name('dashboard');
    Route::get('/users', [AdminUserController::class,'index'])->name('users.index');
    Route::get('/users/{user}/edit', [AdminUserController::class,'edit'])->name('users.edit');
    Route::put('/users/{user}', [AdminUserController::class,'update'])->name('users.update');
    Route::patch('/users/{user}/verify-email', [AdminUserController::class,'markEmailVerified'])->name('users.verify-email');
    Route::delete('/users/{user}', [AdminUserController::class,'destroy'])->name('users.destroy');
    Route::get('/help-requests', [AdminHelpRequestController::class,'index'])->name('help-requests.index');
    Route::get('/help-requests/{helpRequest}/edit', [AdminHelpRequestController::class,'edit'])->name('help-requests.edit');
    Route::put('/help-requests/{helpRequest}', [AdminHelpRequestController::class,'update'])->name('help-requests.update');
    Route::delete('/help-requests/{helpRequest}', [AdminHelpRequestController::class,'destroy'])->name('help-requests.destroy');
    Route::get('/responses', [AdminHelpResponseController::class,'index'])->name('responses.index');
    Route::get('/responses/{response}/edit', [AdminHelpResponseController::class,'edit'])->name('responses.edit');
    Route::put('/responses/{response}', [AdminHelpResponseController::class,'update'])->name('responses.update');
    Route::delete('/responses/{response}', [AdminHelpResponseController::class,'destroy'])->name('responses.destroy');
    Route::get('/resources', [AdminAcademicResourceController::class,'index'])->name('resources.index');
    Route::get('/resources/{resource}/edit', [AdminAcademicResourceController::class,'edit'])->name('resources.edit');
    Route::put('/resources/{resource}', [AdminAcademicResourceController::class,'update'])->name('resources.update');
    Route::delete('/resources/{resource}', [AdminAcademicResourceController::class,'destroy'])->name('resources.destroy');
    Route::get('/appreciations', [AdminAppreciationController::class,'index'])->name('appreciations.index');
    Route::delete('/appreciations/{appreciation}', [AdminAppreciationController::class,'destroy'])->name('appreciations.destroy');
    Route::get('/feedback', [AdminFeedbackController::class,'index'])->name('feedback.index');
    Route::patch('/feedback/{feedback}/toggle', [AdminFeedbackController::class,'toggle'])->name('feedback.toggle');
    Route::delete('/feedback/{feedback}', [AdminFeedbackController::class,'destroy'])->name('feedback.destroy');
});

require __DIR__.'/settings.php';
