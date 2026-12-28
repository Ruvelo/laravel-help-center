<?php

declare(strict_types=1);

use Ruvelo\HelpCenter\Mcp\HelpCenterServer;

return [

    /*
    |--------------------------------------------------------------------------
    | Name
    |--------------------------------------------------------------------------
    |
    | Shown in the header, in page titles and in search results.
    |
    */

    'name' => env('HELP_CENTER_NAME', 'Help Center'),

    /*
    |--------------------------------------------------------------------------
    | Routing
    |--------------------------------------------------------------------------
    |
    | The help center is served under `path` (e.g. /help) and is readable by
    | guests: `middleware` wraps every route, so add `auth` to make it
    | private. The editor lives under `{path}/manage` and also needs the
    | `help-center-edit` gate, which lets no one in until you define it.
    | `manage_middleware` is added on top for the editor. Set `routes` to
    | false to register your own.
    |
    */

    'routes' => true,

    'path' => env('HELP_CENTER_PATH', 'help'),

    'domain' => null,

    'middleware' => ['web'],

    'manage_middleware' => [],

    /*
    |--------------------------------------------------------------------------
    | Your layout
    |--------------------------------------------------------------------------
    |
    | By default the help center is a page of its own. Name one of your
    | layouts (e.g. `layouts.app`) and it sits inside that layout's
    | `section`, under your header and above your footer. Its styles and
    | <head> tags go in `head_section` if you name one, else the styles go at
    | the top of the help center and the tags to a `help-head` stack. It
    | takes your colours from the --ruvelo-* CSS variables (see the README).
    | The RUVELO_* settings are shared by every Ruvelo package with pages.
    |
    */

    'layout' => [
        'view' => env('HELP_CENTER_LAYOUT', env('RUVELO_LAYOUT')),
        'section' => env('HELP_CENTER_SECTION', env('RUVELO_SECTION', 'content')),
        'head_section' => env('HELP_CENTER_HEAD_SECTION', env('RUVELO_HEAD_SECTION')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Links
    |--------------------------------------------------------------------------
    |
    | The "Still need help?" box under every article and on the home page.
    | Give a `url` (a contact form, a chat page) or an `email`; with neither,
    | the box is hidden. `app` adds a link back to your product in the header.
    | A null `label` or `text` uses the translated default (lang/en/help.php).
    |
    */

    'contact' => [
        'label' => null,   // "Contact us"
        'text' => null,    // "Our support team usually answers within one working day."
        'url' => env('HELP_CENTER_CONTACT_URL'),
        'email' => env('HELP_CENTER_CONTACT_EMAIL'),
    ],

    'app' => [
        'label' => null,
        'url' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Home page
    |--------------------------------------------------------------------------
    |
    | The hero's heading (null: "How can we help?", translated) and how many
    | popular articles to list (0 hides them).
    |
    */

    'headline' => null,

    'popular' => 6,

    /*
    |--------------------------------------------------------------------------
    | JSON API
    |--------------------------------------------------------------------------
    |
    | Off by default. Reading published content is public (`middleware`);
    | writes also need `write_middleware` and the `help-center-edit` gate.
    | The default write middleware expects Laravel Sanctum.
    |
    */

    'api' => [
        'enabled' => (bool) env('HELP_CENTER_API', false),
        'prefix' => 'api/help',
        'middleware' => ['api'],
        'write_middleware' => ['auth:sanctum'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP server
    |--------------------------------------------------------------------------
    |
    | Lets AI agents and support chatbots search and read the help center over
    | the Model Context Protocol. Needs `composer require laravel/mcp`; off by
    | default. Tools: search_articles, read_article, list_categories, plus
    | write_article for editors when `allow_writes` is on.
    |
    | `middleware` guards the endpoint. The default expects a Sanctum token.
    | A public help center may drop the auth (e.g. ['api', 'throttle:60,1']):
    | guests only ever see published articles. Drafts and write_article also
    | need the `help-center-edit` gate. Set `path` to null to skip the HTTP
    | endpoint, and `local` to true to serve over stdio instead:
    | `php artisan mcp:start help-center`.
    |
    */

    'mcp' => [
        'enabled' => (bool) env('HELP_CENTER_MCP', false),
        'path' => 'mcp/help',
        'middleware' => ['api', 'auth:sanctum'],
        'local' => false,
        'allow_writes' => (bool) env('HELP_CENTER_MCP_WRITES', false),
        'server' => HelpCenterServer::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Feedback
    |--------------------------------------------------------------------------
    |
    | "Was this article helpful?" votes and comments, per visitor per minute.
    |
    | `honeypot` names a hidden field added to the comment form, which
    | people never see or fill in; submissions that fill it are quietly
    | dropped. Null (the default) leaves it out. For example: 'website'.
    |
    */

    'feedback' => [
        'per_minute' => 20,
        'honeypot' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Wiki pages (optional: needs ruvelo/laravel-wiki)
    |--------------------------------------------------------------------------
    |
    | With `composer require ruvelo/laravel-wiki`, a category can also list
    | pages from your wiki: pick them in Manage > Categories, or call
    | HelpCenter::embedWiki('billing', pages: ['Refund policy']). They are
    | read in the help center's look, found by its search, take "Was this
    | helpful?" votes and link back to the wiki. Without the wiki installed
    | (or with `enabled` off) nothing changes.
    |
    | Only public pages are shown: if the wiki's own routes need a signed-in
    | user (an `auth` middleware in config/wiki.php), no wiki page is shown
    | here, so the help center can never leak a private wiki. Set
    | `require_public_wiki` to false if your help center is private too.
    |
    */

    'wiki' => [
        'enabled' => (bool) env('HELP_CENTER_WIKI', true),
        'label' => null,   // "From the wiki", translated
        'link_back' => true,
        'search' => true,
        'require_public_wiki' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Markdown
    |--------------------------------------------------------------------------
    |
    | Extra CommonMark extensions (class names or instances), and options
    | merged over the defaults. Raw HTML is escaped unless you change
    | `html_input`; only do that if every editor is trusted.
    |
    */

    'markdown' => [
        'extensions' => [],
        'options' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | Four tables: {prefix}categories, {prefix}articles, {prefix}feedback
    | and {prefix}wiki_feedback. Set `run_migrations` to false if you publish the
    | migration and run it yourself.
    |
    */

    'table_prefix' => 'help_',

    'run_migrations' => true,

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    'per_page' => 20,

];
