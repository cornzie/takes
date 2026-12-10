<?php

use App\Models\AsnVerdict;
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

Artisan::command('asn:list', function () {
    $this->table(
        ['ASN', 'Name', 'Domain', 'Verdict', 'Source', 'Reason'],
        AsnVerdict::query()->orderBy('verdict')->get(['asn', 'as_name', 'as_domain', 'verdict', 'source', 'reason'])->toArray(),
    );
})->purpose('List network verdicts used by the open-mode spam guard');

Artisan::command('asn:set {asn} {verdict}', function (string $asn, string $verdict) {
    $allowed = [AsnVerdict::HOSTING, AsnVerdict::RESIDENTIAL, AsnVerdict::UNCLEAR];
    if (! in_array($verdict, $allowed, true)) {
        $this->error('Verdict must be one of: '.implode(', ', $allowed));

        return 1;
    }

    AsnVerdict::updateOrCreate(['asn' => strtoupper($asn)], ['verdict' => $verdict, 'source' => 'manual', 'reason' => 'Set by hand.']);
    $this->info(strtoupper($asn)." is now {$verdict}.");

    return 0;
})->purpose('Override the verdict for a network (ASN)');
