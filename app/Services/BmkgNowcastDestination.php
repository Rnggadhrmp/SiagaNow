<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

final class BmkgNowcastDestination
{
    private const HOST = 'www.bmkg.go.id';

    public const FEED_URL = 'https://'.self::HOST.'/alerts/nowcast/id';

    public static function allows(string $url): bool
    {
        $authority = '~\Ahttps://'.preg_quote(self::HOST, '~').'(?::443)?(?=[/?]|\z)~i';

        return preg_match($authority, $url) === 1
            && !str_contains($url, '\\')
            && preg_match('/[\x00-\x20\x7f#]|%(?![a-f0-9]{2})/i', $url) === 0
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    public static function get(string $url, int $timeout): Response
    {
        if (!self::allows($url)) {
            throw new InvalidArgumentException('BMKG nowcast destination is not approved.');
        }

        $response = Http::timeout($timeout)
            ->withHeaders(['User-Agent' => 'SiagaNow/1.0'])
            ->withoutRedirecting()
            ->withOptions(['verify' => true])
            ->get($url);

        if (!$response->successful()) {
            throw new RequestException($response);
        }

        return $response;
    }
}
