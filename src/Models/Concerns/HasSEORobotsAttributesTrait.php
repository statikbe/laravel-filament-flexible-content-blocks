<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Models\Concerns;

/**
 * @property bool $seo_noindex
 * @property bool $seo_nofollow
 */
trait HasSEORobotsAttributesTrait
{
    public function initializeHasSEORobotsAttributesTrait(): void
    {
        $this->mergeFillable(['seo_noindex', 'seo_nofollow']);
        $this->mergeCasts([
            'seo_noindex' => 'boolean',
            'seo_nofollow' => 'boolean',
        ]);
    }

    public function isSEONoIndex(): bool
    {
        return (bool) $this->seo_noindex;
    }

    public function isSEONoFollow(): bool
    {
        return (bool) $this->seo_nofollow;
    }

    public function getSEORobots(): ?string
    {
        $directives = array_keys(array_filter([
            'noindex' => $this->isSEONoIndex(),
            'nofollow' => $this->isSEONoFollow(),
        ]));

        return $directives ? implode(', ', $directives) : null;
    }
}
