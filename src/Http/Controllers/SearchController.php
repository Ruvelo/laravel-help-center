<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Ruvelo\HelpCenter\Models\Article;
use Ruvelo\HelpCenter\Support\Menu;
use Ruvelo\HelpCenter\Support\Snippet;
use Ruvelo\HelpCenter\Support\WikiPages;
use Symfony\Component\HttpFoundation\Response;

class SearchController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $query = self::query($request);

        if ($query === '') {
            return response()->view('help::search', ['query' => '', 'articles' => null, 'wikiHits' => collect(), 'menu' => Menu::for($request->user())]);
        }

        // An exact title goes straight to the article.
        $exact = $this->exact($request, $query);
        if ($exact !== null && ! $request->boolean('all')) {
            return redirect()->route('help.articles.show', $exact);
        }

        $articles = $this->results($request, $query)
            ->paginate(config('help-center.per_page', 20))
            ->withQueryString();

        // Wiki pages listed in categories (ruvelo/laravel-wiki), on the first page.
        $wikiHits = $articles->onFirstPage() ? WikiPages::search($query, 10) : collect();

        return response()->view('help::search', ['query' => $query, 'articles' => $articles, 'wikiHits' => $wikiHits, 'menu' => Menu::for($request->user())]);
    }

    /**
     * Suggestions for the search box, as you type.
     */
    public function suggest(Request $request): JsonResponse
    {
        $query = self::query($request);

        $articles = mb_strlen($query) < 2 ? collect() : $this->results($request, $query)->limit(6)->get();
        $wiki = mb_strlen($query) < 2 || $articles->count() >= 6 ? collect() : WikiPages::search($query, 6 - $articles->count());

        return response()->json([
            'query' => $query,
            'results' => $articles->map(fn (Article $article) => [
                'title' => $article->title,
                'title_html' => Snippet::highlight($article->title, $query),
                'url' => route('help.articles.show', $article),
                'category' => $article->category?->name,
                'snippet_html' => Snippet::for($article, $query),
            ])->concat($wiki->map(fn (array $hit) => [
                'title' => $hit['page']->title,
                'title_html' => Snippet::highlight($hit['page']->title, $query),
                'url' => route('help.wiki.show', [$hit['category'], $hit['page']->slug]),
                'category' => $hit['category']->name,
                'snippet_html' => Snippet::highlight(Snippet::around($hit['page']->plainText(), $query), $query),
                'source' => 'wiki',
            ]))->values(),
            'all_url' => route('help.search', ['q' => $query, 'all' => 1]),
        ]);
    }

    private static function query(Request $request): string
    {
        $query = $request->query('q', '');

        return is_string($query) ? mb_substr(trim($query), 0, 200) : '';
    }

    private function exact(Request $request, string $query): ?Article
    {
        $slug = Article::slugFor($query);

        return $slug === '' ? null : Article::query()->visibleTo($request->user())
            ->where(fn (Builder $where) => $where->where('slug', $slug)->orWhereRaw('lower(title) = ?', [mb_strtolower($query)]))
            ->first();
    }

    /**
     * @return Builder<Article>
     */
    private function results(Request $request, string $query): Builder
    {
        return Article::query()->visibleTo($request->user())->with('category:id,name,slug,icon')->matching($query);
    }
}
