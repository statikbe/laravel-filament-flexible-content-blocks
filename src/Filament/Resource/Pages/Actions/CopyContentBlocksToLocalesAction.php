<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Filament\Resource\Pages\Actions;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Actions\CopyContentBlocksToLocalesActionHandler;

class CopyContentBlocksToLocalesAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'copy_content_blocks_to_other_locales_page_action';
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->label(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales_lbl'));

        $this->modalHeading(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.modal_heading'));
        $this->modalDescription(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.modal_subheading'));
        $this->modalSubmitActionLabel(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.modal_button'));

        $this->button();

        $this->icon(Heroicon::Language);

        // hide if there is only one locale available
        $this->hidden(fn ($livewire) => method_exists($livewire, 'getTranslatableLocales') && count($livewire->getTranslatableLocales()) <= 1);

        $this->action(function () {
            /** @var EditRecord $page */
            $page = $this->livewire;

            (new CopyContentBlocksToLocalesActionHandler)->saveAndCopy($page);
        });
    }
}
