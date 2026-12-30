<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '', public readonly array $headers = [])
    {
        parent::__construct($message ?: 'HTTP ' . $status, $status);
    }
}

final class Request
{
    private static ?Request $instance = null;
    private string $method;
    private string $path;
    private array $query;
    private array $body;
    private array $files;

    public function __construct(?string $method = null, ?string $path = null, ?array $query = null, ?array $body = null, ?array $files = null)
    {
        $this->query = $query ?? $_GET;
        $rawBody = $body ?? $_POST;
        if ($body === null && str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $rawBody = array_merge($rawBody, $decoded);
            }
        }
        $this->files = $files ?? $_FILES;
        $m = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($m === 'POST' && isset($rawBody['_method']) && in_array(strtoupper((string) $rawBody['_method']), ['PUT', 'PATCH', 'DELETE'], true)) {
            $m = strtoupper((string) $rawBody['_method']);
            unset($rawBody['_method']);
        }
        $this->method = $m;
        $this->body = $rawBody;
        if ($path === null) {
            $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $basePath = parse_url((string) config('app.url', ''), PHP_URL_PATH) ?: '';
            if ($basePath !== '' && $basePath !== '/' && str_starts_with($uriPath, $basePath)) {
                $uriPath = substr($uriPath, strlen($basePath)) ?: '/';
            }
            $path = $uriPath;
        }
        $path = '/' . trim($path, '/');
        $this->path = $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function capture(): self
    {
        self::$instance ??= new self();
        return self::$instance;
    }

    public static function setInstance(self $request): void
    {
        self::$instance = $request;
    }

    public static function instance(): self
    {
        return self::capture();
    }

    public function method(): string { return $this->method; }
    public function path(): string { return $this->path; }
    public function isGet(): bool { return in_array($this->method, ['GET', 'HEAD'], true); }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function get(string $key, mixed $default = null): mixed { return $this->query[$key] ?? $default; }
    public function post(string $key, mixed $default = null): mixed { return $this->body[$key] ?? $default; }
    public function all(): array { return array_merge($this->query, $this->body); }
    public function only(array $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $this->body)) {
                $out[$key] = $this->body[$key];
            }
        }
        return $out;
    }

    public function file(string $key): ?array
    {
        $f = $this->files[$key] ?? null;
        return is_array($f) && (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) ? $f : null;
    }

    public function ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return substr((string) $ip, 0, 45);
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$key] ?? $default;
    }

    public function isAjax(): bool
    {
        return strtolower((string) $this->header('X-Requested-With')) === 'xmlhttprequest';
    }

    public function wantsJson(): bool
    {
        return str_contains((string) $this->header('Accept', ''), 'application/json') || $this->isAjax() || str_starts_with($this->path, '/api/');
    }
}

final class Response
{
    public static function json(mixed $data, int $status = 200, array $headers = []): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        foreach ($headers as $k => $v) {
            header("$k: $v");
        }
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function ok(mixed $data = null, string $message = 'OK', int $status = 200): never
    {
        self::json(['success' => true, 'data' => $data, 'message' => $message, 'errors' => []], $status);
    }

    public static function fail(string $message, array $errors = [], int $status = 422, mixed $data = null): never
    {
        self::json(['success' => false, 'data' => $data, 'message' => $message, 'errors' => $errors], $status);
    }

    public static function redirect(string $path, int $status = 302): never
    {
        $location = preg_match('~^https?://~i', $path) ? $path : url($path);
        header('Location: ' . $location, true, $status);
        exit;
    }

    public static function back(string $fallback = '/dashboard'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
            $path = parse_url($ref, PHP_URL_PATH) ?: $fallback;
            $query = parse_url($ref, PHP_URL_QUERY);
            self::redirect($path . ($query ? '?' . $query : ''));
        }
        self::redirect($fallback);
    }

    public static function download(string $filename, string $content, string $mime = 'application/octet-stream'): never
    {
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . strlen($content));
        header('X-Content-Type-Options: nosniff');
        echo $content;
        exit;
    }

    public static function file(string $path, string $downloadName, string $mime = 'application/octet-stream'): never
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new HttpException(404, 'File not found.');
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}

/** Render friendly error pages (never raw stack traces). */
final class ErrorRenderer
{
    public static function render(HttpException $e, ?Request $request = null): never
    {
        $request ??= Request::instance();
        $status = $e->status;
        $headers = $e->headers;
        if ($request->wantsJson()) {
            Response::json([
                'success' => false,
                'data' => null,
                'message' => $e->getMessage() ?: self::defaultMessage($status),
                'errors' => [],
            ], $status, $headers);
        }
        http_response_code($status);
        foreach ($headers as $k => $v) {
            header("$k: $v");
        }
        header('Content-Type: text/html; charset=utf-8');
        $title = self::title($status);
        $message = $e->status >= 500 ? 'Something went wrong on our side. The incident has been logged.' : ($e->getMessage() ?: self::defaultMessage($status));
        $code = $status;
        $home = url(auth_user() ? '/dashboard' : '/');
        $login = url('/login');
        require BASE_PATH . '/app/views/errors/error.php';
        exit;
    }

    private static function title(int $status): string
    {
        return match ($status) {
            400 => 'Bad request', 401 => 'Sign in required', 403 => 'Access denied', 404 => 'Page not found',
            405 => 'Method not allowed', 419 => 'Session expired', 423 => 'Locked', 429 => 'Too many requests',
            default => $status >= 500 ? 'Server error' : 'Request failed',
        };
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            401 => 'Please sign in to continue.',
            403 => 'You do not have permission to access this resource.',
            404 => 'The page you are looking for does not exist or has moved.',
            419 => 'Your session expired. Refresh the page and try again.',
            429 => 'Too many requests. Please slow down and try again shortly.',
            default => 'The request could not be completed.',
        };
    }
}

function abort(int $status, string $message = '', array $headers = []): never
{
    throw new HttpException($status, $message, $headers);
}

function request(): Request
{
    return Request::instance();
}
