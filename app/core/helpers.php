<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Request;

/** Dot-notation config lookup. */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/** Escape output for HTML context. Always use this for dynamic values. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL. */
function url(string $path = ''): string
{
    $base = rtrim((string) config('app.url', ''), '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    return $base . '/' . ltrim($path, '/');
}

/** Build an asset URL with a cache-busting version query. */
function asset(string $path): string
{
    $path = '/' . ltrim($path, '/');
    $file = BASE_PATH . '/public' . $path;
    $v = is_file($file) ? (string) filemtime($file) : (string) config('app.version', '1');
    return url($path) . '?v=' . rawurlencode($v);
}

function csrf_token(): string
{
    return CSRF::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(CSRF::token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

/** Read and clear a flash value. */
function flash(string $key, mixed $default = null): mixed
{
    if (!isset($_SESSION)) {
        return $default;
    }
    $value = $_SESSION['_flash'][$key] ?? $default;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

/** One-shot flash setter. */
function flash_set(string $key, mixed $value): void
{
    if (isset($_SESSION)) {
        $_SESSION['_flash'][$key] = $value;
    }
}

function old(string $key, mixed $default = ''): mixed
{
    $old = $_SESSION['_old'] ?? [];
    return $old[$key] ?? $default;
}

function auth_user(): ?array
{
    return Auth::user();
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function fmt_money(float|int|string|null $amount, ?string $currency = null): string
{
    $currency ??= (string) (Auth::user()['currency'] ?? 'USD');
    $symbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'KES' => 'KSh ', 'NGN' => '₦', 'ZAR' => 'R'];
    $symbol = $symbols[$currency] ?? $currency . ' ';
    $sign = ((float) $amount) < 0 ? '-' : '';
    return $sign . $symbol . number_format(abs((float) $amount), 2);
}

function fmt_num(float|int|string|null $number, int $decimals = 0): string
{
    return number_format((float) $number, $decimals);
}

function fmt_date(?string $date, string $format = 'M j, Y'): string
{
    if (!$date || $date === '0000-00-00' || str_starts_with($date, '0000')) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

function fmt_bytes(int|float|null $bytes): string
{
    $bytes = (float) ($bytes ?? 0);
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return number_format($bytes) . ' B';
}

/** Initials avatar from a name. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= strtoupper(mb_substr($part, 0, 1));
    }
    return $out ?: 'U';
}

/** Inline SVG icon set (feather-style, 24×24 viewBox). */
function icon(string $name, string $class = 'ico'): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'sprout' => '<path d="M12 21v-9"/><path d="M12 12C12 7 8 5 4 5c0 5 3 8 8 7Z"/><path d="M12 9c0-3.5 3-5.5 8-5.5 0 4-3 6.5-8 5.5Z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'basket' => '<path d="M5 9h14l-1.5 11h-11L5 9Z"/><path d="M8 9l4-6 4 6"/><path d="M9 13v4M15 13v4"/>',
        'map' => '<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/><path d="M9 3v15M15 6v15"/>',
        'cow' => '<path d="M4 8c0-2 1-4 3-4h10c2 0 3 2 3 4v5a7 7 0 0 1-7 7h-2a7 7 0 0 1-7-7V8Z"/><path d="M8 8h.01M16 8h.01"/><path d="M9 15c1 1.2 5 1.2 6 0"/>',
        'box' => '<path d="M21 8l-9-5-9 5 9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'tractor' => '<path d="M3 15V9h6l2-4h5v7h4a2 2 0 0 1 2 2v3"/><circle cx="7" cy="17" r="3"/><circle cx="18" cy="17" r="2.5"/><path d="M10 17h5.5"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="15" r="1.2"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-4 3-6 6.5-6s6 2 6.5 6"/><path d="M16 5.2a3.2 3.2 0 0 1 0 6.1M18 14.5c2.2.5 3.5 2.2 3.8 5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.7-4.7 3.3-7 8-7s7.3 2.3 8 7"/>',
        'receipt' => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2V3Z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'check' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1Z"/><path d="M14 8c2 1 3 2.3 3 4s-1 3-3 4"/><path d="M17 5c3 1.7 4.5 4 4.5 7s-1.5 5.3-4.5 7"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Z"/><path d="M9 12l2 2 4-4"/>',
        'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'film' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z"/><path d="M10 21h4"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="M13.5 6.5l4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14"/><path d="M10 11v6M14 11v6"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 21h16"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 21h16"/>',
        'logout' => '<path d="M10 4H4v16h6"/><path d="M15 8l4 4-4 4M19 12H9"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'leaf' => '<path d="M5 21c0-9 5-16 16-16 0 10-6 16-16 16Z"/><path d="M5 21c3-5 7-9 12-12"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 1 1 9.5 4 7 7 0 0 0 20 14.5Z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alert' => '<path d="M12 3l10 18H2L12 3Z"/><path d="M12 9v5M12 17h.01"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'refresh' => '<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 4v5h-5"/>',
        'send' => '<path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7Z"/>',
        'pin' => '<path d="M12 17v5"/><path d="M7 4h10l-1 7 3 3H5l3-3-1-7Z"/>',
        'chevron' => '<path d="M6 9l6 6 6-6"/>',
    ];
    $p = $paths[$name] ?? $paths['leaf'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Render a view file to string (no layout). */
function render_partial(string $template, array $data = []): string
{
    return \App\Core\View::partial($template, $data);
}

/** Simple status → CSS class. */
function status_class(?string $status): string
{
    $status = strtolower((string) $status);
    return match (true) {
        in_array($status, ['active','completed','paid','published','harvested','received','invoiced','confirmed','delivered','in_store','ok','in','approved','sent'], true) => 'ok',
        in_array($status, ['pending','planned','draft','scheduled','ordered','requested','in_progress','growing','low','normal','warning','maintenance','on_leave','partial','queued'], true) => 'warn',
        in_array($status, ['overdue','urgent','failed','cancelled','dead','expired','critical','high','deny','denied','out','hidden'], true) => 'bad',
        default => 'neutral',
    };
}

function pretty_label(?string $value): string
{
    return ucwords(str_replace(['_', '-'], ' ', (string) $value));
}

/** Global accessors so controllers can use request()/abort() without imports. */
function request(): \App\Core\Request
{
    return \App\Core\Request::instance();
}

function abort(int $status, string $message = '', array $headers = []): never
{
    throw new \App\Core\HttpException($status, $message, $headers);
}
