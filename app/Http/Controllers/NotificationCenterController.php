<?php

namespace App\Http\Controllers;

use App\Services\FloodNotificationCenter;
use App\Services\ReportInbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationCenterController extends Controller
{
    public const WEB_PER_PAGE = 6;

    public function index(Request $request, FloodNotificationCenter $center, ReportInbox $inbox): View
    {
        $personal = $request->query('category') === 'reports';
        $reports = $inbox->available() ? $inbox->owned($request->user()) : null;
        $reportsUnread = $reports ? (clone $reports)->whereNull('read_at')->count() : 0;
        $warningsUnread = $center->unreadCount($request->user());
        $unreadCount = $reportsUnread + $warningsUnread;
        $counts = compact('personal', 'reportsUnread', 'warningsUnread', 'unreadCount');
        if ($personal) {
            $paginator = $reports?->orderByDesc('id')->paginate(self::WEB_PER_PAGE)->withQueryString();
            return view('notifications.index', $counts + [
                'events' => $paginator?->getCollection() ?? collect(),
                'paginator' => $paginator,
                'currentPage' => $paginator?->currentPage(),
                'cursor' => null, 'nextCursor' => null, 'previousCursor' => null,
            ]);
        }
        $cursor = $this->requestedCursor($request);
        if ($cursor !== null) {
            $page = $center->pageFor($request->user(), 30, $cursor);

            return view('notifications.index', [
                'events' => $page['data'],
                'paginator' => null,
                'currentPage' => null,
                'cursor' => $cursor,
                'nextCursor' => $page['next_cursor'],
                'previousCursor' => $page['previous_cursor'],
                ...$counts,
            ]);
        }

        $paginator = $center->webPaginateFor($request->user(), self::WEB_PER_PAGE)->withQueryString();

        return view('notifications.index', [
            'events' => $paginator->getCollection(),
            'paginator' => $paginator,
            'currentPage' => $paginator->currentPage(),
            'cursor' => null,
            'nextCursor' => null,
            'previousCursor' => null,
            ...$counts,
        ]);
    }

    public function readReport(Request $request, int $notice, ReportInbox $inbox): RedirectResponse
    {
        $inbox->markRead($request->user(), $notice);

        return redirect()->route('notifications.index', [
            'category' => 'reports', 'page' => $this->requestedPage($request) ?? 1,
        ], 303);
    }

    public function show(Request $request, string $event, FloodNotificationCenter $center): View
    {
        $floodEvent = $center->find($event);
        $floodEvent->loadExists([
            'reads as is_read' => fn ($query) => $query->where('user_id', $request->user()->id),
        ]);

        return view('notifications.show', [
            'event' => $center->serialize($floodEvent),
            'cursor' => $this->requestedCursor($request, $center),
            'page' => $this->requestedPage($request),
        ]);
    }

    public function markRead(Request $request, string $event, FloodNotificationCenter $center): RedirectResponse
    {
        $floodEvent = $center->find($event);
        $cursor = $this->requestedCursor($request, $center);
        $page = $this->requestedPage($request);
        $center->markRead($request->user(), $floodEvent);

        $params = ['event' => $floodEvent->id];
        if ($cursor !== null) {
            $params['cursor'] = $cursor;
        } elseif ($page !== null && $page > 1) {
            $params['page'] = $page;
        }

        return redirect()->route('notifications.show', $params, 303);
    }

    private function requestedCursor(Request $request, ?FloodNotificationCenter $center = null): ?string
    {
        $validated = $request->validate(['cursor' => ['sometimes', 'required', 'string', 'max:256']]);
        $cursor = $validated['cursor'] ?? null;
        $center?->cursor($cursor);

        return $cursor;
    }

    private function requestedPage(Request $request): ?int
    {
        $raw = $request->query('page');
        if ($raw === null || $raw === '' || ! is_scalar($raw) || ! ctype_digit((string) $raw)) {
            return null;
        }

        $page = (int) $raw;

        return $page >= 1 ? $page : null;
    }
}
