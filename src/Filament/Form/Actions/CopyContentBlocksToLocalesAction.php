<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Component as Livewire;
use Spatie\MediaLibrary\HasMedia;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Actions\CopyContentBlocksToLocalesActionHandler;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\ContentBlocksField;

/**
 * This action can be added as a form component.
 */
class CopyContentBlocksToLocalesAction extends Actions
{
    public static function create(): static
    {
        return static::make([
            Action::make('copy_content_blocks_to_other_locales')
                ->label(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales_lbl'))
                ->requiresConfirmation()
                ->modalHeading(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.modal_heading'))
                ->modalDescription(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.modal_subheading'))
                ->modalSubmitActionLabel(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.modal_button'))
                ->modalWidth('md')
                ->icon(Heroicon::Language)
                // hide if there is only one locale available
                ->hidden(fn ($livewire) => method_exists($livewire, 'getTranslatableLocales') && count($livewire->getTranslatableLocales()) <= 1)
                ->action(function (Get $get, Model&HasMedia $record, Livewire $livewire, Component $schemaComponent) {
                    static::validateContentBlocks($schemaComponent, $livewire);

                    $handler = new CopyContentBlocksToLocalesActionHandler;
                    $handler->handle($record, $livewire, $get(ContentBlocksField::FIELD));
                }),
        ]);
    }

    /**
     * The action copies the raw form state, so it has to be validated first to avoid storing invalid blocks.
     *
     * @throws ValidationException
     */
    protected static function validateContentBlocks(Component $schemaComponent, Livewire $livewire): void
    {
        $statePath = $schemaComponent->resolveRelativeStatePath(ContentBlocksField::FIELD);
        $contentBlocksField = $schemaComponent->getRootContainer()->getComponent(
            fn ($component): bool => $component instanceof ContentBlocksField && $component->getStatePath() === $statePath,
            withActions: false,
        );

        if (! $contentBlocksField instanceof ContentBlocksField) {
            return;
        }

        try {
            $contentBlocksField->validateContentBlocks();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.error_invalid'))
                ->danger()
                ->send();

            // close the confirmation modal, otherwise it covers the errors on the form:
            if (method_exists($livewire, 'unmountAction')) {
                $livewire->unmountAction();
            }

            throw $exception;
        }
    }
}
