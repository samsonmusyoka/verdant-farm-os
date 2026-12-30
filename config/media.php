<?php
declare(strict_types=1);

/**
 * Logical background-video slots. DB rows in media_assets (and the
 * media_slot_* settings) override these defaults at runtime, so templates
 * never hard-code a video URL.
 *
 * Provenance for the shipped clips lives in database/seed.sql → media_assets.
 */
return [
    'slots' => [
        'hero' => [
            'label' => 'Landing hero',
            'description' => 'Full-screen landing page hero — aerial tractor in a green field.',
            'title' => 'Aerial tractor spraying a green farm field',
            'filename' => 'hero-tractor.mp4',
            'webm_filename' => 'hero-tractor.webm',
            'poster_filename' => 'hero-tractor.jpg',
            'provider' => 'pexels',
            'creator' => 'Jozef Papp',
            'source_url' => 'https://www.pexels.com/video/aerial-view-of-a-tractor-spraying-a-field-16648081/',
            'license' => 'Pexels License',
            'license_url' => 'https://www.pexels.com/license/',
            'width' => 1920,
            'height' => 1080,
            'duration_seconds' => 19.46,
        ],
        'auth' => [
            'label' => 'Authentication screens',
            'description' => 'Login, register and password-help screens — irrigation at golden hour.',
            'title' => 'Irrigation sprinkler watering a farm field',
            'filename' => 'auth-irrigation.mp4',
            'webm_filename' => 'auth-irrigation.webm',
            'poster_filename' => 'auth-irrigation.jpg',
            'provider' => 'pexels',
            'creator' => 'William Adams',
            'source_url' => 'https://www.pexels.com/video/an-irrigation-sprinkler-spraying-water-on-a-farm-field-13967547/',
            'license' => 'Pexels License',
            'license_url' => 'https://www.pexels.com/license/',
            'width' => 1920,
            'height' => 1080,
            'duration_seconds' => 25.29,
        ],
        'dashboard' => [
            'label' => 'App dashboard',
            'description' => 'Subtle, heavily darkened dashboard backdrop — cornfield at golden hour.',
            'title' => 'Cornfield under a golden-hour sky',
            'filename' => 'dashboard-field.mp4',
            'webm_filename' => 'dashboard-field.webm',
            'poster_filename' => 'dashboard-field.jpg',
            'provider' => 'pexels',
            'creator' => 'Matthias Groeneveld',
            'source_url' => 'https://www.pexels.com/video/drone-footage-of-rural-field-13742207/',
            'license' => 'Pexels License',
            'license_url' => 'https://www.pexels.com/license/',
            'width' => 1920,
            'height' => 1080,
            'duration_seconds' => 25.38,
        ],
    ],
    'paths' => [
        'video' => '/assets/video',
        'posters' => '/assets/posters',
    ],
    'design' => [
        // Target ceilings from the media brief (bytes).
        'max_video_bytes' => 8 * 1024 * 1024,
        'max_poster_bytes' => 300 * 1024,
        'width' => 1920,
        'height' => 1080,
    ],
];
