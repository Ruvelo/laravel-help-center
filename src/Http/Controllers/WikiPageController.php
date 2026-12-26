<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Ruvelo\HelpCenter\Models\Category;
use Ruvelo\HelpCenter\Models\WikiFeedback;
use Ruvelo\HelpCenter\Support\Menu;
use Ruvelo\HelpCenter\Support\Outline;
use Ruvelo\HelpCenter\Support\Visitor;
use Ruvelo\HelpCenter\Support\WikiPages;
use Ruvelo\Wiki\Models\Page;
use Symfony\Component\HttpFoundation\Response;

/**
 * A wiki page (ruvelo/laravel-wiki) read inside the help center, under the
 * category that lists it. 404 when the wiki isn't installed, or the page
 * isn't public or isn't listed in that category.
 */
class WikiPageController extends Controller
{
    public function show(Request $request, Category $category, string $page): Response
    {
        $wikiPage = $this->page($category, $page);
        $html = $wikiPage->html();
        $visitor = Visitor::find($request);

        $related = WikiPages::for($category)->reject(fn (Page $other) => $other->slug === $wikiPage->slug)->take(5);

        return response()->view('help::wiki-page', [
            'category' => $category,
            'page' => $wikiPage,
            'html' => $html,
            'outline' => Outline::of($html),
            'menu' => Menu::for($request->user()),
            'related' => $related,
            'wikiUrl' => WikiPages::url($wikiPage),
            'feedbackState' => ArticleController::stateOf($visitor === null ? null : WikiFeedback::from($wikiPage->slug, $visitor)),
        ]);
    }

    /**
     * "Was this helpful?", as for articles: a plain form post or JSON.
     */
    public function feedback(Request $request, Category $category, string $page): JsonResponse|RedirectResponse
    {
        $wikiPage = $this->page($category, $page);

        $data = $request->validate([
            'helpful' => ['required', 'boolean'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        if (ArticleController::isSpam($request)) {
            return ArticleController::quietlyDropped($request, route('help.wiki.show', [$category, $wikiPage->slug]));
        }

        $state = ArticleController::stateOf(WikiFeedback::record($wikiPage->slug, Visitor::get($request), (bool) $data['helpful'], $data['comment'] ?? null));

        if ($request->expectsJson()) {
            return response()->json(['state' => $state]);
        }

        return redirect()->to(route('help.wiki.show', [$category, $wikiPage->slug]).'#feedback')
            ->with('help.status', $state === 'no' ? __('help::help.feedback.what_were_you_looking_for') : __('help::help.feedback.thanks'));
    }

    private function page(Category $category, string $slug): Page
    {
        $page = WikiPages::find($category, $slug);

        abort_if($page === null, 404);

        return $page;
    }
}
