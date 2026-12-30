<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\MediaService;

echo "== Missing-video fallback (poster-only, never a broken player) ==\n";

// 1) An asset whose video files do not exist degrades to the poster.
$broken = MediaService::decorate([
    'id' => 999, 'slot' => 'hero', 'title' => 'Missing clip', 'provider' => 'test', 'creator' => 'test',
    'filename' => 'this-file-does-not-exist.mp4', 'webm_filename' => 'this-file-does-not-exist.webm', 'poster_filename' => 'this-poster-does-not-exist.jpg',
    'active' => 1,
], 'hero');
test_same(false, $broken['available'], 'missing MP4/WebM files mark the asset as unavailable');
test_same(null, $broken['mp4_url'], 'no MP4 URL is exposed when the file is missing');
test_same(null, $broken['webm_url'], 'no WebM URL is exposed when the file is missing');
test_assert((string) $broken['poster_url'] !== '', 'a local poster URL is always exposed');
test_assert(
    str_ends_with((string) $broken['poster_url'], '/assets/posters/hero-tractor.jpg') || str_ends_with((string) $broken['poster_url'], '/assets/img/poster-fallback.svg'),
    'a missing poster falls back to the slot poster (or the bundled SVG), never to a broken path'
);

// 2) Rendering the bg-video partial with unavailable media emits a poster but NO <video> element.
$html = render_partial('partials/bg-video', ['media' => $broken, 'variant' => 'hero']);
test_assert(!str_contains($html, '<video'), 'no <video> element is rendered when media is unavailable');
test_assert(str_contains($html, 'bg-poster') && str_contains($html, 'src="' . e((string) $broken['poster_url']) . '"'), 'the poster image is rendered as the background');
test_assert(str_contains($html, 'bg-overlay bg-overlay--hero'), 'the gradient overlay is still applied');
test_assert(str_contains($html, 'data-bg-particles'), 'the particle canvas hook is present for the Ken Burns fallback');

// 2b) With no poster file at all, the partial falls back to the bundled SVG placeholder.
$noPoster = $broken;
$noPoster['poster_url'] = url('/assets/img/poster-fallback.svg');
$htmlNoPoster = render_partial('partials/bg-video', ['media' => $noPoster, 'variant' => 'hero']);
test_assert(str_contains($htmlNoPoster, 'poster-fallback.svg') && !str_contains($htmlNoPoster, '<video'), 'the SVG placeholder renders without a video element');

// 3) A healthy asset renders the full <video> markup with poster + both sources.
$healthy = MediaService::forSlot('hero', 1);
test_assert(($healthy['available'] ?? false) === true, 'the seeded hero slot resolves to an available video');
$html = render_partial('partials/bg-video', ['media' => $healthy, 'variant' => 'hero']);
foreach (['<video class="bg-video"', 'autoplay', 'muted', 'loop', 'playsinline', 'preload="metadata"', 'poster="', 'type="video/webm"', 'type="video/mp4"', 'hero-tractor'] as $needle) {
    test_assert(str_contains($html, $needle), 'healthy markup contains: ' . $needle);
}

// 4) The dashboard/auth variants swap the overlay class without changing the structure.
$auth = render_partial('partials/bg-video', ['media' => MediaService::forSlot('auth', 1), 'variant' => 'auth']);
test_assert(str_contains($auth, 'bg-overlay bg-overlay--auth') && str_contains($auth, 'bg-stage bg-stage--auth'), 'auth variant renders the auth overlay and stage classes');
$dash = render_partial('partials/bg-video', ['media' => MediaService::forSlot('dashboard', 1), 'variant' => 'dashboard']);
test_assert(str_contains($dash, 'bg-overlay bg-overlay--dashboard'), 'dashboard variant renders the dark emerald overlay class');

// 5) The fallback SVG asset exists on disk.
test_assert(is_file(BASE_PATH . '/public/assets/img/poster-fallback.svg'), 'poster-fallback.svg exists in public/assets/img');

exit(test_summary('Missing-video fallback'));
