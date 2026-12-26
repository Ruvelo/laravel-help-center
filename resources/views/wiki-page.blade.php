@extends(\Ruvelo\HelpCenter\HelpCenter::layout())

{{-- A wiki page (ruvelo/laravel-wiki) read in the help center's look. --}}
@section('title', $page->title)
@section('description', \Illuminate\Support\Str::limit($page->plainText(), 160, '…', preserveWords: true))
{{-- The wiki is the page's home; search engines should index it there. --}}
@section('canonical', $wikiUrl ?? route('help.wiki.show', [$category, $page->slug]))

@section('help')
    <div class="hc-shell">
        @include('help::partials.menu', ['currentCategory' => $category->id, 'currentWikiPage' => $page->slug])

        <main class="hc-main">
            @include('help::partials.flash')

            <article>
                <ol class="hc-crumbs" aria-label="{{ __('help::help.layout.breadcrumbs') }}">
                    <li><a href="{{ route('help.home') }}">{{ config('help-center.name') }}</a></li>
                    <li><a href="{{ route('help.categories.show', $category) }}">{{ $category->name }}</a></li>
                </ol>

                <div class="hc-head">
                    <h1>{{ $page->title }}</h1>
                    @if ($wikiUrl)
                        <div class="hc-actions">
                            <a href="{{ $wikiUrl }}">{{ __('help::help.wiki.view_in_wiki') }}</a>
                        </div>
                    @endif
                </div>

                <p class="hc-meta">
                    <span class="hc-chip">{{ config('help-center.wiki.label') ?: __('help::help.layout.from_the_wiki') }}</span>
                    <span>{{ __('help::help.layout.updated') }} <time datetime="{{ $page->updated_at->toIso8601String() }}">{{ $page->updated_at->format('j F Y') }}</time></span>
                </p>

                <div class="hc-prose">
                    @if (trim($page->body) === '')
                        <p class="hc-muted"><em>{{ __('help::help.wiki.empty') }}</em></p>
                    @else
                        {!! $html !!}
                    @endif
                </div>
            </article>

            @include('help::partials.feedback', ['action' => route('help.wiki.feedback', [$category, $page->slug]), 'key' => 'wiki:'.$page->slug, 'state' => $feedbackState, 'noun' => 'page'])

            @if ($related->isNotEmpty())
                <aside class="hc-related" aria-labelledby="hc-related-title">
                    <h2 id="hc-related-title">{{ __('help::help.wiki.more_in', ['category' => $category->name]) }}</h2>
                    <ul>
                        @foreach ($related as $item)
                            <li><a href="{{ route('help.wiki.show', [$category, $item->slug]) }}">{{ $item->title }}</a></li>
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
                        <li @class(['is-sub' => $heading['level'] === 3])><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
@endsection
