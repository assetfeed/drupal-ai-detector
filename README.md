# AI Detector for Drupal

Adds a check for AI writing to the CKEditor 5 toolbar, using the [AssetFeed AI content detector](https://assetfeed.com/ai-content-detector?utm_source=drupal-plugin&utm_medium=readme).

## Install

1. Run:
   ```sh
   composer require assetfeed/drupal-ai-detector
   drush en ai_detector
   ```
2. Open `/admin/config/content/ai-detector` and paste your [API key](https://assetfeed.com/api-keys?utm_source=drupal-plugin&utm_medium=readme). Or in `settings.php`:
   ```php
   $config['ai_detector.settings']['api_key'] = getenv('ASSETFEED_API_KEY');
   ```
3. In **Text formats and editors**, drag **Check for AI writing** into the toolbar.
4. In **People, Permissions**, give your editors **Check text for AI writing**.

## What you get

- A bar under the editor shows the AI share and has its own check button.
- Marks: orange is likely AI, amber unsure, green likely human.
- Checking leaves the body, revisions and undo history alone.
- Your key is added on the server, so the browser never sees it.

## Tested

- Run live on Drupal 11.4, PHP 8.4, Chrome, Full HTML format, against the real API.
- Needs Drupal 10.3+ or 11 and PHP 8.3+. English only, 50 words minimum.
- Not tried: Drupal 10, MySQL, PostgreSQL, path-prefix multilingual sites, other browsers.

## Security

`POST /ai-detector/check` only: needs the `use ai detector` permission and the `X-CSRF-Token` from `/session/token`.

## Links

[Plans](https://assetfeed.com/pricing?utm_source=drupal-plugin&utm_medium=readme) · [Privacy policy](https://assetfeed.com/privacy-policy?utm_source=drupal-plugin&utm_medium=readme) · [API keys](https://assetfeed.com/api-keys?utm_source=drupal-plugin&utm_medium=readme)

## Development

```sh
cd web && ../vendor/bin/phpunit -c modules/contrib/ai_detector/phpunit.xml.dist --bootstrap core/tests/bootstrap.php modules/contrib/ai_detector/tests
npm install && npm run build
```

MIT licence. Toolbar icon from [Lucide](https://lucide.dev) (ISC).
