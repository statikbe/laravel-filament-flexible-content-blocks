<?php

namespace Statikbe\FilamentFlexibleContentBlocks\View;

use Illuminate\View\View;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleBlocksConfig;

/**
 * A view that renders inside a theme scope, so the components it embeds follow that theme.
 * Blade renders views lazily, so the scope has to be opened by the view itself when it renders.
 */
class ThemeScopedView extends View
{
    private ?string $theme = null;

    public static function make(string $view, ?string $theme): self
    {
        $base = view($view);
        $scoped = new self($base->getFactory(), $base->getEngine(), $base->name(), $base->getPath(), $base->getData());
        $scoped->theme = $theme;

        return $scoped;
    }

    public function render(?callable $callback = null)
    {
        return FilamentFlexibleBlocksConfig::withTheme($this->theme, fn () => parent::render($callback));
    }
}
