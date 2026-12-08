<?php

return [
    'paystack_secret' => env('PAYSTACK_SECRET_KEY'),
    'paystack_callback_url' => env('PAYSTACK_CALLBACK_URL', 'https://example.com/thanks'),

    // The AI provider key lives ONLY on your server. Users never see it.
    'ai_key' => env('AI_API_KEY'),
    'ai_model' => env('AI_MODEL', 'claude-sonnet-5-5'),
    'ai_max_tokens' => 2000,

    'trial_credits' => (int) env('TRIAL_CREDITS', 3),
    'credits_per_edit' => (int) env('CREDITS_PER_EDIT', 3),
    'max_steps_per_job' => (int) env('MAX_STEPS_PER_JOB', 20),

    // Refunds for failed jobs
    'max_refunds_per_day' => (int) env('MAX_REFUNDS_PER_DAY', 3),
    'stale_job_minutes' => (int) env('STALE_JOB_MINUTES', 60), // app crashed? job is closed and refunded after this

    // Added in front of whatever the desktop app sends. Keep your secret sauce here.
    'base_prompt' => 'You are Vedit, a professional video editing agent. Be precise with timestamps and always verify results before finishing.',
];
