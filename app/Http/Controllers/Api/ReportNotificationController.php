<?php

namespace App\Http\Controllers\Api;

use App\Services\ReportInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Cursor;
use Illuminate\Validation\ValidationException;

final class ReportNotificationController
{
    public function index(Request $request, ReportInbox $inbox): JsonResponse
    {
        abort_unless($inbox->available(), 503);
        $encoded = $request->validate(['cursor' => ['sometimes', 'required', 'string', 'max:256']])['cursor'] ?? null;
        $cursor = null;
        if ($encoded !== null) {
            $cursor = Cursor::fromEncoded($encoded);
            if (! $cursor || ! is_int($cursor->toArray()['id'] ?? null) || $cursor->encode() !== $encoded) {
                throw ValidationException::withMessages(['cursor' => 'Penanda halaman tidak valid.']);
            }
        }
        $query = $inbox->owned($request->user());
        $unread = (clone $query)->whereNull('read_at')->count();
        $page = $query->orderByDesc('id')->cursorPaginate(30, [
            'id', 'disaster_report_id', 'status', 'created_at', 'read_at',
        ], cursor: $cursor);

        // Query builder timestamps are raw UTC. Mobile must not infer local time.
        foreach ($page->items() as $row) {
            foreach (['created_at', 'read_at'] as $key) {
                if ($row->$key !== null) {
                    $row->$key = \Carbon\CarbonImmutable::parse($row->$key, 'UTC')->toISOString();
                }
            }
        }

        return response()->json([
            'data' => $page->items(),
            'unread_count' => $unread,
            'next_cursor' => $page->nextCursor()?->encode(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function markRead(Request $request, int $notice, ReportInbox $inbox): JsonResponse
    {
        $inbox->markRead($request->user(), $notice);

        return response()->json(['id' => $notice, 'is_read' => true]);
    }
}
