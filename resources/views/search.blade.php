@extends(\Ruvelo\HelpCenter\HelpCenter::layout())

@section('title', $query === '' ? __('help::help.search.title') : __('help::help.search.title_for', ['query' => $query]))
@section('robots', 'noindex')

@section('help')
    <div class="hc-shell">
        @include('help::partials.menu')

        <main class="hc-main">
            <ol class="hc-crumbs" aria-label="{{ __('help::help.layout.breadcrumbs') }}">
                <li><a href="{{ route('help.home') }}">{{ config('help-center.name') }}</a></li>
                <li aria-current="page">{{ __('help::help.search.title') }}</li>
            </ol>

            <div class="hc-head">
                <h1>{{ $query === '' ? __('help::help.search.title') : __('help::help.search.results_for', ['query' => $query]) }}</h1>
                @if ($articles !== null && $articles->total() > 0)
                    <span class="hc-muted">{{ trans_choice('help::help.search.count', $articles->total()) }}</span>
                @endif
            </div>

            <div class="hc-results">
                @if ($articles === null)
                    <p class="hc-muted">{{ __('help::help.search.type') }}</p>
                @elseif ($articles->isEmpty() && $wikiHits->isEmpty())
                    <p class="hc-empty" style="margin-top: 2rem">{{ __('help::help.search.nothing', ['query' => $query]) }}</p>
                @else
                    @if ($articles->isNotEmpty())
                    <ul class="hc-list">
                        @foreach ($articles as $article)
                            <li>
                                <a href="{{ route('help.articles.show', $article) }}">{!! \Ruvelo\HelpCenter\Support\Snippet::highlight($article->title, $query) !!}</a>
                                @if ($article->category)<span class="hc-chip">{{ $article->category->name }}</span>@endif
                                @unless ($article->isPublished())<span class="hc-chip hc-chip--draft">{{ __('help::help.layout.draft') }}</span>@endunless
                                <span class="hc-list-text">{!! \Ruvelo\HelpCenter\Support\Snippet::for($article, $query) !!}</span>
                            </li>
                        @endforeach
                    </ul>

                    {{ $articles->links() }}
                    @endif

                    @if ($wikiHits->isNotEmpty())
                        <h2 style="font-size: 1.1rem; margin-top: 2rem">{{ config('help-center.wiki.label') ?: __('help::help.layout.from_the_wiki') }}</h2>
                        <ul class="hc-list">
                            @foreach ($wikiHits as $hit)
                                <li>
                                    <a href="{{ route('help.wiki.show', [$hit['category'], $hit['page']->slug]) }}">{!! \Ruvelo\HelpCenter\Support\Snippet::highlight($hit['page']->title, $query) !!}</a>
                                    <span class="hc-chip">{{ $hit['category']->name }}</span>
                                    <span class="hc-list-text">{!! \Ruvelo\HelpCenter\Support\Snippet::highlight(\Ruvelo\HelpCenter\Support\Snippet::around($hit['page']->plainText(), $query), $query) !!}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>

            @include('help::partials.contact')
        </main>
    </div>
@endsection
