<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FloodAlertEvent;
use App\Services\FloodPushService;
use App\Services\ManualFloodSimulationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ManualFloodSimulationController extends Controller
{
    public function index(FloodPushService $push): View
    {
        return view('admin.flood-simulations.index', [
            'events' => FloodAlertEvent::where('source', 'admin_manual_simulation')->latest('created_at')->limit(30)->get(),
            'fcmStatus' => $push->configured() ? 'credentials_present_unverified' : 'not_configured',
        ]);
    }

    public function store(Request $request, ManualFloodSimulationService $simulation): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['normal', 'warning', 'danger'])],
            'idempotency_key' => ['required', 'uuid'],
            'location' => ['required', 'string', 'min:2', 'max:180'],
            'water_level_cm' => ['required', 'numeric', 'between:0,10000'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $event = $simulation->create($data, $request->user());

        $message = $event->wasRecentlyCreated
            ? 'Skenario tersimpan. Status pengiriman dapat dilihat di riwayat.'
            : 'Permintaan sudah diproses. Notifikasi tidak dikirim ulang.';

        return redirect()->route('admin.flood-simulations.index')->with('success', $message);
    }
}
