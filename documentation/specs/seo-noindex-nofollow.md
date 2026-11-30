# Spec: SEO noindex and nofollow fields

Status: draft
Related: `laravel-filament-flexible-content-block-pages/documentation/specs/seo-noindex-nofollow.md`
(that package's Page model and controller use these fields)

## Goal

Editors can hide a single record from search engines (`noindex`) and stop search engines from
following its links (`nofollow`) from the SEO tab. This package provides the model contract, trait,
form fields and translations. Rendering the robots meta tag happens in the frontend: the pages
package, or a project's own controller.

## Non-goals

- Excluding records from the sitemap. Keep this separate (decided out of scope).
- Per-locale robots values. The fields are not translatable: whether a page should be indexed
  belongs to the page, not to one of its translations.
- A free-text robots field (`noarchive`, `max-snippet`, ...).

## Backwards compatibility

The fields are **opt-in**. A project that already uses `HasSEOAttributes` and `SEOFields` must keep
working without a migration. That rules out:

- adding the columns to `HasSEOAttributesTrait` (filling them would fail on tables that lack the
  columns), and
- adding the toggles to `SEOFields::create()` by default (saving the form would fail for the same
  reason).

So the robots fields get their own contract and trait, and `SEOFields` only shows them when asked.

## Data model

Two columns on the model's table:

| Column         | Type      | Default | Nullable |
|----------------|-----------|---------|----------|
| `seo_noindex`  | `boolean` | `false` | no       |
| `seo_nofollow` | `boolean` | `false` | no       |

Update both default page migration stubs (`create_default_pages_table.php.stub`,
`create_default_translatable_pages_table.php.stub`) and the test migrations in `tests/database/migrations`,
placed next to the other SEO columns.

## Model

### Contract: `Models\Contracts\HasSEORobotsAttributes`

```php
/**
 * @property bool $seo_noindex
 * @property bool $seo_nofollow
 */
interface HasSEORobotsAttributes
{
    public function isSEONoIndex(): bool;

    public function isSEONoFollow(): bool;

    /**
     * Returns the value for the robots meta tag, e.g. "noindex, nofollow",
     * or null when both are off so the frontend keeps its default.
     */
    public function getSEORobots(): ?string;
}
```

### Trait: `Models\Concerns\HasSEORobotsAttributesTrait`

- `initializeHasSEORobotsAttributesTrait()`: `mergeFillable(['seo_noindex', 'seo_nofollow'])`, and
  `mergeCasts()` both to `boolean`.
- `isSEONoIndex()` / `isSEONoFollow()` read the raw attributes (`getAttributes()[...] ?? false`), not
  `$this->seo_noindex`. A table without the columns (migration not run yet) or a query that selects
  other columns then counts as off, instead of throwing a `MissingAttributeException` when
  `Model::preventAccessingMissingAttributes()` is on (added in v4.4.1).
- `getSEORobots()` returns `null` when neither flag is set. Otherwise it returns the set flags in a fixed order:
  `noindex`, `nofollow`, `noindex, nofollow`. It never returns `index` or `follow`, because those are
  the defaults and the robots tag would only add noise.

There is no translated variant of the trait (see Non-goals).

## Form fields

Two new fields in `Filament\Form\Fields`, following the `CodeField` / `ParentField` pattern
(`create()` factory, `FIELD` constant, translated label and helper text):

- `SEONoIndexField` extends `Filament\Forms\Components\Toggle`, field `seo_noindex`
- `SEONoFollowField` extends `Filament\Forms\Components\Toggle`, field `seo_nofollow`

Both use `->default(false)` and `->helperText(trans(...))`. They don't use `addsTranslatableHint()`.

### `SEOFields` group

Add an opt-in parameter. Keep the existing positional parameters unchanged:

```php
public static function create(int $columns = 1, bool $translatableImage = false, bool $robots = false): Grid
```

When `$robots` is `true`, append both toggles after `SEOImageField`, inside a `Grid::make(2)` so they
sit side by side. Order: noindex first, nofollow second.

## Translations

Add flat keys to `resources/lang/{en,nl,fr}/filament-flexible-content-blocks.php` next to the other
`seo_*` keys. The helper text has to explain the effect to a non-technical editor and say when to use
the option.

| Key | en | nl | fr |
|---|---|---|---|
| `form_component.seo_noindex_lbl` | Hide from search engines | Verbergen voor zoekmachines | Masquer des moteurs de recherche |
| `form_component.seo_noindex_help` | Search engines such as Google will not show this page in their search results. Visitors with the link can still open the page. If the page is already listed, it disappears once the search engine visits the page again, which can take a few days to weeks. | Zoekmachines zoals Google tonen deze pagina niet in hun zoekresultaten. Bezoekers met de link kunnen de pagina nog steeds openen. Staat de pagina al in de zoekresultaten, dan verdwijnt ze pas nadat de zoekmachine de pagina opnieuw bezocht heeft. Dat kan enkele dagen tot weken duren. | Les moteurs de recherche comme Google n'afficheront pas cette page dans leurs résultats. Les visiteurs qui ont le lien peuvent toujours l'ouvrir. Si la page apparaît déjà dans les résultats, elle disparaîtra après le prochain passage du moteur de recherche, ce qui peut prendre de quelques jours à quelques semaines. |
| `form_component.seo_nofollow_lbl` | Don't follow links on this page | Links op deze pagina niet volgen | Ne pas suivre les liens de cette page |
| `form_component.seo_nofollow_help` | Search engines will not follow the links on this page to find other pages, and the links pass on no ranking value. This is rarely needed: only use it when the page links to content you don't want to vouch for. | Zoekmachines volgen de links op deze pagina niet om andere pagina's te vinden, en de links geven geen waarde door voor de ranking. Dit is zelden nodig: gebruik het enkel als de pagina linkt naar inhoud waar je niet voor wil instaan. | Les moteurs de recherche ne suivront pas les liens de cette page pour découvrir d'autres pages, et ces liens ne transmettront aucune valeur de référencement. C'est rarement nécessaire : à utiliser uniquement si la page renvoie vers du contenu que vous ne souhaitez pas cautionner. |

## Tests (Pest)

- `getSEORobots()` returns `null`, `noindex`, `nofollow` and `noindex, nofollow` for the four flag combinations.
- The flags are cast to `bool` and are mass-assignable.
- `SEOFields::create()` without `$robots` does not contain the toggles. With `$robots: true` it does.

Add the trait to the test `Page` / `TranslatablePage` models and add the columns to their factories
(default `false`).

## Documentation

- README: add the contract/trait to the list of model attributes, and show how to enable the fields
  with `SEOFields::create(robots: true)` plus the migration columns.
- Explain that the package only stores the flags: the frontend has to output them, e.g.
  `SEOMeta::setRobots($model->getSEORobots())` when it isn't `null`.
- CHANGELOG entry (minor version: new, opt-in feature).
