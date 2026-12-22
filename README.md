# Translate by FriendsOfFlarum

[![MIT license](https://img.shields.io/badge/license-MIT-blue.svg)](https://github.com/FriendsOfFlarum/translate/blob/main/LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/fof/translate.svg)](https://packagist.org/packages/fof/translate) [![Total Downloads](https://img.shields.io/packagist/dt/fof/translate.svg)](https://packagist.org/packages/fof/translate) [![OpenCollective](https://img.shields.io/badge/opencollective-fof-blue.svg)](https://opencollective.com/fof/donate)

A [Flarum](https://flarum.org) extension. Click-to-translate for posts, discussion titles and polls, powered by DeepL, Google Translate, or any AI provider set up in Flarum's [AI extension](https://docs.flarum.org/extensions/ai) (Anthropic, OpenAI, Gemini, a model you run yourself, and more).

This is the successor to `ianm/translate`. If you are coming from it, read [Upgrading from ianm/translate](#upgrading-from-ianmtranslate) before installing.

## Features

- A **Translate** button on posts, discussion titles and [fof/polls](https://github.com/FriendsOfFlarum/polls) polls (when fof/polls is installed). The translation appears only for the reader who asked for it.
- With a single target language the button names it ("Translate to English"). When the reader may translate into more than one language, it opens a language menu ("Translate from Chinese"). Content already in the reader's own language gets no button.
- **Translate a whole discussion at once:** the translate button under a discussion's title translates the title and every post on the page that isn't in the reader's language. Already-translated posts arrive in one request; the rest are translated a few at a time. **Show original** reverts the whole discussion.
- Translations are cached in the database. Only the first request for a given post and language goes to the translation service. Later requests are served from the cache.
- Post and discussion title languages are detected locally when content is saved. Detection makes no API calls.
- Editing a post, renaming a discussion or updating a poll marks its cached translations as stale. They are re-translated the next time someone asks. Nothing is re-translated in the background.
- Translations that a human edited in `ianm/translate` are kept and never overwritten automatically.
- A glossary of terms that are never translated, such as your forum or product name.
- Formatting (Markdown, BBCode, mentions, code) is preserved. Developers can protect custom BBCode too.
- Per-user rate limiting to keep provider costs under control.
- A **Usage** tab for admins: how many translations readers ask for, into which languages, and the posts and discussions in most demand.
- Works with [flarum/gdpr](https://github.com/flarum/gdpr) (data export and erasure) and [flarum/audit](https://github.com/flarum/audit) (admin actions are logged).

## Installation

Install with composer:

```sh
composer require fof/translate:"*"
php flarum migrate
php flarum cache:clear
```

Then enable **FoF Translate** in the admin panel, select a driver and enter its settings.

Composer may ask whether you trust `php-http/discovery` to run code. The DeepL SDK depends on it. Answering `y` is safe, and so is `n`: Flarum already provides the HTTP client the plugin would otherwise install. To answer once for good:

```sh
composer config allow-plugins.php-http/discovery true
```

## Updating

```sh
composer update fof/translate --with-dependencies
php flarum migrate
php flarum cache:clear
```

### Updating from the Claude, OpenAI or Ollama driver

These drivers became the [AI](#ai) driver, which translates through Flarum's AI extension. The update switches a forum that used one of them to the AI driver, and deletes their settings, API keys included. Until you set up a connection and the Translate feature on the AI extension's page, nothing is translated. The `FOF_TRANSLATE_CLAUDE_API_KEY`, `FOF_TRANSLATE_OPENAI_API_KEY`, `FOF_TRANSLATE_OPENAI_BASE_URL` and `FOF_TRANSLATE_OLLAMA_API_KEY` environment variables are no longer read. Cached translations are kept.

## Uninstalling

Disabling the extension keeps all of its data. Uninstalling with **purge** from the admin panel removes everything fof/translate stores: the cached translations, the usage counts, the detected languages on posts and discussions, its permission grants, and every `fof-translate.*` setting, including API keys saved in the settings. API keys supplied through environment variables are not stored, so they are unaffected. Settings and grants left by `ianm/translate` are not touched.

## Configuration

Open the extension's settings page in the admin panel. Nothing is translated until a **translation driver** is selected and configured.

### Drivers

| Driver | Best for | Settings |
| --- | --- | --- |
| **AI** (recommended) | Highest translation quality, context-aware, with any provider the AI extension connects to | English variant, German variant, timeout. The provider, model and token limits are set on the AI extension's page. |
| **DeepL** | Dedicated machine translation with glossaries | API key, formality, English variant, Portuguese variant, model type, glossaries |
| **Google Translate** (free, unofficial) | Trying the extension out, small forums | None |

#### AI

The AI driver translates through Flarum's bundled [AI extension](https://docs.flarum.org/extensions/ai) (`flarum/ai`, Flarum 2.1 and later), and is offered only while that extension is enabled. It replaces the Claude, OpenAI and Ollama drivers of earlier versions.

1. Enable the **AI** extension and add a connection on its **Connections** tab: Anthropic, OpenAI, Gemini, Ollama, an OpenAI-compatible server or another provider it supports.
2. On its **Features** tab, turn on **Translate**. Choose its connection and model there, and optionally a daily token limit, temperature and longest reply.
3. On its **Permissions** tab, grant **Use AI: Translate** to the groups that should translate. Readers need it as well as *Translate content* below; without it, they see no translate button. Calls count against the AI extension's per-member and guest daily limits.
4. Select **AI** as the translation driver here.

Its own settings:

- **English variant:** British (default) or American English.
- **German variant:** informal *du* (default), or Swiss Standard German.
- **Timeout:** in seconds (default 60).

#### DeepL

- **Formality:** default, prefer formal or prefer informal, for the languages that support it.
- **English variant:** American (default) or British English.
- **Portuguese variant:** European or Brazilian Portuguese.
- **Model type:** higher quality (default) or faster.
- **Glossaries:** pick a glossary from your DeepL account for each language pair it covers.

#### Google Translate (free, unofficial)

- **No settings:** it uses Google Translate's free web endpoint, so no account or API key is needed.
- **Best-effort:** it is unofficial. Google may rate-limit or block busy servers, and translation quality is below the AI driver's. It suits trying the extension out, or small forums.
- **Formatting is verified:** Markdown structure, code, links and mentions are checked after every translation. A translation that cannot be verified is retried in smaller parts, and is never stored if it still fails.

### API keys

You can enter the DeepL API key on the settings page or set it as the `FOF_TRANSLATE_DEEPL_API_KEY` environment variable on the server. The environment variable takes precedence, and the admin field is hidden while it is set. The legacy `IANM_TRANSLATE_DEEPL_API_KEY` variable from `ianm/translate` is still honoured.

The AI driver has no key of its own: the AI extension holds the keys of its connections, which can also be set in `config.php`.

### Other settings

The settings page has a **Translation** tab, a **Language detection** tab and a [**Usage**](#usage) tab, with the permissions on a tab of their own.

| Setting | Default | Description |
| --- | --- | --- |
| Allow translating into any language | On | Everyone who may translate can pick any forum language, not only their own. |
| Languages offered to readers | Forum languages | Also offer the reader's browser language, even when the forum has no language pack for it. See [Browser language](#browser-language). |
| Post translation display | Below the original | Choose where a translated post appears after a reader clicks Translate. **Replace the original** displays one version at a time. Use **Show original** to quote the original wording or preview its post mentions. |
| Use native language names | Off | Show language names in their own language (Deutsch, 日本語) instead of the reader's. |
| Minimum length for language detection | 10 | Content shorter than this many characters is treated as unknown language. |
| Translations per minute | 30 | How many translations each user (or guest IP address) may request per minute. |
| Glossary | Empty | Terms that are never translated. |

### Browser language

With **Languages offered to readers** set to **Forum languages and the reader's browser language**, a reader whose browser prefers Polish can translate into Polish on a forum that only has English installed.

- The browser language then counts as the reader's own: content in it gets no translate button, and content in the forum's language does.
- A reader who has chosen a forum language themselves keeps that one, and their browser language is not offered.
- Only the browser's first language is used, and only if the translation service supports it. When the forum has a language pack for another variant of it (`pt-BR` for a `pt-PT` browser), that one is used.
- Traditional and Simplified Chinese are not told apart: the service is asked for "Chinese", which usually means Simplified.
- The AI driver offers a fixed list of common languages, as a model has no list to ask for. DeepL and Google report theirs on the first translation; until then the same fixed list is used.
- It applies even when **Allow translating into any language** is off.
- The browser reports its own language, so anyone who may translate can request any language the service supports. Each new language is another paid translation of a post; **Translations per minute** limits how fast.

### Permissions

| Permission | Default | Description |
| --- | --- | --- |
| Translate content (`fof-translate.translate`) | Guest | Translate into the reader's current forum language, and into their [browser language](#browser-language) when that is offered. |
| Translate into any forum language (`fof-translate.translateAnyLanguage`) | Moderator | Pick any forum language the driver supports. |
| Refresh cached translations (`fof-translate.refresh`) | Admin only | Force a fresh translation even when the cached one is current. Human-edited translations are never replaced. |

While **Allow translating into any language** is on (the default), everyone with *Translate content* can also translate into any forum language. When it is off, readers without *Translate into any forum language* get a direct button when a translation into their current language is available, or a menu of two when a different browser language is offered as well. Administrators and groups with that permission, including moderators by default, can still see the language menu. Check the reader-facing behavior with a regular member or guest account.

## Usage

The **Usage** tab shows, for the last 7 days, 30 days or 12 months:

- **Requests:** how often readers chose to translate something. Translating a whole discussion is one request, for the discussion.
- **New translations:** how many translations the service made, and the share served from the cache instead.
- **Most requested languages**, marking those without an enabled language pack.
- **Most requested posts**, counting only the post's own translate button, and **most translated discussions**, counting translations of the whole discussion.

What to know about the figures:

- Counting starts when this version is installed. Translations already in the cache are shown as a total.
- Showing a translation again without reloading the page is not another request, and neither is refreshing one. A reader who asks again on a later visit is counted again.
- Failed translations are not counted, except that translating a whole discussion counts as soon as it is requested.
- The figures are indicative: anyone who may translate can add to them by asking repeatedly, up to **Translations per minute**.
- Only daily totals are stored, never who asked. Totals older than 12 months are deleted daily by `fof:translate:prune-usage`, which needs [Flarum's scheduler](https://docs.flarum.org/scheduler).
- Posts and discussions you may not see, such as private ones, are left out of the lists but included in the totals.

With [flarum/statistics](https://github.com/flarum/statistics) enabled, its dashboard widget also shows **Post translations**: posts translated into a language for the first time, including before the update.

For the tokens the AI driver uses, see the AI extension's own **Usage** tab.

## Privacy and auditing

### Where content goes

When someone asks for a translation, the text of that post, title or poll is sent to the driver's service: DeepL, Google, or the provider of the connection the AI extension uses for its Translate feature. Post translations can also include the discussion title. Post and title translations can include an excerpt of the opening post. A gateway can forward this content to its upstream model provider. The extension does not include the reader's or author's account details. Language detection runs on your server.

Forum content can contain personal information even when the request includes no account details. Before enabling a hosted driver, check the terms and data processing options for your exact service and plan, including any upstream provider behind a gateway. Describe the service and the content it receives in your forum's privacy policy.

The Google Translate driver uses the unofficial web endpoint. If you need the terms and data processing options of a contracted API, choose a different driver. For DeepL, check the terms for your API plan, including its rules for processing personal information. [DeepL privacy policy](https://www.deepl.com/en/privacy)

### flarum/gdpr

With [flarum/gdpr](https://github.com/flarum/gdpr) enabled:

- **Data export** includes the translations of the user's posts and discussion titles, with the language detected for each.
- **Deletion** removes the translations of the posts, discussions and polls deleted with the user's content.
- **Anonymization** keeps the translations, because it keeps the content they translate.

### flarum/audit

With [flarum/audit](https://github.com/flarum/audit) enabled, these actions are logged. Ordinary translation requests are not.

| Action | Logged when |
| --- | --- |
| `fof_translate.post_translation_refreshed`, `fof_translate.discussion_translation_refreshed`, `fof_translate.poll_translation_refreshed` | Someone with *Refresh cached translations* forces a fresh translation. |
| `fof_translate.driver_tested` | An admin tests a driver from the settings page. The entry records whether the test worked. |
| `fof_translate.language_detection_run` | Language detection runs from the admin panel or `fof:translate:detect`. |
| `fof_translate.translations_pruned` | `fof:translate:prune` runs. A `--dry-run` is not logged. |
| `fof_translate.translations_repaired` | `fof:translate:repair-xml --fix` runs. |

flarum/audit logs changes to the driver settings as ordinary setting changes, without their values, so API keys never reach the log.

## Upgrading from ianm/translate

`fof/translate` takes over the database tables of `ianm/translate`. Your cached translations stay in place and are served without being translated again.

> **Warning**
> Remove `ianm/translate` with Composer only. Do **not** use the admin panel's uninstall/purge option for it. Purging runs its down-migrations, which delete the translation tables and every cached translation.

1. Upgrade your forum to Flarum 2.x.
2. Remove the old extension:
   ```sh
   composer remove ianm/translate
   ```
3. Install the new one:
   ```sh
   composer require fof/translate:"*"
   ```
4. Enable **FoF Translate** in the admin panel.
5. Run the migrations and clear the cache:
   ```sh
   php flarum migrate
   php flarum cache:clear
   ```
6. Check the driver on the settings page. The DeepL and free Google Translate drivers carry over automatically. The OpenAI driver becomes the AI driver: set it up as in [AI](#ai).

The migrations only copy data. They never change or delete what `ianm/translate` left behind, and running them again does nothing.

### What carries over

- Cached post, discussion title, poll and poll option translations
- Detected post and discussion languages
- Settings, including the selected driver (DeepL or the free Google Translate driver; OpenAI becomes the AI driver), the DeepL API key, DeepL glossary mappings, the glossary, and the English and German variants
- Permission grants: *translate into own language*, *translate into all languages* and *refresh translations*

### Behaviour change: target languages

`ianm/translate` 1.x only ever offered the reader's current language, because of a bug. To limit regular readers to their own language in `fof/translate`, turn off **Allow translating into any language** leave **Languages offered to readers** on **Forum languages**, and check which groups hold *Translate into any forum language*. See [Permissions](#permissions) for the administrator and moderator defaults.

## Console commands

| Command | Description |
| --- | --- |
| `php flarum fof:translate:detect` | Detects the language of existing posts and discussion titles locally. Makes no API calls. |
| `php flarum fof:translate:prune` | Deletes translations into the content's own language, and poll translations whose poll no longer exists. |
| `php flarum fof:translate:prune-usage` | Deletes [usage](#usage) counts older than 12 months. Runs daily through Flarum's scheduler. |
| `php flarum fof:translate:repair-xml` | Finds post translations with corrupted formatting, such as those produced by the DeepL bug in `ianm/translate`, and marks them for re-translation. |

**`fof:translate:detect`**

Posts and discussion titles are detected automatically when they are saved, so this is only needed for content written before the extension was enabled (for example after upgrading from `ianm/translate`). Without options it processes both posts and discussions that have never been checked. Content too short to classify (shorter than the *short content length* setting) is assumed to be in the language its author uses the forum in, which is their chosen locale or the forum default. Content that remains ambiguous, or that has no text at all, is recorded as undetermined and skipped on later runs unless `--force` is used. Polls need no backfill because their language is detected when displayed.

If the full text of a post with one formatted table is ambiguous, post detection can retry using the surrounding prose. The command `php flarum fof:translate:detect --posts --force` rechecks all posts and can overwrite languages learned from translation providers.

The same backfill can be run from the admin panel: **FoF Translate → Language detection** shows how much content is still unchecked and runs the detection in batches with a progress bar.

| Option | Description |
| --- | --- |
| `--posts` | Only posts |
| `--discussions` | Only discussions |
| `--force` | Re-detect content that already has a language |
| `--chunk=500` | Rows per batch |

**`fof:translate:prune`**

| Option | Description |
| --- | --- |
| `--dry-run` | Only count what would be deleted |

**`fof:translate:repair-xml`** runs as a dry run unless you pass `--fix`.

| Option | Description |
| --- | --- |
| `--fix` | Mark corrupted rows for re-translation |
| `--chunk=100` | Rows per batch |
| `--ids=` | Comma-separated `post_translations` IDs to check |
| `--provider=` | Only rows from this provider, for example `deepl` |
| `--since=` | Only rows updated on or after this date (`Y-m-d`) |

## For developers

### Adding a translation driver

Implement `FoF\Translate\Driver\TranslationDriver` and register it from your extension's `extend.php`:

```php
return [
    (new FoF\Translate\Extend\TranslationDriver())
        ->add(Acme\LibreTranslate\LibreTranslateDriver::class),
];
```

The interface:

| Method | Purpose |
| --- | --- |
| `static name(): string` | Machine name. Used as the `fof-translate.driver` setting value, the `fof-translate.{name}.*` settings keys and the `FOF_TRANSLATE_{NAME}_API_KEY` environment variable. |
| `isConfigured(): bool` | Whether all required settings are present. No network calls. |
| `translate(TranslationRequest $request): TranslationResult` | Translates `$request->text` into `$request->targetLanguage`. Return the detected source language in the result when the provider reports one. Throw `TranslationFailedException` on failure. |
| `targetLanguages(): array` | Lower-case ISO 639-1 codes the driver can translate into. The result is cached. |
| `settingsFields(): array` | Admin fields keyed by setting suffix: `['type' => 'string'\|'password'\|'url'\|'number'\|'select'\|'switch', 'required' => bool, 'options' => [...]]`. The admin page renders them automatically. No network calls. |

The text you receive has protected markup replaced by placeholders. Return every placeholder unchanged. Drivers are only resolved when a translation is requested, so constructors must not make network calls. The `FoF\Translate\Driver\Concerns\ResolvesApiKey` trait gives your driver the same environment-variable and setting lookup as the bundled drivers.

`$request->actor` is the reader who asked for the translation, or `null` for the forum's own work such as a console command. Two optional interfaces cover drivers configured elsewhere, as the AI driver is:

| Interface | Purpose |
| --- | --- |
| `UncachedStatus` | The driver's configuration lives outside its `fof-translate.{name}.*` settings, so its status and target languages are never cached. Both must stay cheap and offline. |
| `RestrictsActors` | `allows(User $actor): bool` has a say over who may translate, on top of the *Translate content* permission. |

### Protecting custom markup

Use the `TranslationProtection` extender to keep your extension's BBCode away from the translator:

```php
return [
    (new FoF\Translate\Extend\TranslationProtection())
        // Keep the [callout] tags, translate the text inside them
        ->protectBBCodeSelectively('callout', 'callout')
        // Keep [code-sample]...[/code-sample] and everything inside it as-is
        ->protectBBCodeFully('code-sample', 'code-sample')
        // Keep a self-closing tag such as [product-card id=12]
        ->protectSelfClosingBBCode('product-card', 'product-card'),
];
```

For anything else, `addProtectionRule(string $name, string $pattern, string $type = 'full', ?callable $processor = null)` takes a regular expression. With type `full` the whole match is protected. With type `selective`, capture groups 1 and 3 are protected and group 2 is translated. Your rules run after the built-in ones, and registering an existing name replaces that rule.

## Links

- [![OpenCollective](https://img.shields.io/badge/donate-friendsofflarum-44AEE5?style=for-the-badge&logo=open-collective)](https://opencollective.com/fof/donate)
- [Flarum Discuss post](https://discuss.flarum.org/d/40234)
- [Source code on GitHub](https://github.com/FriendsOfFlarum/translate)
- [Report an issue](https://github.com/FriendsOfFlarum/translate/issues)
- [Download via Packagist](https://packagist.org/packages/fof/translate)

An extension by [FriendsOfFlarum](https://github.com/FriendsOfFlarum).
