<?php

namespace App\Services;

use App\Models\Scan;
use DomainException;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HeaderScanner
{
    public const HEADERS = [
        'Strict-Transport-Security',
        'Content-Security-Policy',
        'X-Frame-Options',
        'X-Content-Type-Options',
        'Referrer-Policy',
        'Permissions-Policy',
    ];

    private const MAX_REDIRECTS = 5;

    /**
     * Fetch the scan's URL and save the results, or the reason it failed.
     */
    public function scan(Scan $scan): void
    {
        try {
            $response = $this->fetch($scan->url);

            $scan->status_code = $response->status();
            $scan->headers = $this->readHeaders($response);
        } catch (DomainException $e) {
            $scan->error = $e->getMessage();
        } catch (HttpClientException|MalformedUriException) {
            $scan->error = 'The site could not be loaded. It may be offline, too slow, or have a certificate problem.';
        }

        $scan->save();
    }

    /**
     * Redirects are followed by hand so that every new address is checked first.
     */
    private function fetch(string $url): Response
    {
        $uri = new Uri($url);

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $ip = $this->publicIp($uri);

            $response = Http::connectTimeout(5)
                ->timeout(10)
                ->withoutRedirecting()
                // Connect to the IP we checked, so a second DNS lookup can't swap in an internal one
                ->withOptions(['curl' => [CURLOPT_CONNECT_TO => ["::{$ip}:"]]])
                ->get((string) $uri);

            if (! $response->redirect() || ! $response->hasHeader('Location')) {
                return $response;
            }

            $uri = UriResolver::resolve($uri, new Uri($response->header('Location')));
        }

        throw new DomainException('The site redirected too many times.');
    }

    /**
     * Find the site's IP address and refuse anything that isn't on the public internet.
     */
    private function publicIp(Uri $uri): string
    {
        // shortcut: IPv4 only, add AAAA lookups when IPv6-only sites must be scanned
        $ips = in_array($uri->getScheme(), ['http', 'https'], true)
            ? (gethostbynamel($uri->getHost()) ?: [])
            : [];

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                $ips = [];
            }
        }

        // One message for "missing" and "internal", so it never reveals which internal names exist
        return $ips[0] ?? throw new DomainException('This site could not be found on the public internet.');
    }

    /**
     * A missing header is null; a header sent without a value is an empty string.
     *
     * @return array<string, string|null>
     */
    private function readHeaders(Response $response): array
    {
        $headers = [];

        foreach (self::HEADERS as $name) {
            // mb_scrub because JSON can't store invalid UTF-8
            $headers[$name] = $response->hasHeader($name) ? mb_scrub($response->header($name)) : null;
        }

        return $headers;
    }
}
