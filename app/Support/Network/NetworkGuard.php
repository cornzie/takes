<?php

namespace App\Support\Network;

use App\Models\AsnVerdict;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Decides whether a new guest identity may be created from a network.
 * Known cloud providers are matched by domain; any other network is judged
 * once by AI and remembered. Every failure lets the visitor in.
 */
class NetworkGuard
{
    /** Clear-cut hosting providers: no AI call needed. */
    public const KNOWN_HOSTING_DOMAINS = [
        'amazon.com', 'amazonaws.com', 'digitalocean.com', 'hetzner.com', 'hetzner.de', 'ovh.com', 'ovhcloud.com',
        'linode.com', 'vultr.com', 'choopa.com', 'contabo.com', 'leaseweb.com', 'scaleway.com',
        'alibabacloud.com', 'aliyun.com', 'm247.com', 'datacamp.co.uk', 'hostinger.com',
    ];

    /** Ceiling on AI calls for never-seen networks, across the whole app. */
    public const AI_CALLS_PER_HOUR = 200;

    public function __construct(private IpInfo $ipInfo, private AsnJudge $judge) {}

    /**
     * @return array{blocked: bool, asn: string|null}
     */
    public function check(string $ip): array
    {
        try {
            $info = $this->ipInfo->lookup($ip);

            if ($info === null) {
                return ['blocked' => false, 'asn' => null];
            }

            return ['blocked' => $this->verdictFor($info) === AsnVerdict::HOSTING, 'asn' => $info['asn']];
        } catch (Throwable $e) {
            // Whatever goes wrong (DB, cache, SDK), let the visitor in, but report it
            // with its stack trace so a bug that disables the guard gets noticed.
            report($e);

            return ['blocked' => false, 'asn' => null];
        }
    }

    /**
     * @param  array{asn: string, as_name: string|null, as_domain: string|null, country_code: string|null}  $info
     */
    private function verdictFor(array $info): string
    {
        $known = AsnVerdict::find($info['asn']);
        if ($known) {
            return $known->verdict;
        }

        if (in_array(strtolower((string) $info['as_domain']), self::KNOWN_HOSTING_DOMAINS, true)) {
            return $this->remember($info, AsnVerdict::HOSTING, 'list', 'Known cloud/hosting provider.');
        }

        // Don't hammer the AI while it's failing: skip this network for 10 minutes.
        $backoff = "asn-judge-failed:{$info['asn']}";
        if (Cache::has($backoff)) {
            return AsnVerdict::UNCLEAR;
        }

        // No API key: nothing to ask, and no reason to use up the hourly cap.
        if (! $this->judge->isConfigured()) {
            return AsnVerdict::UNCLEAR;
        }

        // Spoofed or random IPs could otherwise force one AI call per new network.
        // Reserve the slot before calling, so a burst of slow calls can't all slip
        // past the cap (increment is atomic; attempt() only counts after the call).
        if (RateLimiter::increment('asn-judge', 3600) > self::AI_CALLS_PER_HOUR) {
            return AsnVerdict::UNCLEAR;
        }

        // Back off first: if judge() throws, the next visitor still skips this network.
        Cache::put($backoff, true, now()->addMinutes(10));
        $judged = $this->judge->judge($info);

        if ($judged === null) {
            return AsnVerdict::UNCLEAR;
        }
        Cache::forget($backoff);

        return $this->remember($info, $judged['verdict'], 'ai', $judged['reason']);
    }

    /**
     * @param  array{asn: string, as_name: string|null, as_domain: string|null, country_code: string|null}  $info
     */
    private function remember(array $info, string $verdict, string $source, string $reason): string
    {
        // createOrFirst: two first visits from the same network at once don't collide.
        AsnVerdict::createOrFirst(['asn' => $info['asn']], [
            'as_name' => $info['as_name'] !== null ? mb_substr($info['as_name'], 0, 255) : null,
            'as_domain' => $info['as_domain'] !== null ? mb_substr($info['as_domain'], 0, 255) : null,
            'verdict' => $verdict,
            'source' => $source,
            'reason' => $reason,
        ]);

        return $verdict;
    }
}
