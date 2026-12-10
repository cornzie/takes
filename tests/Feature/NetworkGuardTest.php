<?php

namespace Tests\Feature;

use App\Models\AsnVerdict;
use App\Models\User;
use App\Support\Network\AsnJudge;
use App\Support\Network\NetworkGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use Tests\TestCase;

class NetworkGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ipinfo.token' => 'test-token', 'services.anthropic.key' => 'test-key']);
    }

    private function network(string $asn, string $name, string $domain): void
    {
        Http::fake(['api.ipinfo.io/*' => Http::response([
            'ip' => '203.0.113.9', 'asn' => $asn, 'as_name' => $name, 'as_domain' => $domain, 'country_code' => 'NG',
        ])]);
    }

    private function visit(string $ip = '8.8.4.4'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone) Safari/604.1')
            ->get(route('swipe'));
    }

    public function test_known_cloud_provider_is_blocked_without_asking_ai(): void
    {
        $this->network('AS16509', 'Amazon.com, Inc.', 'amazon.com');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldNotReceive('judge'));

        $this->visit()->assertRedirect(route('home'))->assertSessionHas('network_blocked');

        $this->assertSame(0, User::count());
        $this->assertSame('list', AsnVerdict::findOrFail('AS16509')->source);
    }

    public function test_unfamiliar_network_is_judged_once_and_remembered(): void
    {
        $this->network('AS29465', 'MTN Nigeria', 'mtnnigeria.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')->once()
            ->andReturn(['verdict' => AsnVerdict::RESIDENTIAL, 'reason' => 'Mobile carrier.']));

        $this->visit()->assertOk();
        Auth::forgetGuards();
        $this->flushSession();
        $this->visit()->assertOk();

        $this->assertSame(2, User::count());
        $guest = User::firstOrFail();
        $this->assertSame('AS29465', $guest->asn);
        $this->assertStringContainsString('iPhone', (string) $guest->user_agent);
        $this->assertSame('ai', AsnVerdict::findOrFail('AS29465')->source);
    }

    public function test_network_judged_as_hosting_is_blocked_and_vpn_users_are_told_how_to_play(): void
    {
        $this->network('AS9009', 'M247 Europe SRL', 'm247.ro');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')->once()
            ->andReturn(['verdict' => AsnVerdict::HOSTING, 'reason' => 'VPN hosting.']));

        $this->visit()->assertRedirect(route('home'));
        $this->get(route('home'))->assertSee('on a VPN or a server network')->assertSee(route('login'));
        $this->assertSame(0, User::count());
    }

    public function test_visitors_get_in_when_ipinfo_is_down(): void
    {
        Http::fake(['api.ipinfo.io/*' => Http::response('', 500)]);
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldNotReceive('judge'));

        $this->visit()->assertOk();
        $this->assertSame(1, User::count());
    }

    public function test_visitors_get_in_when_ai_is_down_and_ai_is_not_retried_immediately(): void
    {
        $this->network('AS37148', 'Globacom', 'gloworld.com');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')->once()->andReturnNull());

        $this->visit()->assertOk();
        Auth::forgetGuards();
        $this->flushSession();
        $this->visit()->assertOk();

        $this->assertSame(2, User::count());
        $this->assertNull(AsnVerdict::find('AS37148'));
    }

    public function test_manual_override_wins(): void
    {
        $this->network('AS16509', 'Amazon.com, Inc.', 'amazon.com');
        $this->artisan('asn:set', ['asn' => 'as16509', 'verdict' => 'residential'])->assertSuccessful();

        $this->visit()->assertOk();
    }

    public function test_private_addresses_are_never_looked_up(): void
    {
        Http::fake();

        $this->visit('127.0.0.1')->assertOk();
        Http::assertNothingSent();
    }

    public function test_ipinfo_token_is_sent_in_a_header_not_the_url(): void
    {
        $this->network('AS7922', 'Comcast Cable', 'comcast.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')
            ->andReturn(['verdict' => AsnVerdict::RESIDENTIAL, 'reason' => 'Home ISP.']));

        $this->visit()->assertOk();

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-token')
            && ! str_contains($request->url(), 'test-token'));
    }

    public function test_any_failure_inside_the_guard_lets_the_visitor_in(): void
    {
        $this->network('AS7922', 'Comcast Cable', 'comcast.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')
            ->andThrow(new \RuntimeException('boom')));

        $this->visit()->assertOk();
        $this->assertSame(1, User::count());
        // Even a throw leaves the backoff in place, so the next visitor doesn't retry at once.
        $this->assertTrue(Cache::has('asn-judge-failed:AS7922'));
        $this->assertSame(1, RateLimiter::attempts('asn-judge'));
    }

    public function test_each_ai_call_counts_once_against_the_cap(): void
    {
        $this->network('AS29465', 'MTN Nigeria', 'mtnnigeria.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')->once()
            ->andReturnUsing(function () {
                // The slot is taken before the call, not after it.
                $this->assertSame(1, RateLimiter::attempts('asn-judge'));

                return ['verdict' => AsnVerdict::RESIDENTIAL, 'reason' => 'Mobile carrier.'];
            }));

        $this->visit()->assertOk();

        $this->assertSame(1, RateLimiter::attempts('asn-judge'));
        $this->assertFalse(Cache::has('asn-judge-failed:AS29465'));
    }

    public function test_no_api_key_skips_the_ai_without_using_the_cap(): void
    {
        $this->network('AS29465', 'MTN Nigeria', 'mtnnigeria.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnFalse()->getMock()->shouldNotReceive('judge'));

        $this->visit()->assertOk();

        $this->assertSame(0, RateLimiter::attempts('asn-judge'));
        $this->assertNull(AsnVerdict::find('AS29465'));
    }

    public function test_ai_calls_for_new_networks_are_capped(): void
    {
        RateLimiter::increment('asn-judge', 3600, NetworkGuard::AI_CALLS_PER_HOUR);
        $this->network('AS7922', 'Comcast Cable', 'comcast.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldNotReceive('judge'));

        $this->visit()->assertOk();
        $this->assertNull(AsnVerdict::find('AS7922'));
    }

    public function test_the_last_call_under_the_cap_is_still_made(): void
    {
        RateLimiter::increment('asn-judge', 3600, NetworkGuard::AI_CALLS_PER_HOUR - 1);
        $this->network('AS7922', 'Comcast Cable', 'comcast.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')->once()
            ->andReturn(['verdict' => AsnVerdict::RESIDENTIAL, 'reason' => 'Home ISP.']));

        $this->visit()->assertOk();
        $this->assertSame(AsnVerdict::RESIDENTIAL, AsnVerdict::findOrFail('AS7922')->verdict);
    }

    public function test_a_verdict_stored_first_by_someone_else_wins(): void
    {
        $this->network('AS7922', 'Comcast Cable', 'comcast.net');
        $this->mock(AsnJudge::class, fn (MockInterface $m) => $m->allows('isConfigured')->andReturnTrue()->getMock()->shouldReceive('judge')->once()
            ->andReturnUsing(function () {
                // A manual override lands while the AI is thinking.
                AsnVerdict::create(['asn' => 'AS7922', 'verdict' => AsnVerdict::HOSTING, 'source' => 'manual', 'reason' => 'Admin says so.']);

                return ['verdict' => AsnVerdict::RESIDENTIAL, 'reason' => 'Home ISP.'];
            }));

        $this->visit()->assertRedirect(route('home'));
        $this->assertSame('manual', AsnVerdict::findOrFail('AS7922')->source);
        $this->assertSame(0, User::count());
    }
}
