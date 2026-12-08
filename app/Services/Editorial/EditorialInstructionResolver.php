<?php

namespace App\Services\Editorial;

class EditorialInstructionResolver
{
    public const GENERAL_DEFAULTS = [
        'preferred_profile' => 'documentary',
        'cut_intensity' => 'balanced',
        'caption_style' => 'clean_professional',
        'graphics_style' => 'lower_third',
        'music_mood' => 'subtle_ambient',
        'color_preset' => 'natural',
        'aspect_ratio' => '16:9',
    ];

    public function __construct(protected EditorialPreferenceService $prefService) {}

    /**
     * Deterministic 4-tier precedence resolution:
     * Tier 4 (Session) > Tier 3 (Project) > Tier 2 (Permanent User) > Tier 1 (General Editorial Rules).
     */
    public function resolve(int $userId, array $projectInstructions = [], array $sessionInstructions = []): array
    {
        $userPrefs = $this->prefService->getForUser($userId) ?? [];

        $resolved = [];
        $provenance = [];

        foreach (self::GENERAL_DEFAULTS as $key => $defaultVal) {
            if (!empty($sessionInstructions[$key])) {
                $resolved[$key] = $sessionInstructions[$key];
                $provenance[$key] = 'session_instruction';
            } elseif (!empty($projectInstructions[$key])) {
                $resolved[$key] = $projectInstructions[$key];
                $provenance[$key] = 'project_instruction';
            } elseif (!empty($userPrefs[$key])) {
                $resolved[$key] = $userPrefs[$key];
                $provenance[$key] = 'saved_user_preference';
            } else {
                $resolved[$key] = $defaultVal;
                $provenance[$key] = 'general_editorial_rule';
            }
        }

        return [
            'resolved' => $resolved,
            'provenance' => $provenance,
        ];
    }
}
