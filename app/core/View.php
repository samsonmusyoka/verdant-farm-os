<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'app'): void
    {
        $content = self::partial($template, $data);
        if ($layout === null) {
            echo $content;
        } else {
            echo self::partial('layouts/' . $layout, array_merge($data, ['content' => $content]));
        }
        unset($_SESSION['_old']);
    }

    public static function partial(string $template, array $data = []): string
    {
        $template = str_replace(['..', '\\'], ['', '/'], $template);
        $file = (string) config('paths.views') . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
