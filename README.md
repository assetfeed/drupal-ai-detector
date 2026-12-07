# AI detector for Drupal

A CKEditor 5 button for Drupal that checks the text for AI writing with the [AssetFeed AI content detector](https://assetfeed.com/ai-content-detector?utm_source=drupal-ai-detector&utm_medium=readme). The answer comes back as marks beside the passages (orange: likely AI, amber: unsure, green: likely human) and a bar under the editor with the share of AI text.

- Works in any text format that uses CKEditor 5.
- The check never changes the body, its revisions or the undo history: marks are drawn in a separate layer.
- The text goes to your Drupal site, which adds the API key. The key never reaches the browser.

## Install

```sh
composer require assetfeed/drupal-ai-detector
drush en ai_detector
```

Then:

1. Open **Configuration, Content authoring, AI detector** (`/admin/config/content/ai-detector`) and enter the API key from [assetfeed.com/api-keys](https://assetfeed.com/api-keys?utm_source=drupal-ai-detector&utm_medium=readme).
2. Open **Configuration, Content authoring, Text formats and editors**, edit a format and drag **Check for AI writing** into the toolbar.
3. On **People, Permissions**, give the roles that may run checks the **Check text for AI writing** permission.

Drupal 10.3+ or 11, PHP 8.3+. English text only, at least 50 words. A check costs 1 credit per 100 words; free accounts include 100 credits per month.

## Settings

- `ai_detector.settings:api_key`: set in the form (a password field; the saved key is never printed back, leave it empty to keep it). Can also be set in `settings.php`: `$config['ai_detector.settings']['api_key'] = getenv('ASSETFEED_API_KEY');`.
- `ai_detector.settings:endpoint`: empty by default (AssetFeed's API). Only for `settings.php` or config, for a proxy or tests.
- Permissions: `use ai detector` (run checks), `administer ai detector` (set the key).

The button posts to `/ai-detector/check`: POST only, `use ai detector` permission, and the `X-CSRF-Token` header from `/session/token`.

## Tested

- Drupal 11.4 (Standard profile, SQLite), PHP 8.4, Chrome (headless), CKEditor 5 as bundled with Drupal, Full HTML format.
- Live: button and bar, marks and hover card from a stub answer (the stub log showed the text and the `X-Api-Token` header), body, revisions and DB row unchanged after a check, route refusals (anonymous, no permission, no or wrong CSRF token, GET), one real API check.
- PHPUnit kernel tests (no network, stubbed HTTP client): `cd web && ../vendor/bin/phpunit -c modules/contrib/ai_detector/phpunit.xml.dist --bootstrap core/tests/bootstrap.php modules/contrib/ai_detector/tests`.
- Not tested: Drupal 10, MySQL/PostgreSQL, multilingual sites with a path prefix, other browsers, several CKEditor fields on one page.
- The toolbar item sits in the "show more items" menu when the toolbar is full; the bar under the editor always has its own **Check for AI writing** button.

## Privacy

The text of the checked field is sent to AssetFeed's API from your server. Checks made with an API key are not saved to a check history ([privacy policy](https://assetfeed.com/privacy-policy?utm_source=drupal-ai-detector&utm_medium=readme)). The score is an estimate, not proof.

## Development

`js/src/vendor/ckeditor5-ai-detector.js` is the built CKEditor 5 plugin from [ai-detector-plugins](https://github.com/assetfeed/ai-detector-plugins) (`packages/ckeditor5`). `npm install && npm run build` bundles it with `js/src/index.js` into `js/build/aiDetector.js`, which is committed.

## Licence

MIT. The toolbar icon is from [Lucide](https://lucide.dev) (ISC).
