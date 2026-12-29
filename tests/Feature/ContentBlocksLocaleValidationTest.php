<?php

use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\VideoBlock;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\BlockIdField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\ContentBlocksField;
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

dataset('copy actions', [
    'form action' => fn () => TestAction::make('copy_content_blocks_to_other_locales')->schemaComponent(),
    'page header action' => fn () => TestAction::make('copy_content_blocks_to_other_locales_page_action'),
]);

function assertNothingIsCopied(Testable $component): void
{
    Notification::assertNotified(trans('filament-flexible-content-blocks::filament-flexible-content-blocks.form_component.copy_content_blocks_to_other_locales.error_invalid'));

    // the confirmation modal is closed, so the errors on the form are visible:
    expect($component->get('mountedActions'))->toBeEmpty()
        ->and(savedVideoUrls('en'))->toBe([VALID_VIDEO_URL])
        ->and(savedVideoUrls('nl'))->toBe([VALID_VIDEO_URL]);
}

it('saves the current locale before copying its content blocks', function (TestAction $action) {
    editPageWithVideos(['en' => [videoBlockState(VALID_VIDEO_URL)], 'nl' => [videoBlockState(VALID_VIDEO_URL)]])
        ->set('data.title', 'Changed')
        ->set('data.content_blocks', ['first' => videoBlockState(OTHER_VIDEO_URL)])
        ->callAction($action)
        ->assertHasNoErrors();

    expect(savedVideoUrls('en'))->toBe([OTHER_VIDEO_URL])
        ->and(savedVideoUrls('nl'))->toBe([OTHER_VIDEO_URL])
        ->and(TranslatablePage::sole()->getTranslations('title'))->toBe(['en' => 'Changed', 'nl' => 'Dutch']);
})->with('copy actions');

it('copies the content blocks of the locale that is shown', function (TestAction $action) {
    $component = editPageWithVideos(['en' => [videoBlockState(VALID_VIDEO_URL)], 'nl' => [videoBlockState(VALID_VIDEO_URL)]])
        ->set('activeLocale', 'nl');

    setVideoUrl($component, OTHER_VIDEO_URL)->callAction($action)->assertHasNoErrors();

    expect(savedVideoUrls('en'))->toBe([OTHER_VIDEO_URL])
        ->and(savedVideoUrls('nl'))->toBe([OTHER_VIDEO_URL]);
})->with('copy actions');

it('copies an image that was not saved yet', function (TestAction $action) {
    $component = editPageWithVideos(['en' => [videoBlockState(VALID_VIDEO_URL)], 'nl' => []]);
    $key = array_key_first($component->get('data.content_blocks'));

    $component
        ->set("data.content_blocks.{$key}.data.overlay_image", [UploadedFile::fake()->image('overlay.jpg', 1200, 675)])
        ->callAction($action)
        ->assertHasNoErrors();

    $page = TranslatablePage::sole();

    foreach (['en', 'nl'] as $locale) {
        $blockId = $page->getTranslation('content_blocks', $locale)[0]['data']['block_id'];
        expect($page->getMedia(VideoBlock::getName(), ['block' => $blockId]))->toHaveCount(1);
    }
})->with('copy actions');

it('does not save or copy invalid content blocks', function (TestAction $action) {
    $component = editPageWithVideos(['en' => [videoBlockState(VALID_VIDEO_URL)], 'nl' => [videoBlockState(VALID_VIDEO_URL)]])
        ->set('data.content_blocks', [
            'first' => videoBlockState(null),
            'second' => videoBlockState('https://example.com/not-a-video'),
        ])
        ->callAction($action)
        // all invalid blocks are reported at once:
        ->assertHasErrors([
            'data.content_blocks.first.data.embed_url',
            'data.content_blocks.second.data.embed_url',
        ]);

    assertNothingIsCopied($component);
})->with('copy actions');

it('does not save or copy when another field of the form is invalid', function (TestAction $action) {
    $component = editPageWithVideos(['en' => [videoBlockState(VALID_VIDEO_URL)], 'nl' => [videoBlockState(VALID_VIDEO_URL)]])
        ->set('data.title', null)
        ->set('data.content_blocks', ['first' => videoBlockState(OTHER_VIDEO_URL)])
        ->callAction($action)
        ->assertHasErrors(['data.title']);

    assertNothingIsCopied($component);
})->with('copy actions');

it('can validate the content blocks without the other fields of the form', function () {
    $component = editPageWithVideos(['en' => [], 'nl' => []])
        ->set('data.title', null)
        ->set('data.content_blocks', [
            'valid' => videoBlockState(VALID_VIDEO_URL),
            'first' => videoBlockState(null),
            'second' => videoBlockState('https://example.com/not-a-video'),
        ]);

    /** @var ContentBlocksField $field */
    $field = $component->instance()->form->getComponent(fn ($component): bool => $component instanceof ContentBlocksField, withActions: false);

    try {
        $field->validateContentBlocks();
    } catch (ValidationException $exception) {
        $invalidFields = array_keys($exception->errors());
    }

    expect($invalidFields ?? [])->toBe([
        'data.content_blocks.first.data.embed_url',
        'data.content_blocks.second.data.embed_url',
    ]);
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

it('can save and copy again while the other locale is not translated yet', function (TestAction $action) {
    $page = TranslatablePage::factory()->create([
        'code' => 'copy-before-translating-test',
        'title' => ['en' => 'English'],
        'slug' => ['en' => 'english'],
        'content_blocks' => ['en' => [videoBlockState(VALID_VIDEO_URL)]],
    ]);
    $openPage = fn (): Testable => Livewire::test(EditTranslatablePage::class, ['record' => $page->getRouteKey()]);

    // after copying, the other locale has content blocks, but its required title is still empty:
    $openPage()->callAction($action)->assertHasNoErrors();
    expect(savedVideoUrls('nl'))->toBe([VALID_VIDEO_URL]);

    $openPage()->set('data.title', 'Changed')->call('save')->assertHasNoErrors()->assertSet('activeLocale', 'en');
    expect($page->refresh()->getTranslations('title'))->toBe(['en' => 'Changed']);

    setVideoUrl($openPage(), OTHER_VIDEO_URL)->callAction($action)->assertHasNoErrors();
    expect(savedVideoUrls('en'))->toBe([OTHER_VIDEO_URL])
        ->and(savedVideoUrls('nl'))->toBe([OTHER_VIDEO_URL]);
})->with('copy actions');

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
