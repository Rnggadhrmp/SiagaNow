<?php

namespace App\Services;

use App\Models\WeatherWarning;
use DateTimeImmutable;
use DomainException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class BmkgNowcast
{
    private const COVERAGE_FAILURES = [
        'rss_entry_unresolved',
        'cap_detail_failed',
        'cap_processing_failed',
        'cap_validity_invalid',
        'cap_geometry_unresolved',
        'detail_limit_exceeded',
        'refresh_budget_exceeded',
    ];

    public function __construct(private readonly BmkgNowcastBudget $budget) {}

    public function refresh(BmkgNowcastSnapshot $store): string
    {
        try {
            return $store->withRefreshLock(function () use ($store) {
                try {
                    $this->budget->start();
                    $snapshot = $this->retrieve();
                } catch (HttpClientException|DomainException $exception) {
                    $transport = $exception instanceof HttpClientException;
                    $reason = $transport ? 'feed_retrieval_failed' : 'feed_structure_invalid';
                    Log::warning('Gagal mengambil peringatan BMKG', [
                        'stage' => $transport ? 'feed_fetch' : 'feed_parse', 'reason' => $reason,
                    ] + $this->upstreamHttpContext($exception));

                    // Preserve the previous retrieval and its original freshness window.
                    $previous = $this->previousSnapshot($store);
                    if (!isset($previous['fetched_at'])) {
                        $store->publish(['failure' => $reason]);
                    }

                    return 'failed';
                }

                if ($snapshot === null) {
                    Log::warning('Anggaran refresh BMKG habis', [
                        'stage' => 'feed_parse', 'reason' => 'refresh_budget_exceeded',
                    ]);

                    return 'failed';
                }

                $previous = $this->previousSnapshot($store);
                $fetchedAt = $this->parseCapInstant($snapshot['fetched_at']);
                $previousAt = is_string($previous['fetched_at'] ?? null)
                    ? $this->parseCapInstant($previous['fetched_at']) : null;

                if ($fetchedAt === null || $fetchedAt->isFuture()
                    || $fetchedAt->copy()->addSeconds(BmkgNowcastBudget::FRESHNESS_SECONDS)->lessThanOrEqualTo(now())
                    || ($previousAt !== null && $previousAt->greaterThan($fetchedAt))) {
                    Log::warning('Snapshot BMKG tidak diterbitkan', [
                        'stage' => 'snapshot_publish', 'reason' => 'refresh_snapshot_outdated',
                    ]);

                    return 'failed';
                }

                $store->publish($snapshot);

                return $snapshot['failures'] ? 'partial' : 'complete';
            });
        } catch (\Throwable) {
            Log::warning('Gagal menyimpan snapshot BMKG', [
                'stage' => 'snapshot_publish', 'reason' => 'refresh_unavailable',
            ]);

            return 'failed';
        }
    }

    private function previousSnapshot(BmkgNowcastSnapshot $store): ?array
    {
        try {
            return $store->read();
        } catch (UnexpectedValueException) {
            return null;
        }
    }

    private function retrieve(): ?array
    {
        $timeout = $this->budget->timeout(12);
        if ($timeout === 0) {
            return null;
        }

        $response = BmkgNowcastDestination::get(BmkgNowcastDestination::FEED_URL, $timeout);

        try {
            $feed = $this->parseXml($response->body());
            [$items, $misplacedItems] = $this->rssItems($feed);
        } catch (\RuntimeException $e) {
            throw new DomainException('Invalid BMKG RSS feed.', previous: $e);
        }
        $candidates = [];
        $maxItems = 30;
        $failures = array_fill_keys(self::COVERAGE_FAILURES, 0);
        $failures['rss_entry_unresolved'] = $misplacedItems;
        $failures['detail_limit_exceeded'] = max(0, count($items) - $maxItems);
        $fetchedAt = now();

        $details = array_slice($items, 0, $maxItems);
        if (!$details && $this->budget->timeout(1) === 0) {
            return null;
        }
        foreach ($details as $index => $item) {
            $timeout = $this->budget->timeout(8, $fetchedAt);
            if ($timeout === 0) {
                $failures['refresh_budget_exceeded'] = count($details) - $index;
                break;
            }

            $title = $this->rssValue($item, 'title') ?: 'Peringatan dini cuaca';
            $links = $item->xpath('./link') ?: [];
            $link = trim((string) ($links[0] ?? ''));
            $description = $this->rssValue($item, 'description');
            $pubDate = $this->parseDate($this->rssValue($item, 'pubDate'));

            if (count($links) !== 1 || $links[0]->xpath('./*') || !BmkgNowcastDestination::allows($link)) {
                $failures['rss_entry_unresolved']++;
                continue;
            }

            $stage = 'cap_fetch';
            try {
                $timeout = $this->budget->timeout(8, $fetchedAt);
                if ($timeout === 0) {
                    $failures['refresh_budget_exceeded'] = count($details) - $index;
                    break;
                }
                $detailResponse = BmkgNowcastDestination::get($link, $timeout);
                $stage = 'cap_parse';
                $cap = $this->parseXml($detailResponse->body());
                if ($cap->getName() !== 'alert') {
                    throw new UnexpectedValueException('Unsupported BMKG CAP root.');
                }
                $stage = 'cap_process';

                $identifier = $this->xmlValue($cap, 'identifier') ?: hash('sha256', $link);
                [$groups, $invalidValidity, $unresolvedGeometry] = $this->capAreaGroups($cap);
                // Keep the existing scalar persistence policy separate from polygon matching.
                $persistable = !$invalidValidity && !$unresolvedGeometry && count($groups) === 1;
                $detailCandidates = [];
                foreach ($groups as $group) {
                    $geometry = [];
                    foreach ($group['polygons'] as $polygon) {
                        $points = $this->polygonPoints($polygon);
                        if ($points === null) {
                            $unresolvedGeometry = true;
                            continue;
                        }
                        $geometry[] = $points;
                    }

                    if ($geometry) {
                        $detailCandidates[] = [
                            'id' => $identifier,
                            'title' => $title,
                            'description' => $description,
                            'area' => $group['area_description'],
                            'published_at' => $pubDate?->toIso8601String(),
                            'effective_at' => $group['effective_at']->toIso8601String(),
                            'expires_at' => $group['expires_at']->toIso8601String(),
                            'detail_url' => $link,
                            'category' => $group['category'],
                            'geometry' => $geometry,
                        ];
                    }
                }
                if ($this->budget->timeout(1, $fetchedAt) === 0) {
                    $failures['refresh_budget_exceeded'] = count($details) - $index;
                    break;
                }
                $failures['cap_validity_invalid'] += $invalidValidity;

                // One stored row has room for a single area and validity window.
                if ($persistable) {
                    $group = $groups[0];
                    WeatherWarning::updateOrCreate(['external_id' => $identifier], array_replace($group, [
                        'effective_at' => $group['effective_at']->copy()->utc(),
                        'expires_at' => $group['expires_at']->copy()->utc(),
                        'title' => $title,
                        'description' => $description,
                        'detail_url' => $link,
                        'published_at' => $pubDate,
                        'source' => 'BMKG',
                        'last_fetched_at' => $fetchedAt,
                    ]));
                }

                array_push($candidates, ...$detailCandidates);
                if ($unresolvedGeometry) {
                    $failures['cap_geometry_unresolved']++;
                }
            } catch (\Throwable $e) {
                if ($this->budget->timeout(1, $fetchedAt) === 0) {
                    $failures['refresh_budget_exceeded'] = count($details) - $index;
                    break;
                }
                $reason = $stage === 'cap_process' ? 'cap_processing_failed' : 'cap_detail_failed';
                $failures[$reason]++;
                Log::notice('Detail CAP BMKG tidak dapat diperiksa', [
                    'stage' => $stage, 'reason' => $reason,
                ] + $this->upstreamHttpContext($e));
            }
        }

        return [
            'fetched_at' => $fetchedAt->toIso8601String(),
            'candidates' => array_values($candidates),
            'failures' => array_filter($failures),
        ];
    }

    public function evaluate(?array $snapshot, Carbon $checkedAt, float $lat, float $lng): array
    {
        $metadata = $this->snapshotMetadata($snapshot, $checkedAt);
        $coverage = ['completeness' => $metadata['completeness'], 'failures' => $metadata['failures']];
        if ($metadata['freshness'] !== 'fresh') {
            return $coverage;
        }
        $matches = $this->matchingCandidates($snapshot['candidates'], $checkedAt, $lat, $lng);
        $failures = $coverage['failures'];

        if ($matches) {
            $message = 'Poligon peringatan BMKG yang masih berlaku mencakup titik lokasi yang dipilih.';
            if ($failures) {
                $message .= ' Sebagian data peringatan belum dapat diperiksa.';
            }

            return ['status' => 'warning_found', 'message' => $message, 'warnings' => array_values($matches)] + $coverage;
        }

        if ($failures) {
            return ['status' => 'unknown', 'message' => 'Sebagian detail peringatan belum dapat diperiksa; status lokasi belum bisa dipastikan.', 'warnings' => []] + $coverage;
        }

        return ['status' => 'no_warning_found', 'message' => 'Tidak ditemukan poligon peringatan BMKG yang masih berlaku dan mencakup titik ini. Ini bukan jaminan lokasi aman.', 'warnings' => []] + $coverage;
    }

    /** Inspect coverage without requesting a point lookup or exposing snapshot contents. */
    public function snapshotStatus(?array $snapshot, Carbon $checkedAt): array
    {
        $metadata = $this->snapshotMetadata($snapshot, $checkedAt);
        if ($metadata['freshness'] === 'fresh') {
            $this->matchingCandidates($snapshot['candidates'], $checkedAt);
        }
        unset($metadata['failures']);

        return $metadata;
    }

    private function snapshotMetadata(?array $snapshot, Carbon $checkedAt): array
    {
        $unknown = ['freshness' => 'unknown', 'fetched_at' => null];
        if ($snapshot === null) {
            return $this->unavailable('evaluation_unavailable') + $unknown;
        }

        if (isset($snapshot['failure'])) {
            if (count($snapshot) !== 1 || !in_array($snapshot['failure'], ['feed_retrieval_failed', 'feed_structure_invalid'], true)) {
                throw new UnexpectedValueException('Invalid BMKG failure marker.');
            }

            return $this->unavailable($snapshot['failure']) + $unknown;
        }

        if (count($snapshot) !== 3 || !is_string($snapshot['fetched_at'] ?? null)
            || !is_array($snapshot['failures'] ?? null) || !is_array($snapshot['candidates'] ?? null)
            || !array_is_list($snapshot['candidates'])) {
            throw new UnexpectedValueException('Invalid BMKG cache snapshot.');
        }
        $fetchedAt = $this->parseCapInstant($snapshot['fetched_at']);
        if ($fetchedAt === null || $fetchedAt->greaterThan($checkedAt)) {
            throw new UnexpectedValueException('Invalid BMKG cache retrieval time.');
        }

        if ($checkedAt->greaterThanOrEqualTo($fetchedAt->copy()->addSeconds(BmkgNowcastBudget::FRESHNESS_SECONDS))) {
            return $this->unavailable('evaluation_unavailable') + ['freshness' => 'stale', 'fetched_at' => $fetchedAt];
        }

        $failures = [];
        foreach ($snapshot['failures'] as $code => $count) {
            if (!in_array($code, self::COVERAGE_FAILURES, true) || !is_int($count) || $count < 1) {
                throw new UnexpectedValueException('Invalid BMKG cache failure metadata.');
            }
            $failures[] = ['code' => $code, 'count' => $count];
        }
        return [
            'completeness' => $failures ? 'partial' : 'complete',
            'failures' => $failures,
            'freshness' => 'fresh',
            'fetched_at' => $fetchedAt,
        ];
    }

    private function matchingCandidates(array $candidates, Carbon $checkedAt, ?float $lat = null, ?float $lng = null): array
    {
        $matches = [];
        foreach ($candidates as $candidate) {
            if (!is_array($candidate) || count($candidate) !== 10) {
                throw new UnexpectedValueException('Invalid BMKG cache candidate.');
            }
            foreach (['id', 'title', 'description', 'detail_url', 'effective_at', 'expires_at'] as $field) {
                if (!is_string($candidate[$field] ?? null)) {
                    throw new UnexpectedValueException('Invalid BMKG cache candidate field.');
                }
            }
            foreach (['area', 'published_at', 'category'] as $field) {
                if (!array_key_exists($field, $candidate) || ($candidate[$field] !== null && !is_string($candidate[$field]))) {
                    throw new UnexpectedValueException('Invalid BMKG cache candidate field.');
                }
            }
            $effective = $this->parseCapInstant($candidate['effective_at']);
            $expires = $this->parseCapInstant($candidate['expires_at']);
            if ($effective === null || $expires === null || $effective->greaterThan($expires)) {
                throw new UnexpectedValueException('Invalid BMKG cache candidate interval.');
            }
            if (!BmkgNowcastDestination::allows($candidate['detail_url']) || !is_array($candidate['geometry'] ?? null)
                || !array_is_list($candidate['geometry']) || !$candidate['geometry']) {
                throw new UnexpectedValueException('Invalid BMKG cache candidate coverage.');
            }

            $matchesPoint = false;
            foreach ($candidate['geometry'] as $points) {
                if (!is_array($points) || !array_is_list($points) || count($points) < 3) {
                    throw new UnexpectedValueException('Invalid BMKG cache polygon.');
                }
                foreach ($points as $point) {
                    if (!is_array($point) || count($point) !== 2 || !array_is_list($point)
                        || !$this->validPoint($point[0], $point[1])) {
                        throw new UnexpectedValueException('Invalid BMKG cache coordinate.');
                    }
                }
                if ($lat !== null && $lng !== null) {
                    $matchesPoint = $this->pointInPolygon($points, $lat, $lng) || $matchesPoint;
                }
            }

            if ($matchesPoint && $effective->lessThanOrEqualTo($checkedAt) && $expires->greaterThanOrEqualTo($checkedAt)) {
                unset($candidate['geometry'], $candidate['category']);
                $matches[serialize($candidate)] = $candidate;
            }
        }

        return $matches;
    }

    private function unavailable(string $reason): array
    {
        return ['completeness' => 'unavailable', 'failures' => [['code' => $reason, 'count' => null]]];
    }

    private function rssItems(\SimpleXMLElement $feed): array
    {
        if (!$feed->xpath('self::rss') || (isset($feed['version']) && (string) $feed['version'] !== '2.0')) {
            throw new UnexpectedValueException('Unsupported BMKG RSS root.');
        }

        // Unprefixed XPath names select RSS elements without a namespace.
        $channels = $feed->xpath('./channel') ?: [];
        $nativeChannels = $feed->xpath('.//channel[not(ancestor::*[namespace-uri() != ""])]') ?: [];
        if (count($channels) !== 1 || count($nativeChannels) !== 1) {
            throw new UnexpectedValueException('Missing or ambiguous BMKG RSS channel.');
        }

        $items = $channels[0]->xpath('./item') ?: [];
        // Count misplaced core items only to mark incomplete coverage.
        $nativeItems = $feed->xpath('.//item[not(ancestor::*[namespace-uri() != ""])]') ?: [];

        return [$items, count($nativeItems) - count($items)];
    }

    private function rssValue(\SimpleXMLElement $item, string $name): string
    {
        return trim((string) (($item->xpath('./'.$name) ?: [])[0] ?? ''));
    }

    private function parseXml(string $xmlText): \SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($xmlText, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                throw new \RuntimeException('Respons sumber bukan XML yang valid.');
            }
            return $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function xmlValue(\SimpleXMLElement $node, string $name): string
    {
        $found = $this->xmlChildren($node, $name);
        return isset($found[0]) ? trim((string) $found[0]) : '';
    }

    private function xmlChildren(\SimpleXMLElement $node, string $name): array
    {
        return $node->xpath('./*[local-name()="' . $name . '"]') ?: [];
    }

    private function capAreaGroups(\SimpleXMLElement $alert): array
    {
        $infos = $this->xmlChildren($alert, 'info');
        $unresolvedGeometry = !$infos || (bool) $this->xmlChildren($alert, 'polygon');
        $invalidValidity = 0;
        $groups = [];

        foreach ($infos as $info) {
            try {
                $effective = $this->capTimestamp($info, 'effective');
                $expires = $this->capTimestamp($info, 'expires');
                if ($effective->greaterThan($expires)) {
                    throw new UnexpectedValueException('Inverted CAP validity interval.');
                }
            } catch (UnexpectedValueException) {
                $invalidValidity++;
                Log::notice('Masa berlaku info CAP BMKG tidak dapat diverifikasi', [
                    'stage' => 'cap_validity', 'reason' => 'cap_validity_invalid',
                ]);
                continue;
            }

            $metadata = [
                'category' => $this->xmlValue($info, 'category') ?: null,
                'effective_at' => $effective,
                'expires_at' => $expires,
            ];
            $areas = $this->xmlChildren($info, 'area');
            if (!$areas || $this->xmlChildren($info, 'polygon')) {
                $unresolvedGeometry = true;
            }

            foreach ($areas as $area) {
                $polygons = array_map(
                    fn (\SimpleXMLElement $node) => trim((string) $node),
                    $this->xmlChildren($area, 'polygon')
                );
                if (!$polygons || in_array('', $polygons, true) || $this->xmlChildren($area, 'circle')) {
                    $unresolvedGeometry = true;
                }

                $groups[] = $metadata + [
                    'area_description' => $this->xmlValue($area, 'areaDesc') ?: null,
                    'polygons' => array_values(array_filter($polygons, fn (string $polygon) => $polygon !== '')),
                ];
            }
        }

        return [$groups, $invalidValidity, $unresolvedGeometry];
    }

    private function upstreamHttpContext(\Throwable $exception): array
    {
        if (!$exception instanceof RequestException) {
            return [];
        }

        $status = $exception->response->status();

        return $status >= 400 && $status <= 599 ? ['http_status' => $status] : [];
    }

    private function capTimestamp(\SimpleXMLElement $info, string $field): Carbon
    {
        $elements = $this->xmlChildren($info, $field);
        $value = isset($elements[0]) ? trim((string) $elements[0]) : '';
        if (count($elements) > 1) {
            throw new UnexpectedValueException("Repeated CAP {$field} timestamp.");
        }
        if ($value === '') {
            throw new UnexpectedValueException("Missing CAP {$field} timestamp.");
        }

        return $this->parseCapInstant($value) ?? throw new UnexpectedValueException("Malformed CAP {$field} timestamp.");
    }

    private function parseCapInstant(string $value): ?Carbon
    {
        $profile = '/\A(?!0000)\d{4}-\d{2}-\d{2}T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))\z/';
        if (!preg_match($profile, $value) || str_ends_with($value, '-00:00')) {
            return null;
        }

        $timestamp = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $value);
        if ($timestamp === false || DateTimeImmutable::getLastErrors() !== false) {
            return null;
        }

        return Carbon::instance($timestamp);
    }

    private function parseDate(string $value): ?Carbon
    {
        if (trim($value) === '') {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** CAP polygons use "latitude,longitude latitude,longitude ...". */
    private function polygonPoints(string $polygon): ?array
    {
        $points = [];
        $pairs = preg_split('/\s+/', trim($polygon), -1, PREG_SPLIT_NO_EMPTY);
        if (!$pairs) {
            return null;
        }

        foreach ($pairs as $pair) {
            $coords = explode(',', trim($pair));
            if (count($coords) !== 2 || !is_numeric($coords[0]) || !is_numeric($coords[1])) {
                return null;
            }

            $pointLat = (float) $coords[0];
            $pointLng = (float) $coords[1];
            if (!$this->validPoint($pointLat, $pointLng)) {
                return null;
            }

            $points[] = [$pointLat, $pointLng];
        }

        return count($points) >= 3 ? $points : null;
    }

    private function validPoint(mixed $lat, mixed $lng): bool
    {
        return (is_float($lat) || is_int($lat)) && (is_float($lng) || is_int($lng))
            && $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }

    private function pointInPolygon(array $points, float $lat, float $lng): bool
    {
        $count = count($points);
        $inside = false;
        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$yi, $xi] = $points[$i];
            [$yj, $xj] = $points[$j];
            $crosses = (($yi > $lat) !== ($yj > $lat))
                && ($lng < (($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1.0)) + $xi);
            if ($crosses) {
                $inside = !$inside;
            }
        }
        return $inside;
    }
}
