<?php

namespace App\Support\Network;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Looks up which network (ASN) an IP belongs to, via IPinfo Lite. */
class IpInfo
{
    /**
     * Null when there is no token, the IP is private/reserved, or IPinfo can't be
     * reached. Callers must treat null as "unknown" and let the visitor in.
     *
     * @return array{asn: string, as_name: string|null, as_domain: string|null, country_code: string|null}|null
     */
    public function lookup(string $ip): ?array
    {
        $token = config('services.ipinfo.token');
        $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        if (! is_string($token) || $token === '' || $public === false) {
            return null;
        }

        $cached = Cache::get("ipinfo:{$ip}");
        if (is_array($cached)) {
            return $this->parse($cached);
        }

        try {
            // Token in a header, not the URL, so it never shows up in error messages or logs.
            $response = Http::timeout(3)->connectTimeout(2)->acceptJson()->withToken($token)
                ->get('https://api.ipinfo.io/lite/'.urlencode($ip));
        } catch (Throwable $e) {
            Log::warning('IPinfo lookup failed', ['error' => $e->getMessage()]);

            return null;
        }

        $json = $response->json();
        $info = $response->successful() && is_array($json) ? $this->parse($json) : null;

        if ($info !== null) {
            Cache::put("ipinfo:{$ip}", $info, now()->addDay());
        }

        return $info;
    }

    /**
     * @param  array<mixed>  $json
     * @return array{asn: string, as_name: string|null, as_domain: string|null, country_code: string|null}|null
     */
    private function parse(array $json): ?array
    {
        $asn = $this->str($json['asn'] ?? null);

        return $asn === null ? null : [
            'asn' => strtoupper($asn),
            'as_name' => $this->str($json['as_name'] ?? null),
            'as_domain' => $this->str($json['as_domain'] ?? null),
            'country_code' => $this->str($json['country_code'] ?? null),
        ];
    }

    private function str(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
