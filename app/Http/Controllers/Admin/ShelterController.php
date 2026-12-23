<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shelter;
use App\Services\AdminAuditLogger;
use App\Services\VerificationRevision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShelterController extends Controller
{
    public function __construct(private readonly VerificationRevision $revisions) {}

    public function index(Request $request): View
    {
        $shelters = Shelter::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($where) => $where->where('name', 'like', '%'.$request->string('q').'%')->orWhere('address', 'like', '%'.$request->string('q').'%')))
            ->when($request->input('verified') === 'yes', fn ($q) => $q->whereNotNull('verified_at'))
            ->when($request->input('verified') === 'no', fn ($q) => $q->whereNull('verified_at'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.shelters.index', compact('shelters'));
    }

    public function create(): View
    {
        return view('admin.shelters.form', ['shelter' => new Shelter]);
    }

    public function store(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        (new Shelter($data))->validateCapacity();
        $shelter = Shelter::create($data + ['verified_at' => null]);
        $audit->record($request, 'shelter.created', 'Data shelter ditambahkan sebagai belum terverifikasi.', $shelter);

        return redirect()->route('admin.shelters.edit', $shelter)->with('success', 'Shelter disimpan sebagai belum terverifikasi.');
    }

    public function edit(Request $request, Shelter $shelter): View
    {
        $reviewRevision = $this->revisions->reviewFingerprint($shelter, $request->old());

        return view('admin.shelters.form', compact('shelter', 'reviewRevision'));
    }

    public function update(Request $request, Shelter $shelter, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $this->revisions->update($request, $shelter, $data, $audit, 'shelter.updated', 'Data shelter diperbarui.');

        return back()->with('success', 'Data shelter diperbarui.');
    }

    public function verify(Request $request, Shelter $shelter, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['verified' => ['required', 'boolean'], 'revision' => VerificationRevision::INPUT_RULES]);
        $this->revisions->withLocked($shelter, function (Shelter $current) use ($request, $data, $audit): void {
            $this->revisions->requireCurrent($current, $data['revision']);
            if ($data['verified']) {
                $current->validateCapacity();
                if ($current->isSimulation()) {
                    throw ValidationException::withMessages(['verified' => 'Lokasi simulasi tidak dapat diverifikasi sebagai shelter.']);
                }
            }
            if ($data['verified'] && (blank($current->address)
                || ! $this->revisions->validSource($current->source, $current->source_url)
                || ! is_numeric($current->latitude) || abs((float) $current->latitude) > 90
                || ! is_numeric($current->longitude) || abs((float) $current->longitude) > 180)) {
                throw ValidationException::withMessages([
                    'verified' => 'Alamat, koordinat valid, nama sumber, dan URL sumber verifikasi wajib tersedia.',
                ]);
            }
            $this->revisions->setVerification($current, (bool) $data['verified'], $request->user()->id);
            $audit->record($request, $data['verified'] ? 'shelter.verified' : 'shelter.unverified',
                $data['verified'] ? 'Shelter diverifikasi petugas.' : 'Verifikasi shelter dicabut.', $current, requirePersisted: true);
        });

        return back()->with('success', $data['verified'] ? 'Shelter kini ditandai terverifikasi.' : 'Shelter tidak lagi ditampilkan sebagai shelter terverifikasi.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:5000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'occupied' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'facilities_present' => ['sometimes', 'accepted'],
            'facilities' => ['sometimes', 'array', 'list', 'max:'.count(Shelter::FACILITIES)],
            'facilities.*' => ['required', 'string', 'distinct', Rule::in(Shelter::FACILITIES)],
            'status' => ['required', Rule::in(['unknown', 'open', 'closed'])],
            'source' => ['required', 'string', 'max:255'],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'],
        ], [
            'occupied.*' => 'Jumlah penghuni harus berupa bilangan bulat dari nol hingga 10.000.000.',
            'facilities.*' => 'Pilih fasilitas yang tersedia dalam daftar.',
        ]);
        if (isset($data['facilities_present'])) {
            $data['facilities'] ??= [];
            unset($data['facilities_present']);
        }
        if (array_intersect(['occupied', 'facilities'], array_keys($data)) && ! Shelter::managementAvailable()) {
            throw ValidationException::withMessages(['occupied' => 'Pengelolaan penghuni dan fasilitas belum tersedia.']);
        }

        return $data;
    }
}
