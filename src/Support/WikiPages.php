<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Ruvelo\HelpCenter\Models\Article;
use Ruvelo\HelpCenter\Models\Category;
use Ruvelo\Wiki\Models\Page;

/**
 * The bridge to ruvelo/laravel-wiki: which wiki pages a category lists, and
 * finding them. Everything here is a no-op when the wiki isn't installed.
 *
 * Only the wiki's public surface is used: the Page model, its slug, title,
 * html() and plainText(), and the `wiki.show` route. Only public pages are
 * ever returned:
 *
 *  - if the wiki's routes need a signed-in user, none (see config);
 *  - if the installed wiki defines a `public` scope on Page (a later version
 *    with spaces and permissions), only pages it lets through;
 *  - and only pages your own filters (HelpCenter::filterWikiPagesUsing) keep.
 *
 * @internal
 */
final class WikiPages
{
    /** @var list<Closure(Builder<Page>): void> */
    private static array $filters = [];

    /**
     * Whether wiki pages can be shown at all.
     */
    public static function available(): bool
    {
        return (bool) config('help-center.wiki.enabled', true)
            && class_exists(Page::class)
            && self::wikiIsPublic();
    }

    /**
     * @param  Closure(Builder<Page>): void  $filter
     */
    public static function filter(Closure $filter): void
    {
        self::$filters[] = $filter;
    }

    public static function flush(): void
    {
        self::$filters = [];
    }

    /**
     * Every public wiki page.
     *
     * @return Builder<Page>
     */
    public static function query(): Builder
    {
        $query = Page::query();

        // A wiki with permissions decides what "public" means itself.
        if ((new Page)->hasNamedScope('public')) {
            $query->scopes(['public']);
        }

        foreach (self::$filters as $filter) {
            $filter($query);
        }

        return $query;
    }

    /**
     * The wiki pages a category lists: the chosen pages in their order,
     * then its space's pages by title.
     *
     * @return Collection<int, Page>
     */
    public static function for(Category $category): Collection
    {
        if (! $category->hasWiki() || ! self::available()) {
            return collect();
        }

        $pages = collect();
        $slugs = $category->wiki_pages ?? [];

        if ($slugs !== []) {
            $found = self::query()->whereIn('slug', $slugs)->get()->keyBy('slug');
            $pages = collect($slugs)->map(fn (string $slug) => $found->get($slug))->filter()->values();
        }

        if ($category->wiki_space !== null) {
            $pages = $pages->concat(self::space($category->wiki_space)->get());
        }

        /** @var Collection<int, Page> */
        return $pages->unique('slug')->values();
    }

    /**
     * The category's page with this slug, if it lists one.
     */
    public static function find(Category $category, string $slug): ?Page
    {
        return self::for($category)->first(fn (Page $page) => $page->slug === $slug);
    }

    /**
     * The pages of a wiki space. A wiki that has spaces (an `inSpace` scope
     * on Page) answers itself. laravel-wiki 1.x has none, so there a "space"
     * is a hub page: that page plus every page it links to.
     *
     * @return Builder<Page>
     */
    public static function space(string $space): Builder
    {
        $query = self::query();

        if ((new Page)->hasNamedScope('inSpace')) {
            return $query->scopes(['inSpace' => [$space]])->orderBy('title');
        }

        $hub = Page::slugFor($space);
        $linked = (new Page)->getConnection()->table(Page::linksTable())
            ->whereIn('page_id', self::query()->where('slug', $hub)->select('id'))
            ->select('target_slug');

        return $query->where(fn (Builder $where) => $where->where('slug', $hub)->orWhereIn('slug', $linked))
            ->orderByRaw('case when slug = ? then 0 else 1 end', [$hub])
            ->orderBy('title');
    }

    /**
     * Listed wiki pages containing every word of the text, title matches
     * first, each with the (first) category that lists it.
     *
     * @return Collection<int, array{page: Page, category: Category}>
     */
    public static function search(string $text, int $limit = 10): Collection
    {
        $words = Article::words($text);

        if ($words === [] || ! config('help-center.wiki.search', true) || ! self::available()) {
            return collect();
        }

        /** @var array<string, array{page: Page, category: Category, rank: int}> $hits */
        $hits = [];
        $phrase = mb_strtolower(trim($text));

        foreach (self::categories() as $category) {
            foreach (self::for($category) as $page) {
                if (isset($hits[$page->slug])) {
                    continue;
                }

                $title = mb_strtolower($page->title);
                $haystack = $title.' '.mb_strtolower($page->plainText());

                if (collect($words)->every(fn (string $word) => str_contains($haystack, $word))) {
                    $rank = match (true) {
                        str_contains($title, $phrase) => 0,
                        collect($words)->contains(fn (string $word) => str_contains($title, $word)) => 1,
                        default => 2,
                    };
                    $hits[$page->slug] = ['page' => $page, 'category' => $category, 'rank' => $rank];
                }
            }
        }

        usort($hits, fn (array $a, array $b) => [$a['rank'], $a['page']->title] <=> [$b['rank'], $b['page']->title]);

        return collect(array_slice($hits, 0, $limit))
            ->map(fn (array $hit) => ['page' => $hit['page'], 'category' => $hit['category']])
            ->values();
    }

    /**
     * Categories that list wiki pages, in menu order.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Category>
     */
    public static function categories(): \Illuminate\Database\Eloquent\Collection
    {
        return Category::query()
            ->where(fn (Builder $where) => $where->whereNotNull('wiki_pages')->orWhereNotNull('wiki_space'))
            ->orderBy('position')
            ->orderBy('name')
            ->get();
    }

    /**
     * Where the page lives in the wiki, when the wiki's routes are on.
     */
    public static function url(Page $page): ?string
    {
        return config('help-center.wiki.link_back', true) && Route::has('wiki.show')
            ? route('wiki.show', $page->slug)
            : null;
    }

    /**
     * Turn page titles or slugs (a list, or one per line / comma-separated)
     * into slugs.
     *
     * @return list<string>
     */
    public static function slugs(mixed $pages): array
    {
        $items = is_array($pages) ? $pages : preg_split('/[\n,]+/u', is_scalar($pages) ? (string) $pages : '');

        $slugs = array_map(fn (mixed $item) => Str::slug(trim(is_scalar($item) ? (string) $item : ''), '-', null), $items ?: []);

        return array_values(array_unique(array_filter($slugs, fn (string $slug) => $slug !== '')));
    }

    /**
     * A wiki whose own pages need a signed-in user is private: never show
     * its pages to help center readers, unless told otherwise.
     */
    private static function wikiIsPublic(): bool
    {
        if (! config('help-center.wiki.require_public_wiki', true)) {
            return true;
        }

        foreach ((array) config('wiki.middleware', ['web']) as $middleware) {
            if (is_string($middleware) && preg_match('/^auth(\.|:|$)/', $middleware) === 1) {
                return false;
            }
        }

        return true;
    }
}
