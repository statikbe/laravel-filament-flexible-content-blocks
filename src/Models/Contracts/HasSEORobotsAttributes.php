<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Models\Contracts;

/**
 * @property bool $seo_noindex
 * @property bool $seo_nofollow
 */
interface HasSEORobotsAttributes
{
    /**
     * Returns whether search engines should not index the model.
     */
    public function isSEONoIndex(): bool;

    /**
     * Returns whether search engines should not follow the links on the model's page.
     */
    public function isSEONoFollow(): bool;

    /**
     * Returns the value for the robots meta tag, e.g. "noindex, nofollow",
     * or null when both are off so the frontend keeps its default.
     */
    public function getSEORobots(): ?string;
}
