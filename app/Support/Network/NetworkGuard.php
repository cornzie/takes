<?php

namespace App\Support\Network;

use App\Models\AsnVerdict;
use Illuminate\Support\Facades\Cache;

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
        'linode.com', 'vultr.com', 'choopa.com', 'contabo.com', 'leaseweb.com', 'scaleway.com', 'oracle.com',
        'alibabacloud.com', 'aliyun.com', 'm247.com', 'datacamp.co.uk', 'hostinger.com', 'ionos.com', 'azure.com',
    ];

    public function __construct(private IpInfo $ipInfo, private AsnJudge $judge) {}

    /**
     * @return array{blocked: bool, asn: string|null}
     */
    public function check(string $ip): array
    {
        $info = $this->ipInfo->lookup($ip);

        if ($info === null) {
            return ['blocked' => false, 'asn' => null];
        }

        $verdict = $this->verdictFor($info);

        return ['blocked' => $verdict === AsnVerdict::HOSTING, 'asn' => $info['asn']];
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

        $judged = $this->judge->judge($info);
        if ($judged === null) {
            Cache::put($backoff, true, now()->addMinutes(10));

            return AsnVerdict::UNCLEAR;
        }

        return $this->remember($info, $judged['verdict'], 'ai', $judged['reason']);
    }

    /**
     * @param  array{asn: string, as_name: string|null, as_domain: string|null, country_code: string|null}  $info
     */
    private function remember(array $info, string $verdict, string $source, string $reason): string
    {
        AsnVerdict::firstOrCreate(['asn' => $info['asn']], [
            'as_name' => $info['as_name'] !== null ? mb_substr($info['as_name'], 0, 255) : null,
            'as_domain' => $info['as_domain'] !== null ? mb_substr($info['as_domain'], 0, 255) : null,
            'verdict' => $verdict,
            'source' => $source,
            'reason' => $reason,
        ]);

        return $verdict;
    }
}
