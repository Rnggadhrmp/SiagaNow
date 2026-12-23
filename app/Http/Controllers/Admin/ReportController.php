<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\DisasterReport;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const STATUS_ACTIONS = [
        'submitted' => ['under_review'],
        'under_review' => ['verified', 'rejected'],
        'verified' => ['closed', 'under_review'],
        'rejected' => ['closed', 'under_review'],
        'closed' => ['under_review'],
    ];

    public function index(Request $request): View
    {
        $reports = DisasterReport::query()->with('user:id,name,email')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('event_type', $request->string('type')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.$request->string('q').'%')->orWhere('description', 'like', '%'.$request->string('q').'%')))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.reports.index', compact('reports'));
    }

    public function show(DisasterReport $report): View
    {
        return view('admin.reports.show', [
            'report' => $report->load('user:id,name,email', 'aiAnalysis'),
            'reportStatusRevision' => $this->statusRevision($report),
            'reportStatusActions' => self::STATUS_ACTIONS[$report->status] ?? [],
        ]);
    }

    public function updateStatus(Request $request, DisasterReport $report, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::STATUS_ACTIONS))],
            'status_revision' => ['sometimes', 'required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ]);
        $changed = DB::transaction(function () use ($request, $report, $audit, $data): bool {
            $current = $report->newQuery()->lockForUpdate()->findOrFail($report->getKey());
            $previous = $current->status;
            if ($previous === $data['status']) {
                return false;
            }

            if (isset($data['status_revision']) && ! hash_equals($this->statusRevision($current), $data['status_revision'])) {
                throw ValidationException::withMessages([
                    'status_revision' => 'Laporan telah berubah sejak halaman dibuka. Periksa status terbaru sebelum menyimpan.',
                ]);
            }

            if (! in_array($data['status'], self::STATUS_ACTIONS[$previous] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status ini tidak diizinkan.',
                ]);
            }

            $reason = $request->validate(['reason' => [
                $previous === 'submitted' ? 'nullable' : 'required',
                'string', 'max:2000', 'regex:/\S/u',
            ]])['reason'] ?? null;

            if (! $current->update(['status' => $data['status']])) {
                throw new RuntimeException('Report status could not be saved.');
            }
            $metadata = [
                'from' => $previous, 'to' => $current->status,
            ];
            if ($reason !== null) {
                $metadata['reason'] = $reason;
            }
            $audit->record($request, 'report.status_changed', 'Status laporan diubah oleh petugas.', $current, $metadata, requirePersisted: true);

            // Flood alerts are shared. These receipts belong only to the reporter.
            // Keep status changes available during a staged schema rollout.
            if (DB::getSchemaBuilder()->hasTable('report_status_notifications')) {
                DB::table('report_status_notifications')->insert([
                    'user_id' => $current->user_id,
                    'disaster_report_id' => $current->id,
                    'status' => $current->status,
                    'created_at' => now(),
                ]);
            }

            return true;
        });

        return back()->with('success', $changed ? 'Status laporan diperbarui.' : 'Status laporan tidak berubah.');
    }

    private function statusRevision(DisasterReport $report): string
    {
        // Include the audit sequence so same-second changes back to the earlier status still invalidate old forms.
        $lastChange = AdminAuditLog::query()->useWritePdo()
            ->where('subject_type', class_basename($report))
            ->where('subject_id', $report->getKey())
            ->where('action', 'report.status_changed')
            ->latest('id')->value('id');

        return hash('sha256', json_encode([
            $report->getKey(), $report->getRawOriginal('status'), $report->getRawOriginal('updated_at'), $lastChange,
        ], JSON_THROW_ON_ERROR));
    }

    public function updateAiVerification(Request $request, DisasterReport $report, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['verification_status' => ['required', Rule::in(['verified', 'rejected'])], 'verification_notes' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $report, $audit, $data): void {
            $current = $report->newQuery()->lockForUpdate()->findOrFail($report->getKey());
            $analysis = $current->aiAnalysis()->lockForUpdate()->first();
            abort_unless($analysis && $analysis->status === 'completed', 409, 'Hasil analisis belum tersedia untuk diverifikasi.');

            if (! $analysis->update([
                'verification_status' => $data['verification_status'],
                'verification_notes' => $data['verification_notes'] ?? null,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ])) {
                throw new RuntimeException('Report AI verification could not be saved.');
            }
            $audit->record($request, 'report.ai_verification_changed', 'Hasil analisis AI ditinjau admin.', $current, [
                'verification_status' => $data['verification_status'],
            ], requirePersisted: true);
        });

        return back()->with('success', 'Verifikasi analisis AI diperbarui. Status laporan resmi tidak berubah.');
    }

    public function evidencePreview(DisasterReport $report, int $index)
    {
        $paths = $report->evidence_paths ?? [];
        abort_unless(isset($paths[$index]) && is_string($paths[$index]), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($paths[$index]), 404);
        $mime = $disk->mimeType($paths[$index]);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($disk->path($paths[$index]), ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function evidence(DisasterReport $report, int $index): StreamedResponse
    {
        $paths = $report->evidence_paths ?? [];
        abort_unless(isset($paths[$index]) && is_string($paths[$index]), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($paths[$index]), 404);

        return $disk->download($paths[$index], basename($paths[$index]));
    }
}
