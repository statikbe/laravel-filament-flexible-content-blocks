<?php

namespace Statikbe\FilamentFlexibleContentBlocks\Filament\Actions;

use Exception;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\BlockIdField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\ContentBlocksField;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleContentBlocks;

/**
 * Re-usable implementation for Filament actions to copy the content blocks to other locales.
 */
class CopyContentBlocksToLocalesActionHandler
{
    /**
     * Saves the page and copies the saved content blocks of the current locale to the other locales.
     * The page is reloaded after copying, so unsaved changes would be lost without saving first.
     *
     * @throws ValidationException when the form is invalid, in that case nothing is saved or copied.
     */
    public function saveAndCopy(EditRecord $page): void
    {
        try {
            $page->save(shouldRedirect: false);
        } catch (ValidationException $exception) {
            $this->reportInvalidForm($page);

            throw $exception;
        }

        /** @var Model&HasMedia $record */
        $record = $page->getRecord();
        // the media can be loaded before new uploads were saved:
        $record->unsetRelation('media');

        $this->handle($record, $page, $record->getAttribute(ContentBlocksField::FIELD));
    }

    /**
     * Notifies the user that nothing is copied, and closes the confirmation modal, because it covers the errors on the form.
     */
    public function reportInvalidForm(Component $livewire): void
    {
        Notification::make()
            ->title(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.error_invalid'))
            ->danger()
            ->send();

        if (method_exists($livewire, 'unmountAction')) {
            $livewire->unmountAction();
        }
    }

    public function handle(Model&HasMedia $record, Component $livewire, ?array $contentBlocks): void
    {
        if ($contentBlocks) {
            // check if the LocaleSwitch action is implemented:
            if (! method_exists($livewire, 'getActiveSchemaLocale')) {
                Notification::make()
                    ->title(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.error_resource_not_translatable'))
                    ->danger()
                    ->send();

                return;
            }

            if (! method_exists($record, 'setTranslation')) {
                Notification::make()
                    ->title(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.error_model_not_translatable'))
                    ->danger()
                    ->send();

                return;
            }

            try {
                // get other locales than the current one.
                $currentLocale = $livewire->getActiveSchemaLocale();
                $otherLocales = collect(FilamentFlexibleContentBlocks::getLocales())->diff([$currentLocale]);

                DB::beginTransaction();
                // copy content blocks
                foreach ($otherLocales as $otherLocale) {
                    $convertedContentBlocks = $this->convertContentBlockIdAndImages($record, $contentBlocks, $otherLocale);
                    $record->setTranslation(ContentBlocksField::FIELD, $otherLocale, $convertedContentBlocks);
                    // update form data:
                    if (property_exists($livewire, 'otherLocaleData') && array_key_exists($otherLocale, $livewire->otherLocaleData)) {
                        $livewire->otherLocaleData[$otherLocale][ContentBlocksField::FIELD] = $convertedContentBlocks;
                    }
                }

                if ($otherLocales->isNotEmpty()) {
                    $record->save();
                }
                DB::commit();

                Notification::make()
                    ->title(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.success'))
                    ->success()
                    ->send();

                // reload page to see the changes:
                redirect(request()->header('Referer'));
            } catch (Exception $exception) {
                Log::error($exception);

                DB::rollBack();
                Notification::make()
                    ->title(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.error', ['error' => $exception->getMessage()]))
                    ->danger()
                    ->send();
            }
        }
    }

    private function convertContentBlockIdAndImages(Model&HasMedia $record, array $contentBlocks, string $locale): array
    {
        $convertedBlocks = [];
        foreach ($contentBlocks as $block) {
            $convertedBlocks[] = $this->convertBlockIdAndCopyImagesToBlock($record, $block);
        }

        return $convertedBlocks;
    }

    private function convertBlockIdAndCopyImagesToBlock(Model&HasMedia $record, array $contentBlock): array
    {
        $dataBlock = &$contentBlock;
        if (isset($dataBlock['data'])) {
            $dataBlock = &$contentBlock['data'];
        }

        // generate new block id:
        if (isset($dataBlock[BlockIdField::FIELD]) && $dataBlock[BlockIdField::FIELD]) {
            $oldBlockId = $dataBlock[BlockIdField::FIELD];
            $newBlockId = BlockIdField::generateBlockId();
            $dataBlock[BlockIdField::FIELD] = $newBlockId;

            // copy media to new block:
            $oldBlockMedia = $record->getMedia('*', ['block' => $oldBlockId]);
            foreach ($oldBlockMedia as $oldBlockMediaItem) {
                $this->copyImage($record, $oldBlockMediaItem, $newBlockId);
            }

            foreach ($dataBlock as $var => $data) {
                if (is_array($data)) {
                    if ($this->isTipTapDocument($data)) {
                        $dataBlock[$var] = $this->convertTipTapDocumentToHtml($data);
                    } else {
                        $dataBlock[$var] = $this->convertBlockIdAndCopyImagesToBlock($record, $data);
                    }
                }
            }
        }

        return $contentBlock;
    }

    /**
     * The form-level copy action reads raw form state. For `RichEditor` fields under Filament v4
     * that state is a TipTap document array (`{"type":"doc","content":[...]}`), so we detect it
     * by shape and dehydrate to HTML before persisting into other locales.
     *
     * @todo Remove this sniff once the form-level action dehydrates schema state up front
     *       (same path as the page-level action, which receives already-HTML state).
     */
    private function isTipTapDocument(array $value): bool
    {
        return ($value['type'] ?? null) === 'doc'
            && is_array($value['content'] ?? null)
            && array_is_list($value['content']);
    }

    private function convertTipTapDocumentToHtml(array $document): string
    {
        return RichContentRenderer::make($document)->toHtml();
    }

    private function copyImage(Model&HasMedia $record, Media $oldMediaItem, ?string $blockId): string
    {
        $copiedImage = $oldMediaItem->copy($record, $oldMediaItem->collection_name, $oldMediaItem->disk);

        // set block ID:
        if ($blockId) {
            $copiedImage->setCustomProperty('block', $blockId);
            $copiedImage->save();
        }

        return $copiedImage->uuid;
    }
}
