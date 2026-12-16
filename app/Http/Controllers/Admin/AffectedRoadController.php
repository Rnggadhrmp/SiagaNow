<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffectedRoad;
use App\Services\AdminAuditLogger;
use App\Services\VerificationRevision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;
use stdClass;

class AffectedRoadController extends Controller
{
    public function __construct(private readonly VerificationRevision $revisions) {}

    public function index(Request $request): View
    {
        $roads = AffectedRoad::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('area_description', 'like', '%'.$request->string('q').'%')))
            ->latest('observed_at')->paginate(15)->withQueryString();

        return view('admin.roads.index', compact('roads'));
    }

    public function create(): View
    {
        return view('admin.roads.form', ['road' => new AffectedRoad]);
    }

    public function store(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $data['route_geojson'] = $this->decodeGeoJson($data['route_geojson'] ?? null);
        $data['is_simulation'] = $request->boolean('is_simulation');
        $data['status'] = 'draft';
        $data['author_user_id'] = $request->user()->id;
        $road = AffectedRoad::create($data);
        $audit->record($request, 'road.created', 'Draf insiden ruas jalan dicatat.', $road);

        return redirect()->route('admin.roads.edit', $road)->with('success', 'Draf insiden jalan disimpan dan belum ditampilkan sebagai kondisi terverifikasi.');
    }

    public function edit(Request $request, AffectedRoad $road): View
    {
        $reviewRevision = $this->revisions->reviewFingerprint($road, $request->old());

        return view('admin.roads.form', compact('road', 'reviewRevision'));
    }

    public function update(Request $request, AffectedRoad $road, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $data['route_geojson'] = $this->decodeGeoJson($data['route_geojson'] ?? null);
        $data['is_simulation'] = $request->boolean('is_simulation');
        $this->revisions->update($request, $road, $data, $audit, 'road.updated', 'Informasi insiden jalan diperbarui.');

        return back()->with('success', 'Informasi jalan diperbarui.');
    }

    public function verify(Request $request, AffectedRoad $road, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['revision' => VerificationRevision::INPUT_RULES]);
        $this->revisions->withLocked($road, function (AffectedRoad $current) use ($request, $data, $audit): void {
            $this->revisions->requireCurrent($current, $data['revision']);
            if ($current->is_simulation || ! $this->revisions->validSource($current->source_name, $current->source_url)) {
                throw ValidationException::withMessages(['source_url' => 'Insiden jalan simulasi atau tanpa sumber tidak dapat diverifikasi.']);
            }
            $this->revisions->setVerification($current, true, $request->user()->id);
            $audit->record($request, 'road.verified', 'Sumber insiden jalan diverifikasi.', $current, requirePersisted: true);
        });

        return back()->with('success', 'Verifikasi sumber dicatat.');
    }

    public function updateStatus(Request $request, AffectedRoad $road, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['draft', 'active', 'closed'])]]);
        $this->revisions->withLocked($road, function (AffectedRoad $current) use ($request, $data, $audit): void {
            if ($data['status'] === 'active' && ($current->is_simulation || ! $current->verified_at || ! $current->source_url)) {
                throw ValidationException::withMessages(['status' => 'Status aktif memerlukan sumber yang diverifikasi. Data ini tidak menyatakan rute lain aman.']);
            }
            $previous = $current->status;
            $current->fill([
                'status' => $data['status'],
                'closed_at' => $data['status'] === 'closed' ? now() : null,
            ]);
            $this->revisions->save($current);
            $audit->record($request, 'road.status_changed', 'Status insiden jalan diubah.', $current,
                ['from' => $previous, 'to' => $current->status], requirePersisted: true);
        });

        return back()->with('success', 'Status insiden jalan diperbarui. Tidak ada klaim bahwa jalan lain aman.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'area_description' => ['required', 'string', 'max:3000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'route_geojson' => ['nullable', 'json'],
            'impact_level' => ['required', Rule::in(['unknown', 'low', 'moderate', 'high', 'critical'])],
            'source_name' => ['required', 'string', 'max:120'],
            'source_url' => ['required', 'url:http,https', 'max:2000'],
            'observed_at' => ['nullable', 'date'],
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

        throw ValidationException::withMessages(['route_geojson' => 'Geometri harus berupa objek atau array JSON yang valid.']);
    }
}
