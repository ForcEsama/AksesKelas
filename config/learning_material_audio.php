<?php

$approvedContentFingerprints = [];
foreach (explode(',', (string) env('LEARNING_MATERIAL_AUDIO_EDGE_APPROVED_REVISIONS', '')) as $entry) {
    [$materialId, $fingerprint] = array_pad(explode(':', trim($entry), 2), 2, null);

    if (ctype_digit($materialId) && is_string($fingerprint) && preg_match('/^[a-f0-9]{64}$/i', $fingerprint)) {
        $approvedContentFingerprints[(int) $materialId] = strtolower($fingerprint);
    }
}

return [
    'edge' => [
        'enabled' => env('LEARNING_MATERIAL_AUDIO_EDGE_ENABLED', false),
        'allow_all_published' => env('LEARNING_MATERIAL_AUDIO_EDGE_ALLOW_ALL', false),
        'allowed_material_ids' => array_values(array_filter(array_map(
            'intval',
            explode(',', (string) env('LEARNING_MATERIAL_AUDIO_EDGE_ALLOWED_IDS', '')),
        ), static fn (int $id): bool => $id > 0)),
        'approved_content_fingerprints' => $approvedContentFingerprints,
        'timeout_seconds' => (int) env('LEARNING_MATERIAL_AUDIO_EDGE_TIMEOUT', 90),
        'max_input_characters' => (int) env('LEARNING_MATERIAL_AUDIO_MAX_CHARACTERS', 2600),
        'max_output_bytes' => (int) env('LEARNING_MATERIAL_AUDIO_MAX_BYTES', 10485760),
        'cache_directory' => 'tts',
        'python_binary' => env('LEARNING_MATERIAL_AUDIO_PYTHON_BINARY'),
        'voices' => [
            'female' => 'id-ID-GadisNeural',
            'male' => 'id-ID-ArdiNeural',
        ],
        'rate_limit_per_minute' => (int) env('LEARNING_MATERIAL_AUDIO_RATE_LIMIT', 10),
    ],
];
