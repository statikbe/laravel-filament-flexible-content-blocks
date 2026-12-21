<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\Groups;

use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Actions\SEOAIAction;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEODescriptionField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEOImageField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEOKeywordsField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEONoFollowField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEONoIndexField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEOTitleField;

class SEOFields
{
    /**
     * @param  bool  $robots  Show the noindex and nofollow toggles. The model needs to implement
     *                        HasSEORobotsAttributes and have the seo_noindex and seo_nofollow columns.
     */
    public static function create(int $columns = 1, bool $translatableImage = false, bool $robots = false): Grid
    {
        $schema = [
            Actions::make([
                SEOAIAction::create(),
            ]),
            SEOTitleField::create(),
            SEODescriptionField::create(),
            SEOKeywordsField::create(),
            SEOImageField::create($translatableImage),
        ];

        if ($robots) {
            $schema[] = static::createRobotsFields();
        }

        return Grid::make($columns)
            ->columnSpanFull()
            ->schema($schema);
    }

    /**
     * Creates the robots fields. Use this to place the robots fields in a custom layout,
     * or override it in a subclass to add or change the robots fields.
     */
    public static function createRobotsFields(): Grid
    {
        return Grid::make(2)
            ->columnSpanFull()
            ->schema([
                SEONoIndexField::create(),
                SEONoFollowField::create(),
            ]);
    }
}
