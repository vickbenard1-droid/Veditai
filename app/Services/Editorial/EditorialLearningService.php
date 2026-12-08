<?php

namespace App\Services\Editorial;

use Illuminate\Support\Facades\DB;

class EditorialLearningService
{
    public const PATTERN_THRESHOLD_PROJECTS = 3;

    public function __construct(protected EditorialPreferenceService $prefService) {}

    /**
     * Record a manual project override. NEVER silently promotes to permanent user preference.
     */
    public function recordOverride(int $userId, int $projectId, string $key, string $value): void
    {
        if (!in_array($key, EditorialPreferenceService::ALLOWED_KEYS, true)) {
            return;
        }

        DB::table('editorial_feedback')->insert([
            'user_id' => $userId,
            'project_id' => $projectId,
            'preference_key' => $key,
            'preference_value' => $value,
            'event_type' => 'manual_override',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);
    }

    /**
     * Suggest permanent preferences only when a consistent pattern appears across >= 3 distinct projects.
     */
    public function detectSuggestions(int $userId): array
    {
        $rows = DB::table('editorial_feedback')
            ->where('user_id', $userId)
            ->where('event_type', 'manual_override')
            ->whereNotNull('project_id')
            ->select('preference_key', 'preference_value', DB::raw('COUNT(DISTINCT project_id) as project_count'))
            ->groupBy('preference_key', 'preference_value')
            ->havingRaw('COUNT(DISTINCT project_id) >= ?', [self::PATTERN_THRESHOLD_PROJECTS])
            ->get();

        $current = $this->prefService->getForUser($userId) ?? [];
        $suggestions = [];

        foreach ($rows as $r) {
            if (($current[$r->preference_key] ?? null) === $r->preference_value) {
                continue;
            }
            $suggestions[] = [
                'preference_key' => $r->preference_key,
                'suggested_value' => $r->preference_value,
                'project_count' => (int) $r->project_count,
                'requires_explicit_approval' => true,
            ];
        }

        return $suggestions;
    }

    /**
     * Explicitly accept a suggested preference and promote it to Tier 2.
     */
    public function acceptSuggestion(int $userId, string $key, string $value): array
    {
        DB::table('editorial_feedback')->insert([
            'user_id' => $userId,
            'project_id' => null,
            'preference_key' => $key,
            'preference_value' => $value,
            'event_type' => 'suggestion_accepted',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return $this->prefService->saveForUser($userId, [$key => $value], 'approved_suggestion', 0.90);
    }
}
