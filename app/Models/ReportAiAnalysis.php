<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAiAnalysis extends Model
{
    // Reserved for pending/processing only. Failed rows always store a public-safe error code.
    public const CLAIM_PREFIX = 'ai-claim:';

    public static function reconcileInterrupted(): int
    {
        $cutoff = now()->subMinutes(10);
        $eligible = static::query()
            ->whereIn('status', ['pending', 'processing'])
            ->where('verification_status', 'pending')
            ->where('error_code', 'like', self::CLAIM_PREFIX.'%')
            ->where('started_at', '<', $cutoff);

        $interrupted = 0;
        foreach ((clone $eligible)->useWritePdo()->orderBy('id')->limit(100)->get(['id', 'error_code']) as $candidate) {
            $interrupted += (clone $eligible)->whereKey($candidate->id)->where('error_code', $candidate->error_code)
                ->update(['status' => 'failed', 'error_code' => 'analysis_worker_interrupted', 'analyzed_at' => now()]);
        }

        return $interrupted;
    }

    protected $fillable = ['disaster_report_id', 'status', 'model_name', 'model_version', 'detections', 'source_evidence_indices', 'error_code', 'started_at', 'analyzed_at', 'verification_status', 'verification_notes', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['detections' => 'array', 'source_evidence_indices' => 'array', 'started_at' => 'datetime', 'analyzed_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(DisasterReport::class, 'disaster_report_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
