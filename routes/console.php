<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('guests:prune', function () {
    // Guest identities that never voted or posted (drive-by visits) after a day.
    $deleted = User::query()
        ->where('is_guest', true)
        ->where('created_at', '<', now()->subDay())
        ->whereNotExists(fn ($q) => $q->from('votes')->whereColumn('votes.voter_id', 'users.id'))
        ->whereNotExists(fn ($q) => $q->from('take_authors')->whereColumn('take_authors.author_id', 'users.id'))
        ->whereNotExists(fn ($q) => $q->from('reveals')->whereColumn('reveals.requester_id', 'users.id'))
        ->delete();

    $this->info("Pruned {$deleted} unused guest identities.");
})->purpose('Delete guest identities that never voted, posted or asked to reveal');

Schedule::command('guests:prune')->daily();
