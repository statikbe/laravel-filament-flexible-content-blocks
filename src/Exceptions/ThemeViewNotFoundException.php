<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when the theme a block or component renders in has no view for it.
 * Extends InvalidArgumentException, like Laravel's own "View not found" error, so existing handlers keep catching it.
 */
class ThemeViewNotFoundException extends InvalidArgumentException
{
    public static function make(string $view, ?string $theme, ?object $model = null): self
    {
        $themeLabel = $theme ?: '(none)';
        $source = $model ? 'the theme of model ['.get_class($model).']' : 'the current theme';
        $viewPath = str_replace(['filament-flexible-content-blocks::', '.'], ['', '/'], $view).'.blade.php';

        return new self(
            "The content blocks theme [{$themeLabel}] has no view [{$view}], which {$source} needs. "
            ."Add or publish it as resources/views/vendor/filament-flexible-content-blocks/{$viewPath}, "
            .'render with another theme, or set `theme_fallback` in config/filament-flexible-content-blocks.php.'
        );
    }
}
