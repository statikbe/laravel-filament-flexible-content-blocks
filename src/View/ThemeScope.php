<?php

namespace Statikbe\FilamentFlexibleContentBlocks\View;

use Closure;

/**
 * Keeps track of the themes of the views that are currently rendering, innermost last.
 * Bound as a scoped singleton, so Octane and queue workers start every request or job with an empty scope.
 */
class ThemeScope
{
    /**
     * @var array<string>
     */
    private array $themes = [];

    public function current(): ?string
    {
        return $this->themes === [] ? null : end($this->themes);
    }

    /**
     * Runs the callback with the given theme as the current theme. A null theme keeps the current one.
     */
    public function run(?string $theme, Closure $callback): mixed
    {
        if ($theme === null) {
            return $callback();
        }

        $this->themes[] = $theme;

        try {
            return $callback();
        } finally {
            array_pop($this->themes);
        }
    }
}
