<?php

namespace Statikbe\FilamentFlexibleContentBlocks\ContentBlocks;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleBlocksConfig;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleContentBlocksServiceProvider;
use Statikbe\FilamentFlexibleContentBlocks\View\ThemeScopedView;

/**
 * Adds extra convenience functionality for content blocks to deal with package specific logic, such as
 * package related translations and naming.
 *
 * @note Blocks implemented outside of the filament-flexible-content-blocks package should extend AbstractContentBlock!
 */
abstract class AbstractFilamentFlexibleContentBlock extends AbstractContentBlock
{
    /**
     * Returns the last part of the name of the block. For the filament flexible content blocks package we prefix each
     * block name with the package name.
     */
    abstract public static function getNameSuffix(): string;

    /**
     * Will be used to label each block based on their content
     */
    public static function getContentSummary(array $state): ?string
    {
        return '';
    }

    public static function convertRichTextToText(mixed $value): ?string
    {
        return is_array($value) ? RichContentRenderer::make($value)->toText() : $value;
    }

    public static function getName(): string
    {
        $nameSuffix = static::getNameSuffix();

        return sprintf('%s::%s', FilamentFlexibleContentBlocksServiceProvider::$name, $nameSuffix);
    }

    public static function getLabel(): string
    {
        $name = static::getNameSuffix();

        return trans("filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.content_blocks.{$name}.label");
    }

    public static function getContextualLabel(?array $state): ?string
    {
        $staticLabel = static::getLabel();
        $contentSummary = ($state === null) ? '' : static::getContentSummary($state);

        return ($contentSummary !== null && $contentSummary !== '')
            ? $staticLabel.' - '.Str::limit(strip_tags($contentSummary), 40, '...')
            : $staticLabel;
    }

    public static function getFieldLabel(string $field): string
    {
        $name = static::getNameSuffix();

        return trans("filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.content_blocks.{$name}.{$field}");
    }

    public function render()
    {
        $theme = FilamentFlexibleBlocksConfig::resolveTheme($this->record);

        $templateSuffix = static::getNameSuffix();
        if (method_exists($this, 'getBlockStyleTemplateSuffix')) {
            $blockStyle = $this->getBlockStyleTemplateSuffix();
            if (! empty($blockStyle)) {
                $templateSuffix .= $blockStyle;
            }
        }

        return ThemeScopedView::make(
            FilamentFlexibleBlocksConfig::getThemedViewName('content-blocks', $templateSuffix, $this->record),
            $theme
        );
    }

    public function getSearchableContent(): array
    {
        return [];
    }
}
