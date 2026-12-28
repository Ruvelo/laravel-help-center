# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.4.0] - 2026-12-28

### Added

- The help center can sit inside your own layout, in your colours, with no views to publish: `HELP_CENTER_LAYOUT` and `HELP_CENTER_SECTION` (or the shared `RUVELO_LAYOUT` and `RUVELO_SECTION`) name your layout and its section, `HELP_CENTER_HEAD_SECTION` puts the styles and head tags in your `<head>`, and the `--ruvelo-*` CSS variables carry your colours, font and radius. An editor page your layout fails to render falls back to the help center's own. The `<x-help::articles>` widget takes the same colours. Without them nothing changes.

### Changed

- `layout` and `section` in the config are now `layout.view` and `layout.section`. A config published before keeps working as it is.
- The last classes without the `hc-` prefix are renamed (`num`, `is-sub`, `is-active` are now `hc-num`, `hc-sub`, `hc-active`), and the help center's own page is `help::standalone`, with `help::layout` choosing between it and yours. Views you published keep working as they were, inside your layout too (their own `embedded.blade.php` is used); to use the new settings with them, publish them again.

## [1.3.0] - 2026-12-26

### Fixed

- Search was case-sensitive on PostgreSQL (its `like` is), so "refund" didn't find "Refunds". It now uses `ilike` there, matching SQLite, MySQL and MariaDB.
- Search highlighting could mark text inside an HTML entity: "Tom & Jerry" searched for "amp" showed `Tom &<mark>amp</mark>; Jerry`. Snippets are now split on the matches first and each part escaped, so only real text is marked.

### Added

- Translations: every string on the public pages, the feedback box, the widget and the search script reads from `lang/en/help.php` (`__('help::help.…')`). Publish with `--tag=help-center-lang`. English output is unchanged.
- `headline`, `contact.label`, `contact.text` and `wiki.label` now default to `null`, which uses the translated text (the same English as before).
- An opt-in honeypot on the feedback comment form: `feedback.honeypot` names a hidden field, and posts that fill it are answered as usual but stored nowhere. Off by default.
- Content Security Policy: inline `<style>` and `<script>` tags carry the Vite nonce when one is set, and the editor's delete confirmations no longer use inline `onsubmit` handlers (`data-hc-confirm` instead).
- A warning in the log when `mcp.enabled` is on but `laravel/mcp` isn't installed, instead of silently serving nothing.
- CI: PHP 8.5, a weekly run, and the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 17.

## [1.2.1] - 2026-12-03

### Security

- With laravel-wiki 1.3 or later, wiki pages that only signed-in members or chosen people may read (in a private or members space, or made members-only or private themselves) were shown to anyone in the help center once an editor listed them in a category: in the category, the menu, search and suggestions, and at their own `/help/categories/{category}/wiki/{page}` address. The help center now asks the wiki what a guest may read (its `visibleTo` scope) and shows only that; those pages answer 404, for every reader. On a wiki with spaces but no way to ask, no wiki page is shown at all.

### Fixed

- A category listing a wiki space (`space:`) failed with a TypeError on laravel-wiki 1.3. The space is now looked up by slug or name and its public pages listed; a name that matches no space still works as a hub page.
- Tests run against laravel-wiki 1.3 (`require-dev` `^1.3`); laravel-wiki 1.2 is still supported at runtime.
- README: a Quick start, a short list of what you get, and each optional feature with how to switch it on; the wiki section now describes laravel-wiki 1.3's spaces and permissions.

## [1.2.0] - 2026-12-03

### Added

