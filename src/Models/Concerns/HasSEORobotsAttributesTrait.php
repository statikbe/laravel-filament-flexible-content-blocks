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
        return $this->getSEORobotsFlag('seo_noindex');
    }

    public function isSEONoFollow(): bool
    {
        return $this->getSEORobotsFlag('seo_nofollow');
    }

    public function getSEORobots(): ?string
    {
        $directives = array_keys(array_filter([
            'noindex' => $this->isSEONoIndex(),
            'nofollow' => $this->isSEONoFollow(),
        ]));

        return $directives ? implode(', ', $directives) : null;
    }

    /**
     * Reads the raw attribute, so a missing column (e.g. the migration has not run yet, or a query that
     * selects other columns) counts as off instead of throwing a MissingAttributeException when
     * Model::preventAccessingMissingAttributes() is enabled.
     */
    protected function getSEORobotsFlag(string $attribute): bool
    {
        return (bool) ($this->getAttributes()[$attribute] ?? false);
    }
}
