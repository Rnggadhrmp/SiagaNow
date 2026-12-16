<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAlert;
use App\Services\AdminAuditLogger;
use App\Services\VerificationRevision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;
use stdClass;

class AlertController extends Controller
{
    public function __construct(private readonly VerificationRevision $revisions) {}

    public function index(Request $request): View
    {
        $evaluatedAt = now();
        $alerts = AdminAlert::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.alerts.index', compact('alerts', 'evaluatedAt'));
    }

    public function create(): View
    {
        return view('admin.alerts.form', ['alert' => new AdminAlert]);
    }

    public function store(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $data['area_geojson'] = $this->decodeGeoJson($data['area_geojson'] ?? null);
        $data['is_simulation'] = $request->boolean('is_simulation');
        $data['status'] = 'draft';
        $data['author_user_id'] = $request->user()->id;
        $alert = AdminAlert::create($data);
        $audit->record($request, 'alert.created', 'Draf informasi peringatan ditambahkan.', $alert);

        return redirect()->route('admin.alerts.edit', $alert)->with('success', 'Draf peringatan berhasil disimpan.');
    }

    public function edit(Request $request, AdminAlert $alert): View
    {
        $reviewRevision = $this->revisions->reviewFingerprint($alert, $request->old());

        return view('admin.alerts.form', ['alert' => $alert, 'reviewRevision' => $reviewRevision, 'evaluatedAt' => now()]);
    }

    public function update(Request $request, AdminAlert $alert, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $data['area_geojson'] = $this->decodeGeoJson($data['area_geojson'] ?? null);
        $data['is_simulation'] = $request->boolean('is_simulation');
        $this->revisions->update($request, $alert, $data, $audit, 'alert.updated', 'Informasi peringatan diperbarui.');

        return back()->with('success', 'Perubahan peringatan disimpan.');
    }

    public function verify(Request $request, AdminAlert $alert, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['revision' => VerificationRevision::INPUT_RULES]);
        $this->revisions->withLocked($alert, function (AdminAlert $current) use ($request, $data, $audit): void {
            $this->revisions->requireCurrent($current, $data['revision']);
            if ($current->is_simulation || ! $this->revisions->validSource($current->source_name, $current->source_url)) {
                throw ValidationException::withMessages(['source_url' => 'Informasi simulasi tidak dapat diverifikasi atau dipublikasikan sebagai peringatan aktual.']);
            }
            $this->revisions->setVerification($current, true, $request->user()->id);
            $audit->record($request, 'alert.verified', 'Sumber informasi peringatan diverifikasi oleh petugas.', $current, requirePersisted: true);
        });

        return back()->with('success', 'Verifikasi sumber dicatat. Aktifkan hanya bila informasi masih berlaku.');
    }

    public function updateStatus(Request $request, AdminAlert $alert, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['draft', 'active', 'closed'])]]);
        $this->revisions->withLocked($alert, function (AdminAlert $current) use ($request, $data, $audit): void {
            if ($data['status'] === 'active' && ($current->is_simulation || ! $current->verified_at || ! $current->source_url)) {
                throw ValidationException::withMessages(['status' => 'Peringatan hanya dapat diaktifkan setelah diverifikasi dari sumber yang dicantumkan.']);
            }
            $previous = $current->status;
            $current->fill([
                'status' => $data['status'],
            ]);
            $this->revisions->save($current);
            $audit->record($request, 'alert.status_changed', 'Status peringatan diubah.', $current,
                ['from' => $previous, 'to' => $current->status], requirePersisted: true);
        });

        return back()->with('success', 'Status peringatan diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'hazard_type' => ['required', Rule::in(['Banjir', 'Tanah longsor', 'Cuaca ekstrem', 'Lainnya'])],
            'risk_level' => ['required', Rule::in(['unknown', 'waspada', 'siaga', 'bahaya'])],
            'affected_area' => ['required', 'string', 'max:3000'],
            'description' => ['required', 'string', 'max:10000'],
            'area_geojson' => ['nullable', 'json'],
            'source_name' => ['required', 'string', 'max:120'],
            'source_url' => ['required', 'url:http,https', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
    }

    private function decodeGeoJson(?string $value): array|stdClass|null
    {
        try {
            $geometry = $value === null ? null : json_decode($value, false, 512, JSON_THROW_ON_ERROR);
            if ($geometry === null || is_array($geometry) || $geometry instanceof stdClass) {
                json_encode($geometry, JSON_THROW_ON_ERROR);

                return $geometry;
            }
        } catch (JsonException) {
            // Use the same field error for syntactically valid but unrepresentable JSON.
        }

        throw ValidationException::withMessages(['area_geojson' => 'Geometri harus berupa objek atau array JSON yang valid.']);
    }
}
