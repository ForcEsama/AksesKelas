<?php

return [
    'ai' => [
        'enabled' => env('INCLUSIVE_STUDIO_AI_ENABLED', false),
        'endpoint' => env('INCLUSIVE_STUDIO_AI_ENDPOINT'),
        'api_key' => env('INCLUSIVE_STUDIO_AI_API_KEY'),
        'model' => env('INCLUSIVE_STUDIO_AI_MODEL'),
        'timeout' => (int) env('INCLUSIVE_STUDIO_AI_TIMEOUT', 45),
        'max_characters' => (int) env('INCLUSIVE_STUDIO_AI_MAX_CHARACTERS', 20000),
        'rpm' => (int) env('INCLUSIVE_STUDIO_AI_RPM', 5),
    ],
    'documents' => [
        'max_kb' => (int) env('INCLUSIVE_STUDIO_DOCUMENT_MAX_KB', 10240),
        'pdftotext' => env('PDFTOTEXT_BINARY', 'pdftotext'),
    ],
];
