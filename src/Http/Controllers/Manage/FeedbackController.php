<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Http\Controllers\Manage;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Ruvelo\HelpCenter\Models\Article;
use Ruvelo\HelpCenter\Models\Feedback;
use Ruvelo\HelpCenter\Models\WikiFeedback;
use Symfony\Component\HttpFoundation\Response;

/**
 * What readers said: the articles with the most "No" votes, and the
 * comments left with them, newest first. Then the same for wiki pages
 * shown in the help center.
 */
class FeedbackController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $article = Article::query()->where('slug', (string) $request->string('article'))->first();

        $comments = Feedback::query()
            ->with('article:id,title,slug')
            ->where('helpful', false)
            ->whereNotNull('comment')
            ->when($article, fn (Builder $query, Article $article) => $query->where('article_id', $article->id))
            ->latest()
            ->orderByDesc('id')
            ->paginate(config('help-center.per_page', 20))
            ->withQueryString();

        $leastHelpful = Article::query()
            ->where('not_helpful_count', '>', 0)
            ->orderByDesc('not_helpful_count')
            ->orderBy('title')
            ->limit(8)
            ->get(['id', 'title', 'slug', 'helpful_count', 'not_helpful_count']);

        // Votes on wiki pages shown in the help center (ruvelo/laravel-wiki).
        $wikiPages = $article !== null ? collect() : WikiFeedback::query()
            ->selectRaw('page_slug, sum(case when helpful then 1 else 0 end) as yes, sum(case when helpful then 0 else 1 end) as no, max(created_at) as last_at')
            ->groupBy('page_slug')
            ->orderByDesc('no')
            ->orderBy('page_slug')
            ->limit(8)
            ->toBase()
            ->get();

        $wikiComments = $article !== null ? collect() : WikiFeedback::query()
            ->where('helpful', false)
            ->whereNotNull('comment')
            ->latest()
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return response()->view('help::manage.feedback', [
            'comments' => $comments,
            'leastHelpful' => $leastHelpful,
            'article' => $article,
            'wikiPages' => $wikiPages,
            'wikiComments' => $wikiComments,
        ]);
    }
}
