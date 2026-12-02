@extends(\Ruvelo\HelpCenter\HelpCenter::layout())

@section('title', $article->title)
@section('description', $article->summary())
@section('canonical', route('help.articles.show', $article))
@unless ($article->isPublished())
    @section('robots', 'noindex')
@endunless

@section('help')
    <div class="hc-shell">
        @include('help::partials.menu', ['currentArticle' => $article->id, 'currentCategory' => $article->category_id])

        <main class="hc-main">
            @include('help::partials.flash')

            <article>
                <ol class="hc-crumbs" aria-label="Breadcrumbs">
                    <li><a href="{{ route('help.home') }}">{{ config('help-center.name') }}</a></li>
                    @if ($article->category)
                        <li><a href="{{ route('help.categories.show', $article->category) }}">{{ $article->category->name }}</a></li>
                    @endif
                </ol>

                <div class="hc-head">
                    <h1>{{ $article->title }}</h1>
                    @if ($canEdit)
                        <div class="hc-actions">
                            <a href="{{ route('help.manage.articles.edit', $article) }}">Edit</a>
                        </div>
                    @endif
                </div>

                <p class="hc-meta">
                    @unless ($article->isPublished())<span class="hc-chip hc-chip--draft">Draft: only editors can see this</span>@endunless
                    <span>Updated <time datetime="{{ $article->updated_at->toIso8601String() }}">{{ $article->updated_at->format('j F Y') }}</time></span>
                </p>

                <div class="hc-prose">
                    @if (trim($article->body) === '')
                        <p class="hc-muted"><em>This article is empty.</em></p>
                    @else
                        {!! $html !!}
                    @endif
                </div>
            </article>

            @include('help::partials.feedback', ['action' => route('help.articles.feedback', $article), 'key' => $article->slug, 'state' => $feedbackState, 'noun' => 'article'])

            @if ($related->isNotEmpty())
                <aside class="hc-related" aria-labelledby="hc-related-title">
                    <h2 id="hc-related-title">Related articles</h2>
                    <ul>
                        @foreach ($related as $item)
                            <li><a href="{{ route('help.articles.show', $item) }}">{{ $item->title }}</a></li>
                        @endforeach
                    </ul>
                </aside>
            @endif

            @include('help::partials.contact')
        </main>

        @if (count($outline) > 1)
            <aside class="hc-outline" aria-label="On this page">
                <h2>On this page</h2>
                <ul>
                    @foreach ($outline as $heading)
                        <li @class(['is-sub' => $heading['level'] === 3])><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
@endsection
