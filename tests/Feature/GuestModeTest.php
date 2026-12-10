<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureGuestIdentity;
use App\Livewire\Swipe;
use App\Models\Take;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class GuestModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_gets_a_guest_identity_and_can_swipe(): void
    {
        Take::create(['body' => 'Open mode is fun']);

        $this->get(route('swipe'))->assertOk()->assertSee('Open mode is fun')->assertSee('Guest');

        $guest = User::sole();
        $this->assertTrue($guest->is_guest);
        $this->assertAuthenticatedAs($guest);
        $this->assertStringEndsWith('@guests.invalid', $guest->email);
    }

    public function test_the_same_visitor_keeps_one_identity(): void
    {
        $this->get(route('swipe'));

        // Drop the in-memory user so the next requests must recognise the visitor from the session.
        Auth::forgetGuards();
        $this->get(route('twins'))->assertOk();
        Auth::forgetGuards();
        $this->get(route('hottest'))->assertOk();

        $this->assertSame(1, User::count());
    }

    public function test_crawlers_get_the_landing_page_and_no_identity(): void
    {
        $this->withHeader('User-Agent', 'Slackbot-LinkExpanding 1.0')
            ->get(route('swipe'))
            ->assertRedirect(route('home'));

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_in_app_browsers_and_cubot_phones_are_not_mistaken_for_bots(): void
    {
        foreach ([
            'Mozilla/5.0 (iPhone) AppleWebKit/605.1.15 LinkedInApp/9.1',
            'Mozilla/5.0 (Linux; Android 13) Chrome/120 Telegram-Android/10.0',
            'Mozilla/5.0 (Linux; Android 12; Cubot KingKong 9) Chrome/120 Mobile Safari/537.36',
        ] as $agent) {
            Auth::forgetGuards();
            $this->flushSession();
            $this->withHeader('User-Agent', $agent)->get(route('swipe'))->assertOk();
        }

        $this->assertSame(3, User::count());
    }

    public function test_prefetches_are_refused_without_a_redirect_or_identity(): void
    {
        $this->withHeader('Sec-Purpose', 'prefetch;prerender')
            ->get(route('swipe'))
            ->assertStatus(503)
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame(0, User::count());
    }

    public function test_a_guest_can_leave_to_log_in_with_a_real_account(): void
    {
        $this->get(route('swipe'));

        $this->post(route('guest.leave'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertOk();
    }

    public function test_unused_guests_are_pruned_after_a_day(): void
    {
        $stale = User::factory()->create(['is_guest' => true, 'created_at' => now()->subDays(2)]);
        $active = User::factory()->create(['is_guest' => true, 'created_at' => now()->subDays(2)]);
        $take = Take::create(['body' => 'Kept because someone voted']);
        DB::table('votes')->insert(['take_id' => $take->id, 'voter_id' => $active->id, 'agree' => true]);
        $fresh = User::factory()->create(['is_guest' => true]);
        $account = User::factory()->create(['created_at' => now()->subDays(2)]);

        $this->artisan('guests:prune')->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelExists($active);
        $this->assertModelExists($fresh);
        $this->assertModelExists($account);
    }

    public function test_guest_creation_is_rate_limited_per_ip(): void
    {
        foreach (range(1, EnsureGuestIdentity::PER_IP_PER_HOUR) as $i) {
            $this->get(route('swipe'))->assertOk();
            Auth::forgetGuards();
            $this->flushSession();
        }

        $this->get(route('swipe'))->assertStatus(429);
    }

    public function test_guests_cannot_open_account_settings(): void
    {
        $guest = User::factory()->create(['is_guest' => true]);

        $this->actingAs($guest)->get(route('profile.edit'))->assertRedirect(route('swipe'));
    }

    public function test_votes_are_rate_limited(): void
    {
        $user = User::factory()->create();
        $takes = collect(range(1, Swipe::VOTES_PER_MINUTE + 1))
            ->map(fn (int $n) => Take::create(['body' => "Take {$n}"]));
        $component = Livewire::actingAs($user)->test(Swipe::class);

        foreach ($takes as $ignored) {
            $component->call('vote', $component->get('takeId'), true);
        }

        $this->assertDatabaseCount('votes', Swipe::VOTES_PER_MINUTE);
    }
}
