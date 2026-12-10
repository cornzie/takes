<?php

use App\Livewire\Swipe;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', 'swipe')->name('dashboard');
    Route::livewire('swipe', Swipe::class)->name('swipe');
});

require __DIR__.'/settings.php';
