<?php

use App\Http\Controllers\Admin\PlaceRequestController;
use App\Http\Controllers\Auth\SignupController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/places/{place}', [PlaceController::class, 'show'])->name('places.show');
Route::get('/places/{place}/photos/{photo}', [PlaceController::class, 'photo'])->name('places.photo');
Route::get('/places/{place}/donation', [PlaceController::class, 'qr'])->name('places.qr');
Route::get('/storage/avatars/{filename}', [ProfileController::class, 'avatar'])
    ->where('filename', '[A-Za-z0-9_-]+\.(?i:jpe?g|png|webp)')
    ->name('profile.avatar');

Auth::routes(['register' => false, 'reset' => false, 'confirm' => false]);

Route::middleware('guest')->group(function () {
    Route::get('/register', [SignupController::class, 'create'])->name('register');
    Route::post('/register', [SignupController::class, 'store'])->middleware('throttle:12,10')->block();
    Route::get('/register/code', [SignupController::class, 'code'])->name('register.code');
    Route::post('/register/code', [SignupController::class, 'verify'])->name('register.verify')->middleware('throttle:15,10')->block();
    Route::post('/register/resend', [SignupController::class, 'resend'])->name('register.resend')->middleware('throttle:8,10')->block();
});

Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/unread', [ChatController::class, 'unread'])->name('chat.unread');
    Route::get('/chat/thread/{conversation}', [ChatController::class, 'index'])->name('chat.show');
    Route::post('/places/{place}/chat', [ChatController::class, 'start'])->name('chat.start');
    Route::post('/places/{place}/review-chat', [ChatController::class, 'review'])->name('chat.review');
    Route::get('/chat/{conversation}/messages', [ChatController::class, 'history'])->name('chat.history');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'send'])->middleware('throttle:60,1')->name('chat.send');
    Route::patch('/chat/{conversation}/read', [ChatController::class, 'read'])->name('chat.read');
    Route::post('/chat/{conversation}/signal', [ChatController::class, 'signal'])->middleware('throttle:240,1')->name('chat.signal');

    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::post('/chat/{conversation}/appointments', [ScheduleController::class, 'store'])->name('appointments.store');
    Route::patch('/schedule/{appointment}', [ScheduleController::class, 'complete'])->name('appointments.complete');
    Route::delete('/schedule/{appointment}', [ScheduleController::class, 'destroy'])->name('appointments.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('member')->group(function () {
        Route::get('/your-place', [PlaceController::class, 'mine'])->name('places.mine');
        Route::post('/your-place', [PlaceController::class, 'store'])->name('places.store');
        Route::get('/locations/search', [LocationController::class, 'search'])->middleware('throttle:60,1')->name('locations.search');
        Route::post('/locations/find', [LocationController::class, 'find'])->middleware('throttle:30,1')->name('locations.find');
        Route::get('/locations/reverse', [LocationController::class, 'reverse'])->middleware('throttle:60,1')->name('locations.reverse');
    });

    Route::prefix('/admin')->middleware('admin')->group(function () {
        Route::get('/place-requests', [PlaceRequestController::class, 'index'])->name('requests.index');
        Route::patch('/place-requests/{place}', [PlaceRequestController::class, 'approve'])->name('requests.approve');
    });
});
