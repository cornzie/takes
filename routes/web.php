<?php

use App\Http\Controllers\LeaveGuestController;
use App\Http\Middleware\EnsureGuestIdentity;
use App\Livewire\Hottest;
use App\Livewire\Swipe;
use App\Livewire\Twins;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Open mode: no account needed. Visitors get a guest identity on first visit.
// `auth` comes after it so Livewire's update requests, which re-run `auth` but
// not custom middleware, still require a logged-in identity.
Route::middleware([EnsureGuestIdentity::class, 'auth'])->group(function () {
    Route::redirect('dashboard', 'swipe')->name('dashboard');
    Route::livewire('swipe', Swipe::class)->name('swipe');
    Route::livewire('twins', Twins::class)->name('twins');
    Route::livewire('hottest', Hottest::class)->name('hottest');
});

Route::post('leave-guest', LeaveGuestController::class)->middleware('auth')->name('guest.leave');

require __DIR__.'/settings.php';
