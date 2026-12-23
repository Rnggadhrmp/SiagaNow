<?php

namespace App\Http\Controllers;

use App\Exceptions\ReportSubmissionKeyConflict;
use App\Models\DisasterReport;
use App\Services\ReportAnalysisPreparation;
use App\Services\ReportEvidenceStorage;
use App\Services\ReportEventTime;
use App\Services\ReportSubmissionIdempotency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class DisasterReportController extends Controller
{
    private const PUBLIC_FIELDS = [
        'id', 'title', 'latitude', 'longitude', 'occurred_at', 'event_type', 'injured', 'deceased', 'damage_level', 'description', 'status', 'created_at',
    ];

    private function ownedReport(Request $request, int $report): DisasterReport
    {
        return DisasterReport::query()->where('user_id', $request->user()->id)
            ->select(self::PUBLIC_FIELDS)->findOrFail($report);
    }

    public function apiDetail(Request $request, int $report): JsonResponse
    {
        return response()->json(['data' => $this->ownedReport($request, $report)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function detail(Request $request, int $report)
    {
        return response()->view('report-status', [
            'reports' => collect([$this->ownedReport($request, $report)]),
            'detail' => true,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $parameters = $request->validate([
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'cursor' => ['sometimes', 'required', 'string', 'max:256'],
        ]);
        $cursor = $this->historyCursor($parameters['cursor'] ?? null);
        $page = DisasterReport::query()
            ->where('user_id', $request->user()->id)
            ->select(self::PUBLIC_FIELDS)
            ->selectRaw("COALESCE(created_at, '1000-01-01 00:00:00') as report_order_at")
            ->orderByDesc('report_order_at')
            ->orderByDesc('id')
            ->cursorPaginate((int) ($parameters['per_page'] ?? 50), cursor: $cursor);
        $next = $page->nextCursor()?->encode();
        $previous = $page->previousCursor()?->encode();
        $reports = $page->getCollection();
        $data = $reports->map(function (DisasterReport $report) {
            unset($report->report_order_at);

            return $report;
        });

        return response()->json([
            'data' => $data,
            'message' => $reports->isEmpty() ? 'Belum ada laporan pada akun ini.' : 'Laporan akun berhasil dimuat.',
            'next_cursor' => $next,
            'previous_cursor' => $previous,
            'has_more' => $next !== null,
        ]);
    }

    private function historyCursor(?string $encoded): ?Cursor
    {
        if ($encoded === null) {
            return null;
        }

        $cursor = preg_match('/\A[A-Za-z0-9_-]{1,256}\z/', $encoded) ? Cursor::fromEncoded($encoded) : null;
        $values = $cursor?->toArray() ?? [];
        if ($cursor === null || $cursor->encode() !== $encoded || count($values) !== 3
            || !is_bool($values['_pointsToNextItems'] ?? null)
            || !is_int($values['id'] ?? null) || $values['id'] < 1
            || Validator::make($values, ['report_order_at' => ['required', 'string', 'date_format:Y-m-d H:i:s']])->fails()) {
            throw ValidationException::withMessages(['cursor' => 'Kursor riwayat laporan tidak valid.']);
        }

        return $cursor;
    }

    public function index(Request $request)
    {
        return view('report-status', ['reports' => DisasterReport::query()->where('user_id', $request->user()->id)->latest()->paginate(10)]);
    }

    public function store(
        Request $request,
        ReportEvidenceStorage $evidence,
        ReportAnalysisPreparation $preparation,
        ReportSubmissionIdempotency $idempotency,
    ): JsonResponse {
        $key = $idempotency->key($request);
        if ($request->routeIs('report.store') && $request->has('_report_account')) {
            // Only the browser form provides this context; ownership still comes from authentication.
            if ($request->input('_report_account') !== (string) $request->user()->getAuthIdentifier()) {
                return response()->json([
                    'message' => 'Akun formulir sudah berubah. Muat ulang halaman sebelum melanjutkan.',
                    'code' => 'report_account_changed',
                ], 409);
            }
            if ($key === null) {
                throw ValidationException::withMessages([
                    'idempotency_key' => 'Kunci pengiriman formulir diperlukan. Muat ulang halaman sebelum melanjutkan.',
                ]);
            }
        }
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:140'], 'latitude' => ['required', 'numeric', 'between:-90,90'], 'longitude' => ['required', 'numeric', 'between:-180,180'],
            'event_date' => ['required', 'date_format:Y-m-d'], 'event_time' => ['required', 'date_format:H:i'], 'event_type' => ['required', 'in:Banjir,Tanah longsor'],
            'event_utc_offset' => ['sometimes', 'required', 'string', 'regex:'.ReportEventTime::OFFSET_PATTERN, 'not_in:-00:00'],
            'event_timezone' => ['missing'],
            'injured' => ['nullable', 'integer', 'min:0', 'max:100000'], 'deceased' => ['nullable', 'integer', 'min:0', 'max:100000'], 'damage_level' => ['required', 'in:Rendah,Sedang,Tinggi'],
            'description' => ['required', 'string', 'max:3000'], 'evidence' => ['nullable', 'array', 'max:5'], 'evidence.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:10240'],
        ], ['evidence.max' => 'Maksimal 5 file bukti dapat dilampirkan.', 'evidence.*.max' => 'Ukuran setiap file bukti maksimal 10 MB.', 'evidence.*.mimes' => 'Format file bukti harus JPG, PNG, WEBP, MP4, atau WEBM.']);
        $occurredAt = ReportEventTime::toUtc($validated['event_date'], $validated['event_time'], $validated['event_utc_offset'] ?? null);
        $owner = $request->user()->id;
        $files = $request->file('evidence') ?? [];
        $submission = null;
        if ($key !== null) {
            try {
                $submission = $idempotency->prepare($owner, $key, $validated, $occurredAt, $files);
            } catch (ValidationException $exception) {
                throw $exception;
            } catch (Throwable) {
                Log::warning('Kunci pengiriman laporan belum dapat diproses', ['reason' => 'claim_preparation_unavailable']);

                return $this->unconfirmed();
            }
        }

        $phase = 'evidence_store';
        $report = null;
        $committed = false;
        $abandonedCommit = false;
        try {
            // Legacy uploads keep the existing storage-before-transaction lifecycle.
            $storedPaths = $submission === null ? $evidence->store($owner, $files) : [];
            $phase = $submission === null ? 'report_persist' : 'report_claim';
            DB::transaction(function () use ($owner, $validated, $occurredAt, $storedPaths, $files, $evidence, $idempotency, $submission, $preparation, &$report, &$phase, &$committed, &$abandonedCommit) {
                if ($submission !== null) {
                    $idempotency->claim($submission);
                    $phase = 'evidence_store';
                    $storedPaths = $evidence->store($owner, $files);
                    $phase = 'report_persist';
                }
                $report = DisasterReport::create([
                    'user_id' => $owner, 'title' => $validated['title'], 'latitude' => $validated['latitude'], 'longitude' => $validated['longitude'],
                    'occurred_at' => $occurredAt, 'event_type' => $validated['event_type'],
                    'injured' => $validated['injured'] ?? null, 'deceased' => $validated['deceased'] ?? null, 'damage_level' => $validated['damage_level'], 'description' => $validated['description'], 'evidence_paths' => $storedPaths ?: null, 'status' => 'submitted',
                ]);
                $report->aiAnalysis()->create(['status' => 'pending', 'verification_status' => 'pending']);

                if ($submission !== null) {
                    $idempotency->associate($submission, $report);
                }

                DB::afterCommit(function () use ($report, $storedPaths, $preparation, &$committed, &$abandonedCommit) {
                    if ($abandonedCommit) {
                        return;
                    }

                    $committed = true;
                    try {
                        $preparation->prepare($report, $storedPaths);
                    } catch (Throwable) {
                        Log::warning('Penyiapan analisis laporan tidak dapat diselesaikan', [
                            'stage' => 'post_commit_analysis', 'reason' => 'analysis_setup_failed',
                        ]);
                    }
                });
                $phase = 'report_commit';
            });
        } catch (ReportSubmissionKeyConflict) {
            try {
                return $idempotency->replay($submission);
            } catch (Throwable) {
                Log::warning('Pengulangan laporan belum dapat dipastikan', ['reason' => 'claim_replay_unavailable']);

                return $this->unconfirmed();
            }
        } catch (Throwable) {
            if ($committed) {
                Log::warning('Observer commit laporan gagal', [
                    'stage' => 'report_commit', 'reason' => 'committed_observer_failed',
                ]);
            } elseif ($phase === 'report_commit') {
                // A failed commit can leave a callback registered on the connection.
                $abandonedCommit = true;
                Log::warning('Hasil commit laporan belum terkonfirmasi', [
                    'stage' => 'report_commit', 'reason' => 'commit_boundary_failed',
                ]);
            } elseif ($phase === 'report_claim') {
                Log::warning('Kunci pengiriman laporan belum dapat dikonfirmasi', ['reason' => 'claim_unavailable']);

                return $this->unconfirmed();
            } else {
                $evidence->compensate();
                Log::warning('Penyimpanan laporan gagal', [
                    'stage' => $phase, 'reason' => 'submission_failed',
                ]);

                return response()->json(['message' => 'Laporan belum berhasil disimpan. Periksa koneksi lalu coba lagi.'], 500);
            }
        }

        if (!$committed) {
            return $this->unconfirmed();
        }

        $metadata = $submission === null ? [] : ['idempotency_replayed' => false];

        return response()->json([
            'message' => 'Laporan berhasil disimpan dan menunggu pemeriksaan petugas.',
            'submission_outcome' => 'committed',
            'data' => [
                'id' => $report->id,
                'status' => $report->status,
                'created_at' => $report->created_at?->toIso8601String(),
                'status_url' => route('report.status'),
            ],
        ] + $metadata, 201);
    }

    private function unconfirmed(): JsonResponse
    {
        return response()->json([
            'message' => 'Penyimpanan laporan belum dapat dikonfirmasi. Periksa riwayat laporan sebelum mengirim ulang.',
            'submission_outcome' => 'unconfirmed',
            'status_url' => route('report.status'),
        ], 503);
    }
}
