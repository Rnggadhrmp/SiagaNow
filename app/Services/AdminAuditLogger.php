<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use RuntimeException;

class AdminAuditLogger
{
    public function record(Request $request, string $action, string $summary, ?Model $subject = null, array $metadata = [], bool $requirePersisted = false, ?int $actorId = null): void
    {
        $subjectKey = $subject?->getKey();
        $numericSubjectId = is_int($subjectKey)
            ? $subjectKey
            : (is_string($subjectKey) && ctype_digit($subjectKey) ? (int) $subjectKey : null);

        if ($subjectKey !== null && $numericSubjectId === null) {
            $metadata['subject_uuid'] = (string) $subjectKey;
        }

        $entry = AdminAuditLog::create([
            'actor_user_id' => $actorId ?? $request->user()?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $numericSubjectId,
            'summary' => $summary,
            // Store only explicitly supplied non-sensitive audit details. Never store raw form payloads.
            'metadata' => $metadata ?: null,
        ]);
        if ($requirePersisted && ! $entry->exists) {
            throw new RuntimeException('Required audit entry was not saved.');
        }
    }
}
