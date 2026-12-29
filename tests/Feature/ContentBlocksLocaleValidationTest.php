<?php

use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\VideoBlock;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\BlockIdField;
use Statikbe\FilamentFlexibleContentBlocks\Tests\Models\TranslatablePage;
use Statikbe\FilamentFlexibleContentBlocks\Tests\Resources\TranslatablePageResource\Pages\EditTranslatablePage;

const VALID_VIDEO_URL = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';
const OTHER_VIDEO_URL = 'https://www.youtube.com/watch?v=aqz-KE-bpKQ';

beforeEach(function () {
    setupFilamentPanel();
    setupTranslatableContentBlocks([VideoBlock::class]);
    setupFakeStorage();
});

function videoBlockState(?string $embedUrl): array
{
    return [
        'type' => VideoBlock::getName(),
        'data' => ['block_id' => BlockIdField::generateBlockId(), 'embed_url' => $embedUrl],
    ];
}

function editPageWithVideos(array $contentBlocks): Testable
{
    $page = TranslatablePage::factory()->create([
        'code' => 'locale-validation-test',
        'title' => ['en' => 'English', 'nl' => 'Dutch'],
        'slug' => ['en' => 'english', 'nl' => 'dutch'],
        'content_blocks' => $contentBlocks,
    ]);

    return Livewire::test(EditTranslatablePage::class, ['record' => $page->getRouteKey()]);
}

function setVideoUrl(Testable $component, ?string $url): Testable
{
    $key = array_key_first($component->get('data.content_blocks'));

    return $component->set("data.content_blocks.{$key}.data.embed_url", $url);
}

function savedVideoUrls(string $locale): array
{
    return array_column(array_column(TranslatablePage::sole()->getTranslation('content_blocks', $locale), 'data'), 'embed_url');
}

function copyFormAction(): TestAction
{
    return TestAction::make('copy_content_blocks_to_other_locales')->schemaComponent();
}

it('does not copy invalid content blocks to other locales', function () {
    $component = editPageWithVideos(['en' => [], 'nl' => [videoBlockState(VALID_VIDEO_URL)]])
        ->set('data.content_blocks', [
            'first' => videoBlockState(null),
            'second' => videoBlockState('https://example.com/not-a-video'),
        ])
        ->callAction(copyFormAction())
        // all invalid blocks are reported at once:
        ->assertHasErrors([
            'data.content_blocks.first.data.embed_url',
            'data.content_blocks.second.data.embed_url',
        ]);

    Notification::assertNotified(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.error_invalid'));

    // the confirmation modal is closed, so the errors on the form are visible:
    expect($component->get('mountedActions'))->toBeEmpty()
        ->and(savedVideoUrls('nl'))->toBe([VALID_VIDEO_URL]);
});

it('copies valid content blocks from the form when other fields are invalid', function () {
    editPageWithVideos(['en' => [], 'nl' => []])
        ->set('data.title', null)
        ->set('data.content_blocks', ['first' => videoBlockState(VALID_VIDEO_URL)])
        ->callAction(copyFormAction())
        ->assertHasNoErrors();

    expect(savedVideoUrls('nl'))->toBe([VALID_VIDEO_URL]);
});

it('switches to an existing locale with invalid content blocks on save instead of dropping its changes', function () {
    $component = editPageWithVideos([
        'en' => [videoBlockState(VALID_VIDEO_URL)],
        'nl' => [videoBlockState(VALID_VIDEO_URL)],
    ]);

    $component->set('activeLocale', 'nl');
    setVideoUrl($component, null)->set('activeLocale', 'en');
    setVideoUrl($component, OTHER_VIDEO_URL)->call('save');

    $component->assertSet('activeLocale', 'nl')->assertSet('data.title', 'Dutch');

    // the error belongs to the block that is now shown in the form:
    $key = array_key_first($component->get('data.content_blocks'));
    $component->assertHasErrors(["data.content_blocks.{$key}.data.embed_url"]);

    expect(savedVideoUrls('en'))->toBe([VALID_VIDEO_URL])
        ->and(savedVideoUrls('nl'))->toBe([VALID_VIDEO_URL]);

    // after fixing the error, the unsaved changes of both locales are saved:
    setVideoUrl($component, OTHER_VIDEO_URL)->call('save')->assertHasNoErrors();

    expect(savedVideoUrls('en'))->toBe([OTHER_VIDEO_URL])
        ->and(savedVideoUrls('nl'))->toBe([OTHER_VIDEO_URL])
        ->and(TranslatablePage::sole()->getTranslations('title'))->toBe(['en' => 'English', 'nl' => 'Dutch']);
});

it('can still save when another locale has no translations yet', function () {
    $page = TranslatablePage::factory()->create([
        'code' => 'single-translation-test',
        'title' => ['en' => 'English'],
        'slug' => ['en' => 'english'],
        ...array_fill_keys([
            'intro', 'hero_image_copyright', 'hero_image_title', 'seo_title', 'seo_description',
            'seo_keywords', 'overview_title', 'overview_description',
        ], []),
        'content_blocks' => ['en' => [videoBlockState(VALID_VIDEO_URL)]],
    ]);

    Livewire::test(EditTranslatablePage::class, ['record' => $page->getRouteKey()])
        ->set('data.title', 'Changed')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('activeLocale', 'en');

    expect($page->refresh()->getTranslations('title'))->toBe(['en' => 'Changed']);
});
