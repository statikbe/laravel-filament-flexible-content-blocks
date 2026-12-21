<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Models\Contracts;

/**
 * Lets a model render its content blocks, hero and their components in its own theme instead of the theme in the config.
 */
interface HasContentBlocksTheme
{
    /**
     * The theme to render this model with, e.g. `filament`. Return null or an empty string to use the config theme.
     */
    public function getContentBlocksTheme(): ?string;
}
