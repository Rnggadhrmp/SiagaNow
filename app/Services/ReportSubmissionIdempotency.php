<?php

namespace App\Services;

use App\Exceptions\ReportSubmissionKeyConflict;
use App\Models\DisasterReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ReportSubmissionIdempotency
{
    private const OPERATION = 'report.create';
    private const SCOPE_INDEX = 'uq_report_submission_owner_op_key';

    public function __construct(private readonly ReportSubmissionFingerprint $fingerprint) {}

    public function key(Request $request): ?string
    {
        $headers = $request->headers->all('Idempotency-Key');
        if ($headers === []) {
            return null;
        }
        if (count($headers) !== 1 || !preg_match(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/',
            $headers[0],
        )) {
            throw ValidationException::withMessages(['idempotency_key' => 'Idempotency-Key harus berupa satu UUID v4 huruf kecil.']);
        }

        return str_replace('-', '', $headers[0]);
    }

    public function prepare(int $owner, string $key, array &$data, CarbonImmutable $instant, array $files): array
    {
        $this->requireOutsideTransaction();
        $keyId = config('report_idempotency.active_key_id');
        if (!is_string($keyId)) {
            throw new RuntimeException('Active report fingerprint key is missing.');
        }
        $canonical = $this->fingerprint->canonical($data, $instant, $files);

        return [
            'owner' => $owner,
            'key' => $key,
            'key_id' => $keyId,
            'canonical' => $canonical,
            'hmac' => $this->fingerprint->hmac($canonical, $keyId, ReportSubmissionFingerprint::VERSION),
        ];
    }

    public function claim(array $submission): void
    {
        $binary = $this->binaryExpression();
        try {
            DB::insert(
                "insert into report_submission_keys (user_id, operation, key_uuid, fingerprint_version, fingerprint_key_id, payload_hmac, created_at)
                values (?, ?, {$binary}, ?, ?, {$binary}, ?)",
                [
                    $submission['owner'], self::OPERATION, $this->binaryBinding($submission['key']),
                    ReportSubmissionFingerprint::VERSION, $submission['key_id'],
                    $this->binaryBinding(bin2hex($submission['hmac'])), $this->utcClock(),
                ],
            );
        } catch (UniqueConstraintViolationException $exception) {
            if ($exception->index === self::SCOPE_INDEX || $exception->columns === ['user_id', 'operation', 'key_uuid']) {
                throw new ReportSubmissionKeyConflict();
            }

            throw $exception;
        }
    }

    public function associate(array $submission, DisasterReport $report): void
    {
        if ((int) $report->user_id !== $submission['owner'] || $this->scope($submission)->whereNull('report_id')->update([
            'report_id' => $report->id,
            'committed_at' => $this->utcClock(),
        ]) !== 1) {
            throw new RuntimeException('Report submission claim could not be associated.');
        }
    }

    public function replay(array $submission): JsonResponse
    {
        $this->requireOutsideTransaction();
        $claim = $this->scope($submission)->useWritePdo()->first();
        if ($claim === null || $claim->committed_at === null) {
            throw new RuntimeException('Committed report submission claim unavailable.');
        }
        $expected = $this->fingerprint->hmac($submission['canonical'], $claim->fingerprint_key_id, (int) $claim->fingerprint_version);
        if (!hash_equals($claim->payload_hmac, $expected)) {
            return response()->json([
                'message' => 'Kunci pengiriman ini sudah digunakan untuk isi laporan yang berbeda.',
                'code' => 'idempotency_conflict',
            ], 409);
        }
        if ($claim->report_id === null) {
            return response()->json([
                'message' => 'Laporan untuk kunci pengiriman ini sudah tidak tersedia.',
                'code' => 'idempotency_report_gone',
            ], 410);
        }

        $report = DisasterReport::query()->useWritePdo()->where('user_id', $submission['owner'])->findOrFail($claim->report_id);

        return response()->json([
            'message' => 'Laporan sudah tersimpan.',
            'submission_outcome' => 'committed',
            'idempotency_replayed' => true,
            'data' => [
                'id' => $report->id,
                'status' => $report->status,
                'created_at' => $report->created_at?->toIso8601String(),
                'status_url' => route('report.status'),
            ],
        ], 200);
    }

    private function scope(array $submission): Builder
    {
        return DB::table('report_submission_keys')->where('user_id', $submission['owner'])->where('operation', self::OPERATION)
            ->whereRaw('key_uuid = '.$this->binaryExpression(), [$this->binaryBinding($submission['key'])]);
    }

    private function binaryExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => 'CAST(? AS BLOB)',
            'mysql', 'mariadb' => 'UNHEX(?)',
            default => throw new RuntimeException('Unsupported report idempotency database driver.'),
        };
    }

    private function binaryBinding(string $hex): string
    {
        return DB::connection()->getDriverName() === 'sqlite' ? hex2bin($hex) : $hex;
    }

    private function requireOutsideTransaction(): void
    {
        if (DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
            throw new RuntimeException('Report submission requires a root write transaction.');
        }
    }

    private function utcClock(): string
    {
        return now('UTC')->format('Y-m-d H:i:s.u');
    }
}
