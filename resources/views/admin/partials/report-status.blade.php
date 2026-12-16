<span @class([
    'status',
    'status-warn' => in_array($reportStatus, ['submitted', 'under_review'], true),
    'status-ok' => $reportStatus === 'verified',
    'status-danger' => $reportStatus === 'rejected',
])>{{ $reportStatus }}</span>
