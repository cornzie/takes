<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Network\NetworkGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Open mode: anyone without an account gets a guest identity (a real user row
 * with a fun handle), remembered by cookie, so they can vote and post at once.
 */
class EnsureGuestIdentity
{
    /** New guest identities allowed per IP per hour. Generous: venues share one IP. */
    public const PER_IP_PER_HOUR = 60;

    private const ADJECTIVES = ['Spicy', 'Salty', 'Bold', 'Sneaky', 'Fiery', 'Chill', 'Loud', 'Witty', 'Grumpy', 'Cosmic', 'Rogue', 'Smug'];

    private const ANIMALS = ['Pangolin', 'Otter', 'Falcon', 'Badger', 'Llama', 'Gecko', 'Walrus', 'Lynx', 'Puffin', 'Mongoose', 'Yak', 'Narwhal'];

    /**
     * Crawlers and link-preview fetchers, by their own bot names. Kept specific so
     * in-app browsers (LinkedInApp, Telegram-Android) and phones like Cubot get in.
     */
    private const BOT_PATTERN = '/\\bbot\\b|bot\\/|slackbot|telegrambot|crawler|spider|slurp|facebookexternalhit|embedly|whatsapp\\/|headlesschrome|skypeuripreview/i';

    public function __construct(private NetworkGuard $network) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            // Prefetch/prerender: refuse without redirecting, so the browser discards
            // it and makes a real request when the person actually navigates.
            if ($this->isPrefetch($request)) {
                return response('', 503, ['Cache-Control' => 'no-store']);
            }

            if (! $this->isRealVisit($request)) {
                return redirect()->route('home');
            }

            // Hosting/datacenter networks (where scripts run) can't mint guests.
            // Real people on a VPN are pointed to log in or sign up instead.
            $network = $this->network->check((string) $request->ip());
            if ($network['blocked']) {
                return redirect()->route('home')->with('network_blocked', true);
            }

            $key = 'guest-create:'.$request->ip();

            if (RateLimiter::tooManyAttempts($key, self::PER_IP_PER_HOUR)) {
                abort(429, 'Too many new visitors from this network. Try again later.');
            }

            RateLimiter::hit($key, 3600);
            Auth::login($this->createGuest($request, $network['asn']), remember: true);
            $request->session()->regenerate();
        }

        return $next($request);
    }

    private function isRealVisit(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $request->isMethod('GET')
            && $agent !== ''
            && ! preg_match(self::BOT_PATTERN, $agent);
    }

    private function isPrefetch(Request $request): bool
    {
        return $request->header('Purpose') === 'prefetch' || $request->header('Sec-Purpose') !== null;
    }

    private function createGuest(Request $request, ?string $asn): User
    {
        $user = new User;
        $user->forceFill([
            'name' => Str::of(self::ADJECTIVES[array_rand(self::ADJECTIVES)])
                ->append(' ', self::ANIMALS[array_rand(self::ANIMALS)], ' ', (string) random_int(10, 99))
                ->toString(),
            'email' => 'guest-'.Str::uuid().'@guests.invalid',
            'password' => Str::random(40),
            'is_guest' => true,
            // Kept to spot bursts of look-alike guests later.
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
            'asn' => $asn,
        ])->save();

        return $user;
    }
}
