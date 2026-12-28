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
                <ol class="hc-crumbs" aria-label="{{ __('help::help.layout.breadcrumbs') }}">
                    <li><a href="{{ route('help.home') }}">{{ config('help-center.name') }}</a></li>
                    @if ($article->category)
                        <li><a href="{{ route('help.categories.show', $article->category) }}">{{ $article->category->name }}</a></li>
                    @endif
                </ol>

                <div class="hc-head">
                    <h1>{{ $article->title }}</h1>
                    @if ($canEdit)
                        <div class="hc-actions">
                            <a href="{{ route('help.manage.articles.edit', $article) }}">{{ __('help::help.layout.edit') }}</a>
                        </div>
                    @endif
                </div>

                <p class="hc-meta">
                    @unless ($article->isPublished())<span class="hc-chip hc-chip--draft">{{ __('help::help.article.draft_notice') }}</span>@endunless
                    <span>{{ __('help::help.layout.updated') }} <time datetime="{{ $article->updated_at->toIso8601String() }}">{{ $article->updated_at->format('j F Y') }}</time></span>
                </p>

                <div class="hc-prose">
                    @if (trim($article->body) === '')
                        <p class="hc-muted"><em>{{ __('help::help.article.empty') }}</em></p>
                    @else
                        {!! $html !!}
                    @endif
                </div>
            </article>

            @include('help::partials.feedback', ['action' => route('help.articles.feedback', $article), 'key' => $article->slug, 'state' => $feedbackState, 'noun' => 'article'])

            @if ($related->isNotEmpty())
                <aside class="hc-related" aria-labelledby="hc-related-title">
                    <h2 id="hc-related-title">{{ __('help::help.article.related') }}</h2>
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
            <aside class="hc-outline" aria-label="{{ __('help::help.layout.on_this_page') }}">
                <h2>{{ __('help::help.layout.on_this_page') }}</h2>
                <ul>
                    @foreach ($outline as $heading)
                        <li @class(['hc-sub' => $heading['level'] === 3])><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
@endsection
