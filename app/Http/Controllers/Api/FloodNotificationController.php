<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FloodNotificationCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FloodNotificationController extends Controller
{
    public function index(Request $request, FloodNotificationCenter $center): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'cursor' => ['sometimes', 'required', 'string', 'max:256'],
        ]);
        $user = $request->user();
        $page = $center->pageFor($user, (int) ($validated['per_page'] ?? 100), $validated['cursor'] ?? null);

        return response()->json($page + [
            'unread_count' => $center->unreadCount($user),
            'data_type' => 'database',
        ]);
    }

    public function markRead(Request $request, string $event, FloodNotificationCenter $center): JsonResponse
    {
        $floodEvent = $center->find($event);
        $center->markRead($request->user(), $floodEvent);

        return response()->json(['event_id' => $floodEvent->id, 'is_read' => true]);
    }
}
