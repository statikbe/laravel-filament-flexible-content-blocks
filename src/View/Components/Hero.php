<?php

namespace Statikbe\FilamentFlexibleContentBlocks\View\Components;

use Illuminate\View\Component;
use Spatie\MediaLibrary\MediaCollections\HtmlableMedia;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\Blocks\CallToActionField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\Blocks\Data\CallToActionData;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\Groups\HeroCallToActionSection;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleBlocksConfig;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasHeroCallToActionsAttribute;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasHeroImageAttributes;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasHeroVideoAttribute;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasIntroAttribute;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasPageAttributes;
use Statikbe\FilamentFlexibleContentBlocks\View\ThemeScopedView;

class Hero extends Component
{
    public HasPageAttributes|HasHeroImageAttributes|HasHeroCallToActionsAttribute|HasIntroAttribute|HasHeroVideoAttribute $page;

    /**
     * The theme of the page, resolved when the component is created.
     */
    private ?string $contentBlocksTheme;

    public string $title;

    public ?string $intro = null;

    public ?string $heroImageTitle = null;

    public ?string $heroImageCopyright = null;

    /* @var CallToActionData[] $heroCallToActions */
    public array $heroCallToActions = [];

    public function __construct(HasPageAttributes|HasHeroImageAttributes|HasHeroCallToActionsAttribute|HasIntroAttribute|HasHeroVideoAttribute $page)
    {
        $this->page = $page;
        $this->contentBlocksTheme = FilamentFlexibleBlocksConfig::resolveTheme($page);

        if ($page->getTitle()) {
            $this->title = $page->getTitle();
        }

        if ($page->getIntro()) {
            $this->intro = $page->getIntro();
        }

        if ($page->getHeroImageTitle()) {
            $this->heroImageTitle = $page->getHeroImageTitle();
        }

        if ($page->getHeroImageCopyright()) {
            $this->heroImageCopyright = $page->getHeroImageCopyright();
        }

        if (isset($page->hero_call_to_actions)) {
            $buttonStyleClasses = CallToActionField::getButtonStyleClasses(HeroCallToActionSection::class);

            $this->heroCallToActions = collect($page->hero_call_to_actions)
                ->map(function ($callToAction) use ($buttonStyleClasses) {
                    return CallToActionData::create($callToAction, $buttonStyleClasses);
                })
                ->toArray();
        }
    }

    public function getHeroImageMedia(?string $conversion = null, array $attributes = []): ?HtmlableMedia
    {
        if (method_exists($this->page, 'getHeroImageMedia')) {
            return $this->page->getHeroImageMedia($conversion, $attributes);
        }

        return null;
    }

    public function hasHeroImage(): bool
    {
        return $this->page->hasHeroImage();
    }

    public function getHeroImageUrl(): string
    {
        return $this->page->getHeroImageUrl();
    }

    public function hasHeroVideoUrl(): bool
    {
        return method_exists($this->page, 'hasHeroVideoUrl') && $this->page->hasHeroVideoUrl();
    }

    public function getHeroVideoUrl(): ?string
    {
        return method_exists($this->page, 'getHeroVideoUrl') ? $this->page->getHeroVideoUrl() : null;
    }

    public function render()
    {
        return ThemeScopedView::make(
            FilamentFlexibleBlocksConfig::getThemedViewName('components', 'hero', $this->contentBlocksTheme),
            $this->contentBlocksTheme
        );
    }
}
