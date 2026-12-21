<?php

namespace Statikbe\FilamentFlexibleContentBlocks\View\Components;

use Illuminate\View\Component;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\AbstractContentBlock;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleBlocksConfig;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasContentBlocks;
use Statikbe\FilamentFlexibleContentBlocks\View\ThemeScopedView;

class ContentBlocks extends Component
{
    /**
     * @var array|AbstractContentBlock[]
     */
    public array $contentBlocks = [];

    /**
     * The theme of the page, resolved when the component is created.
     */
    private ?string $contentBlocksTheme;

    public function __construct(HasContentBlocks $page)
    {
        $this->contentBlocksTheme = FilamentFlexibleBlocksConfig::resolveTheme($page);
        $this->contentBlocks = $this->createBlocks($page);
    }

    /**
     * Transforms the JSON block data into content block components that can be rendered.
     *
     * @return array<AbstractContentBlock>
     */
    private function createBlocks(HasContentBlocks $page): array
    {
        $blockClasses = $page::registerContentBlocks();
        $blockClassIndex = collect($blockClasses)->mapWithKeys(fn ($item, $key) => [$item::getName() => $item]);
        $blocks = [];

        if (! empty($page->content_blocks)) {
            foreach ($page->content_blocks as $blockData) {
                if (isset($blockData['type']) && $blockClassIndex->has($blockData['type'])) {
                    $blockClass = $blockClassIndex->get($blockData['type']);
                    $blocks[] = new $blockClass($page, $blockData['data']);
                }
            }
        }

        return $blocks;
    }

    public function render()
    {
        return ThemeScopedView::make(
            FilamentFlexibleBlocksConfig::getThemedViewName('components', 'content-blocks', $this->contentBlocksTheme),
            $this->contentBlocksTheme
        );
    }

    /**
     * Return an array of strings with searchable content of all blocks.
     *
     * @return array<string>
     */
    public function getSearchableContent(): array
    {
        $searchable = [];
        foreach ($this->contentBlocks as $contentBlock) {
            /* @var AbstractContentBlock $contentBlock */
            $searchable = array_merge($searchable, $contentBlock->getSearchableContent());
        }

        return $searchable;
    }
}
