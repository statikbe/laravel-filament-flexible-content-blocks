<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\CallToActionBlock;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\CardsBlock;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\CollapsibleGroupBlock;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\HtmlBlock;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\ImageBlock;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\QuoteBlock;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\TemplateBlock;
use Statikbe\FilamentFlexibleContentBlocks\ContentBlocks\TextImageBlock;
use Statikbe\FilamentFlexibleContentBlocks\Tests\Models\TranslatablePage;

beforeEach(function () {
    setupDefaultContentBlocks();
    config(['filament-flexible-content-blocks.theme' => 'filament']);
});

it('renders the default blocks with their hook class', function (string $blockClass, array $data, string $hookClass) {
    $html = Blade::renderComponent(new $blockClass(new TranslatablePage, $data));

    expect($html)->toContain('content-block content-block--'.$hookClass);
})->with([
    'call to action' => [CallToActionBlock::class, ['title' => 'Title', 'text' => '<p>x</p>'], 'call-to-action'],
    'cards' => [CardsBlock::class, ['grid_columns' => 2, 'cards' => [['title' => 'Card', 'text' => 'x']]], 'cards'],
    'collapsible group' => [CollapsibleGroupBlock::class, ['collapsible_items' => [['title' => 'Item', 'text' => '<p>x</p>']]], 'collapsible-group'],
    'html' => [HtmlBlock::class, ['content' => '<p>x</p>'], 'html'],
    'image' => [ImageBlock::class, ['image_title' => 'Image'], 'image'],
    'quote' => [QuoteBlock::class, ['quote' => 'A quote'], 'quote'],
    'text image' => [TextImageBlock::class, ['text' => '<p>x</p>'], 'text-image'],
]);

it('applies the background colour to blocks that support it', function (string $blockClass, array $data) {
    $html = Blade::renderComponent(new $blockClass(new TranslatablePage, [...$data, 'background_colour' => 'primary']));

    expect($html)->toContain('content-block_bg--primary');
})->with([
    'call to action' => [CallToActionBlock::class, ['title' => 'Title']],
    'collapsible group' => [CollapsibleGroupBlock::class, ['collapsible_items' => [['title' => 'Item', 'text' => '<p>x</p>']]]],
]);

it('wraps the template block with its hook class', function () {
    View::addNamespace('filament-theme-test', sys_get_temp_dir().'/filament-theme-test-views');
    @mkdir(sys_get_temp_dir().'/filament-theme-test-views');
    file_put_contents(sys_get_temp_dir().'/filament-theme-test-views/template.blade.php', 'template content');

    $html = Blade::renderComponent(new TemplateBlock(new TranslatablePage, ['template' => 'filament-theme-test::template']));

    expect($html)->toContain('content-block content-block--template')
        ->and($html)->toContain('template content');
});
