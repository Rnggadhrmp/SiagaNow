<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HazardZone;
use App\Services\AdminAuditLogger;
use App\Services\VerificationRevision;
use App\Services\HazardGeometryValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HazardZoneController extends Controller
{
    public function __construct(private readonly VerificationRevision $revisions) {}

    public function index(): View
    {
        return view('admin.zones.index', ['zones' => HazardZone::query()->latest()->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.zones.form', ['zone' => new HazardZone]);
    }

    public function store(Request $request, AdminAuditLogger $audit, HazardGeometryValidator $geometry): RedirectResponse
    {
        $data = $this->validated($request, $geometry);
        $zone = HazardZone::create($data + ['verified_at' => null, 'verified_by' => null]);
        $audit->record($request, 'zone.created', 'Draf zona informasi dibuat dan belum ditampilkan ke publik.', $zone);

        return redirect()->route('admin.zones.edit', $zone)->with('success', 'Zona disimpan sebagai belum terverifikasi.');
    }

    public function edit(Request $request, HazardZone $zone): View
    {
        $reviewRevision = $this->revisions->reviewFingerprint($zone, $request->old());

        return view('admin.zones.form', compact('zone', 'reviewRevision'));
    }

    public function update(Request $request, HazardZone $zone, AdminAuditLogger $audit, HazardGeometryValidator $geometry): RedirectResponse
    {
        $data = $this->validated($request, $geometry);
        $this->revisions->update($request, $zone, $data, $audit, 'zone.updated', 'Informasi zona diperbarui.');

        return back()->with('success', 'Informasi zona diperbarui.');
    }

    public function verify(Request $request, HazardZone $zone, AdminAuditLogger $audit, HazardGeometryValidator $geometry): RedirectResponse
    {
        $data = $request->validate(['verified' => ['required', 'boolean'], 'revision' => VerificationRevision::INPUT_RULES]);
        $this->revisions->withLocked($zone, function (HazardZone $current) use ($request, $data, $audit, $geometry): void {
            $this->revisions->requireCurrent($current, $data['revision']);
            if ($data['verified']) {
                if (! $this->revisions->validSource($current->source, $current->source_url)) {
                    throw ValidationException::withMessages(['verified' => 'Cantumkan nama sumber dan URL rujukan yang valid sebelum verifikasi.']);
                }
                $rawGeometry = $current->getRawOriginal('area_geojson');
                if (! is_string($rawGeometry)) {
                    throw ValidationException::withMessages(['area_geojson' => 'Cantumkan geometri yang valid sebelum verifikasi.']);
                }
                $geometry->validate($rawGeometry);
            }
            $this->revisions->setVerification($current, (bool) $data['verified'], $request->user()->id);
            $audit->record($request, $data['verified'] ? 'zone.verified' : 'zone.unverified',
                $data['verified'] ? 'Zona diverifikasi petugas.' : 'Verifikasi zona dicabut.', $current, requirePersisted: true);
        });

        return back()->with('success', $data['verified'] ? 'Zona kini dapat digunakan sebagai informasi terverifikasi.' : 'Zona tidak lagi ditampilkan sebagai terverifikasi.');
    }

    private function validated(Request $request, HazardGeometryValidator $geometry): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'hazard_type' => ['required', Rule::in(['Banjir', 'Tanah longsor', 'Lainnya'])],
            'severity' => ['nullable', Rule::in(['unknown', 'low', 'moderate', 'high', 'critical'])],
            'area_geojson' => ['required', 'string'],
            'source' => ['required', 'string', 'max:255'],
            'source_url' => ['required', 'url:http,https', 'max:2000'],
        ]);

        $data['area_geojson'] = $geometry->validate($data['area_geojson']);

        return $data;
    }
}
