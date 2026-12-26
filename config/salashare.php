<?php

return [
    'materials_disk' => env('SALASHARE_MATERIALS_DISK', env('FILESYSTEM_DISK', 'local')),
    'document_max_kb' => (int) env('SALASHARE_DOCUMENT_MAX_KB', 50 * 1024),
    'video_max_kb' => (int) env('SALASHARE_VIDEO_MAX_KB', 500 * 1024),
    'accel_redirect' => (bool) env('SALASHARE_ACCEL_REDIRECT', false),
    'video_downloads' => (bool) env('SALASHARE_VIDEO_DOWNLOADS', true),
    'ffprobe' => env('SALASHARE_FFPROBE', 'ffprobe'),
];
