<?php

use App\Http\Middleware\EnsureGuestIdentity;
use App\Livewire\Hottest;
use App\Livewire\Swipe;
use App\Livewire\Twins;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Open mode: no account needed. Visitors get a guest identity on first visit.
Route::middleware([EnsureGuestIdentity::class])->group(function () {
    Route::redirect('dashboard', 'swipe')->name('dashboard');
    Route::livewire('swipe', Swipe::class)->name('swipe');
    Route::livewire('twins', Twins::class)->name('twins');
    Route::livewire('hottest', Hottest::class)->name('hottest');
});

require __DIR__.'/settings.php';
