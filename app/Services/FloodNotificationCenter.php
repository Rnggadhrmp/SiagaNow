<?php

namespace App\Services;

use App\Models\FloodAlertEvent;
use App\Models\FloodAlertEventRead;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FloodNotificationCenter
{
    public function pageFor(User $user, int $perPage, ?string $encodedCursor): array
    {
        $page = $this->visibleEvents()
            ->select('flood_alert_events.*')
            ->selectRaw("COALESCE(observed_at, '1000-01-01 00:00:00') as notification_order_at")
            ->with('detection:id,is_simulation')
            ->withExists(['reads as is_read' => fn ($query) => $query->where('user_id', $user->id)])
            ->orderByDesc('notification_order_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage, cursor: $this->cursor($encodedCursor));
        $next = $page->nextCursor()?->encode();

        return [
            'data' => $page->getCollection()->map(fn (FloodAlertEvent $event) => $this->serialize($event)),
            'next_cursor' => $next,
            'previous_cursor' => $page->previousCursor()?->encode(),
            'has_more' => $next !== null,
        ];
    }

    public function webPaginateFor(User $user, int $perPage = 6): LengthAwarePaginator
    {
        return $this->visibleEvents()
            ->select('flood_alert_events.*')
            ->selectRaw("COALESCE(observed_at, '1000-01-01 00:00:00') as notification_order_at")
            ->with('detection:id,is_simulation')
            ->withExists(['reads as is_read' => fn ($query) => $query->where('user_id', $user->id)])
            ->orderByDesc('notification_order_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->through(fn (FloodAlertEvent $event) => $this->serialize($event));
    }

    public function cursor(?string $encoded): ?Cursor
    {
        if ($encoded === null) {
            return null;
        }

        $cursor = preg_match('/\A[A-Za-z0-9_-]{1,256}\z/', $encoded) ? Cursor::fromEncoded($encoded) : null;
        $values = $cursor?->toArray() ?? [];
        if ($cursor === null || $cursor->encode() !== $encoded || count($values) !== 3
            || !is_bool($values['_pointsToNextItems'] ?? null)
            || Validator::make($values, [
                'notification_order_at' => ['required', 'string', 'date_format:Y-m-d H:i:s'],
                'id' => ['required', 'string', 'uuid'],
            ])->fails()) {
            throw ValidationException::withMessages(['cursor' => 'Kursor halaman notifikasi tidak valid.']);
        }

        return $cursor;
    }

    private function visibleEvents(): Builder
    {
        return FloodAlertEvent::query()->where('source', FloodAlertEvent::RESIDENT_SOURCE);
    }

    public function find(string $eventId): FloodAlertEvent
    {
        return $this->visibleEvents()->findOrFail($eventId);
    }

    public function unreadCount(User $user): int
    {
        return $this->visibleEvents()
            ->whereDoesntHave('reads', fn ($query) => $query->where('user_id', $user->id))
            ->count();
    }

    public function markRead(User $user, FloodAlertEvent $event): void
    {
        FloodAlertEventRead::firstOrCreate(
            ['user_id' => $user->id, 'flood_alert_event_id' => $event->id],
            ['read_at' => now()],
        );
    }

    public function serialize(FloodAlertEvent $event): array
    {
        $simulationSource = FloodNotificationProvenance::simulationSource($event);
        $isSimulation = $simulationSource !== null;
        $fields = $isSimulation ? FloodNotificationProvenance::displayFields($event)
            : ['location' => $event->location, 'message' => $event->message];
        $title = 'Pemantauan banjir · '.$fields['location'];
        $details = $fields['message'] ?? ($event->water_level_cm === null
            ? 'Tinggi muka air belum tersedia.' : 'Tinggi muka air tercatat '.$event->water_level_cm.' cm.');

        return [
            'id' => $event->id,
            'event_id' => $event->id,
            'title' => $title,
            'body' => $details,
            'display_source' => $isSimulation
                ? 'Skenario SiagaNow · '.($event->source === FloodAlertEvent::RESIDENT_SOURCE ? 'Admin' : $simulationSource['push_label'])
                : 'Sumber belum terverifikasi',
            'status' => $event->status,
            'location' => $fields['location'],
            'water_level_cm' => $event->water_level_cm,
            'observed_at' => $event->observed_at?->toIso8601String(),
            'source' => $event->source,
            'source_label' => $simulationSource['label'] ?? 'UNKNOWN',
            'message' => $fields['message'],
            'is_simulation' => $isSimulation,
            'delivery_status' => $event->delivery_status,
            'is_read' => (bool) ($event->is_read ?? false),
        ];
    }
}
