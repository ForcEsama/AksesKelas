<?php

return [
    'disk' => 'local',
    'max_file_size_kb' => 51200,
    'formats' => [
        'pdf' => [
            'extensions' => ['pdf'],
            'mime_types' => ['application/pdf'],
        ],
        'image' => [
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
        ],
        'video' => [
            'extensions' => ['mp4', 'webm'],
            'mime_types' => ['video/mp4', 'video/webm'],
        ],
    ],
];
