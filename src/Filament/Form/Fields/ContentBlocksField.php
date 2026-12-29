<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields;

use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Validation\ValidationException;
use Livewire\Component as Livewire;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleBlocksConfig;

class ContentBlocksField extends Builder
{
    const FIELD = 'content_blocks';

    // cache of instantiated blocks:
    protected ?array $contentBlocks;

    public static function create(): static
    {
        return static::make(static::FIELD)
            ->label(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.content_blocks_lbl'))
            ->extraAttributes(['class' => implode(' ', FilamentFlexibleBlocksConfig::getAdminBlocksWrapperClasses())])
            ->addActionLabel(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.content_blocks_add_lbl'))
            ->addBetweenActionLabel(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.content_blocks_add_lbl'))
            ->blocks(function (Livewire $livewire, ContentBlocksField $component) {
                // this function is called very often, therefore we cache the results here.
                // caching on model level causes weird behaviour with livewire entangle because the block components are not refreshed each time the builder is recreated.
                if (! isset($component->contentBlocks)) {
                    /** @var Page $livewire */
                    // to set the blocks, filament uses the childComponents.
                    // set the blocks based on the list of block classes configured on the resource.
                    $resource = $livewire::getResource();

                    $component->contentBlocks = array_values($resource::getModel()::getFilamentContentBlocks());
                }

                return $component->contentBlocks;
            })
            ->blockPreviews(FilamentFlexibleBlocksConfig::isBlockPreviewEnabled(),
                areInteractive: FilamentFlexibleBlocksConfig::blockPreviewsAreInteractive())
            ->editAction(function (Action $action) {
                $action->slideOver()
                    ->modalWidth(Width::FiveExtraLarge);
            })
            ->blockIcons()
            ->blockNumbers(false)
            ->reorderableWithButtons()
            ->collapsible()
            ->collapseAllAction(
                fn (Action $action) => $action
                    ->label(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.content_blocks_collapse_all_lbl'))
                    ->button()
                    ->color('gray')
                    ->extraAttributes(['class' => 'content-blocks-collapse-all']),
            )
            ->expandAllAction(
                fn (Action $action) => $action
                    ->label(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.content_blocks_expand_all_lbl'))
                    ->button()
                    ->color('gray')
                    ->extraAttributes(['class' => 'content-blocks-expand-all']),
            );
    }

    /**
     * Validates only the content blocks, without the other fields of the form.
     *
     * @throws ValidationException
     */
    public function validateContentBlocks(): void
    {
        $rules = [];
        $messages = [];
        $attributes = [];

        $this->dehydrateValidationRules($rules);
        $this->dehydrateValidationMessages($messages);
        $this->dehydrateValidationAttributes($attributes);

        // collect the rules of all blocks, so the errors of every invalid block are reported at once:
        foreach ($this->getChildSchemas() as $blockSchema) {
            $rules = [...$rules, ...$blockSchema->getValidationRules()];
            $messages = [...$messages, ...$blockSchema->getValidationMessages()];
            $attributes = [...$attributes, ...$blockSchema->getValidationAttributes()];
        }

        if ($rules) {
            $this->getLivewire()->validate($rules, $messages, $attributes);
        }
    }
}
