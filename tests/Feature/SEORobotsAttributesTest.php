<?php

use Filament\Schemas\Components\Component;
use Illuminate\Database\Eloquent\Model;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\Groups\SEOFields;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEONoFollowField;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Form\Fields\SEONoIndexField;
use Statikbe\FilamentFlexibleContentBlocks\Tests\Models\Page;
use Statikbe\FilamentFlexibleContentBlocks\Tests\Models\TranslatablePage;

/**
 * Recursively collects the classes of all components in a schema component.
 *
 * @return array<class-string>
 */
function collectComponentClasses(Component $component): array
{
    $classes = [];

    foreach ($component->getDefaultChildComponents() as $child) {
        $classes[] = $child::class;

        if ($child instanceof Component) {
            $classes = array_merge($classes, collectComponentClasses($child));
        }
    }

    return $classes;
}

it('returns the robots value for each flag combination', function (bool $noIndex, bool $noFollow, ?string $expected) {
    $page = Page::factory()->make(['seo_noindex' => $noIndex, 'seo_nofollow' => $noFollow]);

    expect($page->isSEONoIndex())->toBe($noIndex)
        ->and($page->isSEONoFollow())->toBe($noFollow)
        ->and($page->getSEORobots())->toBe($expected);
})->with([
    'index, follow' => [false, false, null],
    'noindex' => [true, false, 'noindex'],
    'nofollow' => [false, true, 'nofollow'],
    'noindex, nofollow' => [true, true, 'noindex, nofollow'],
]);

it('casts the robots flags to booleans and makes them mass-assignable', function (string $modelClass) {
    $model = new $modelClass;

    expect($model->isFillable('seo_noindex'))->toBeTrue()
        ->and($model->isFillable('seo_nofollow'))->toBeTrue();

    $model = $modelClass::factory()->create(['seo_noindex' => 1, 'seo_nofollow' => 0]);
    $model = $model->fresh();

    expect($model->seo_noindex)->toBeTrue()
        ->and($model->seo_nofollow)->toBeFalse();
})->with([
    'page' => [Page::class],
    'translatable page' => [TranslatablePage::class],
]);

it('defaults the robots flags to false in the database', function () {
    $page = Page::factory()->make();
    unset($page->seo_noindex, $page->seo_nofollow);
    $page->save();
    $page = $page->fresh();

    expect($page->seo_noindex)->toBeFalse()
        ->and($page->seo_nofollow)->toBeFalse()
        ->and($page->getSEORobots())->toBeNull();
});

it('does not show the robots toggles in the SEO fields by default', function () {
    $classes = collectComponentClasses(SEOFields::create());

    expect($classes)->not->toContain(SEONoIndexField::class)
        ->and($classes)->not->toContain(SEONoFollowField::class);
});

it('shows the robots toggles in the SEO fields when enabled', function () {
    $classes = collectComponentClasses(SEOFields::create(robots: true));

    expect($classes)->toContain(SEONoIndexField::class)
        ->and($classes)->toContain(SEONoFollowField::class);
});

it('treats missing robots columns as off, also when accessing missing attributes is prevented', function () {
    Page::factory()->create(['seo_noindex' => true, 'seo_nofollow' => true]);

    // Selecting without the robots columns behaves like a table where the migration has not run yet.
    Model::preventAccessingMissingAttributes();

    try {
        $page = Page::query()->select(['id'])->firstOrFail();

        expect($page->isSEONoIndex())->toBeFalse()
            ->and($page->isSEONoFollow())->toBeFalse()
            ->and($page->getSEORobots())->toBeNull();
    } finally {
        Model::preventAccessingMissingAttributes(false);
    }
});
