<article class="sn-notice-item {{ $event->read_at ? 'is-read' : 'is-unread' }}">
    <div class="sn-op-actions flex-wrap">
        <span class="sn-notice-read-pill {{ $event->read_at ? 'is-read' : 'is-unread' }}">{{ $event->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
        <span class="edu-card-kicker">Laporan #{{ $event->disaster_report_id }} · {{ \Carbon\Carbon::parse($event->created_at, 'UTC')->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
    </div>
    <h3 class="sn-notice-item-title">{{ match ($event->status) {
        'under_review' => 'Laporan Anda sedang ditinjau.',
        'verified' => 'Laporan Anda telah diverifikasi.',
        'rejected' => 'Laporan Anda telah ditolak.',
        'closed' => 'Laporan Anda telah ditutup.',
        default => 'Status laporan Anda diperbarui.',
    } }}</h3>
    <div class="sn-op-actions flex-wrap">
        <a class="sn-notice-btn" href="{{ route('report.detail', ['report' => $event->disaster_report_id, 'page' => $currentPage]) }}">Lihat laporan</a>
        @unless($event->read_at)
            <form method="post" action="{{ route('notifications.report.read', ['notice' => $event->id, 'page' => $currentPage]) }}">
                @csrf
                <button type="submit" class="sn-notice-btn">Tandai dibaca</button>
            </form>
        @endunless
    </div>
</article>
