<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Renders a PHP template from app/Views inside a layout.
 *   View::render('bugs/index', ['bugs' => $bugs]);   // uses layouts/app.php
 */
final class View
{
    /** @var array<string, mixed> Data every template can use (current user, settings...). */
    private static array $shared = [];

    /** @var array<string, list<string>> Extra CSS/JS files that templates ask the layout to load. */
    private static array $stacks = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /** Called at the top of a template: View::push('styles', 'bugs.css'); */
    public static function push(string $stack, string $file): void
    {
        self::$stacks[$stack][] = $file;
    }

    /** @return list<string> */
    public static function stack(string $stack): array
    {
        return array_values(array_unique(self::$stacks[$stack] ?? []));
    }

    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $data = array_merge(self::$shared, $data);
        $content = self::renderFile($template, $data);
        return $layout === null ? $content : self::renderFile($layout, $data + ['content' => $content]);
    }

    /** Render a partial from inside a template: View::partial('partials/pagination', [...]). */
    public static function partial(string $template, array $data = []): string
    {
        return self::renderFile($template, array_merge(self::$shared, $data));
    }

    /** @param array<string, mixed> $data */
    private static function renderFile(string $template, array $data): string
    {
        $file = dirname(__DIR__) . '/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
