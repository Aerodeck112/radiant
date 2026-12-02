<?php
declare(strict_types=1);

namespace Radiant;

/**
 * Șabloane PHP simple. Orice valoare afișată trece prin e() sau prin sanitizatorul HTML.
 */
final class View
{
    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $content = self::partial($template, $data);
        if ($layout === null) {
            return $content;
        }
        return self::partial($layout, $data + ['content' => $content]);
    }

    public static function partial(string $template, array $data = []): string
    {
        if (!preg_match('~^[a-z0-9_/-]+$~', $template)) {
            throw new \InvalidArgumentException('Șablon invalid.');
        }
        $file = RADIANT_APP . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('Șablon lipsă: ' . $template);
        }
        $render = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $ex) {
                ob_end_clean();
                throw $ex;
            }
            return (string) ob_get_clean();
        };
        return $render($file, $data);
    }
}