- Optional integration with [ruvelo/laravel-wiki](https://github.com/Ruvelo/laravel-wiki) (suggested, not required). A category can list public wiki pages, chosen one by one or as a whole space, in Manage › Categories or with `HelpCenter::embedWiki()`. They show under the category's articles and in the menu, render in the help center's layout at `/help/categories/{category}/wiki/{page}`, appear in search results and suggestions, take "Was this page helpful?" votes and link back to the wiki (canonical URL included).
- Only public wiki pages are shown: none while the wiki's routes need sign-in (`wiki.require_public_wiki`), only pages a `public` scope lets through on wiki versions that have one, and only pages listed in the category. `HelpCenter::filterWikiPagesUsing()` narrows them further.
- Wiki spaces: a space key when the wiki has spaces (an `inSpace` scope), otherwise a hub page and every page it links to.
- `HelpCenter::wikiPages()`, the `WikiFeedbackReceived` event, a `WikiFeedback` model and a "Wiki pages" section on the editors' feedback screen.
- `wiki.*` config: `enabled` (`HELP_CENTER_WIKI`), `label`, `link_back`, `search` and `require_public_wiki`.
- An additive migration: nullable `wiki_pages` and `wiki_space` columns on `{prefix}categories`, and a `{prefix}wiki_feedback` table.

### Changed

- The "Was this helpful?" box moved into `partials/feedback.blade.php`, shared by articles and wiki pages. The article page's markup is unchanged.

## [1.1.0] - 2026-10-08

### Added

- An optional MCP server for AI agents and support chatbots, on top of `laravel/mcp` (suggested, not required). Tools: `search_articles`, `read_article` and `list_categories`, plus `write_article` for editors. Every article is also a `help-center://articles/{slug}` Markdown resource.
- `write_article` saves through `Article::commit()`: drafts by default, versioned, with the usual events, and refused with the current version when someone saved since the agent's `base_version`. It's listed only for users who pass the `help-center-edit` gate, only when `mcp.allow_writes` is on, and checked again on every call.
- Drafts never reach anyone but editors through MCP; search returns published articles only.
- `mcp.*` config: `enabled` (off by default, `HELP_CENTER_MCP`), `path`, `middleware` (`['api', 'auth:sanctum']` by default; may be opened up for a public help center), `local` (stdio through `php artisan mcp:start help-center`), `allow_writes` (off by default) and `server`.
- The MCP tools work as Laravel AI SDK (`laravel/ai`) agent tools too, documented with a support chatbot example.
- Laravel Boost guidelines in `resources/boost/guidelines/core.blade.php`, so coding agents use the `HelpCenter` API, the write path, events, `<x-help::articles>` and the import commands correctly.

## [1.0.0] - 2026-10-08

First release.

### Added

- A public help center at `/help`, readable by guests: a home page with a search hero, category cards and popular articles; category pages; and articles in a docs layout with a category menu, breadcrumbs, "Updated" date and an "On this page" outline.
- Search across titles, excerpts and article text, every word matched, with highlighted snippets; an exact title jumps straight to the article.
- Search suggestions as you type, from a JSON endpoint, with keyboard navigation. Without JavaScript the search box is an ordinary form.
- "Was this article helpful?" with one vote per visitor (session and cookie, or account), an optional comment after "No", and rate limiting. Works without JavaScript.
- Related articles and a configurable "Still need help?" contact box under every article.
- Categories with an emoji icon, description and order; articles with a stable slug, Markdown body, excerpt (or the start of the body), draft and published status, and a position.
- `[[Article links]]`, `[[Article|label]]` and `[[Article#Section]]`, shown as plain text to readers when the target isn't published.
- View counts in one indexed update, skipping editors, bots and prefetches.
- An editor area at `/help/manage`, behind a `help-center-edit` gate that admits no one until defined: the article list with filters, views and helpful share; a side-by-side editor with live preview and edit-conflict protection; category management; and readers' comments.
- SEO: page titles, meta descriptions, canonical URLs, `noindex` where it belongs, and `sitemap.xml`.
- `<x-help::articles>` Blade component for contextual help inside the host app, by category or search.
- `help:import` and `help:export` for folders of Markdown with front matter, round-tripping categories and articles.
- An opt-in JSON API: public reads of published categories, articles and search; writes for editors, with `409` on stale versions and non-empty categories.
- PHP API: `HelpCenter::article()`, `search()`, `categories()`, `category()`, `publish()`, `write()`, `render()` and `extendMarkdown()`.
- Events: `ArticleUpdated`, `ArticlePublished`, `ArticleDeleted`, `FeedbackReceived`, `CategorySaved`, `CategoryDeleted`. Typed exceptions extending `HelpCenterException`.
- `Article::factory()` and `Category::factory()` for tests in host apps.
- Renders standalone or inside the host app's layout (`layout` and `section` config), with styles scoped under `.hc`.
- Ruvelo house style UI: light and dark, no build step, themable through `--help-*` CSS variables.

[Unreleased]: https://github.com/Ruvelo/laravel-help-center/compare/v1.4.0...HEAD
[1.4.0]: https://github.com/Ruvelo/laravel-help-center/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/Ruvelo/laravel-help-center/compare/v1.2.1...v1.3.0
[1.2.1]: https://github.com/Ruvelo/laravel-help-center/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Ruvelo/laravel-help-center/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-help-center/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-help-center/releases/tag/v1.0.0
