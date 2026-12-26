@extends(\Ruvelo\HelpCenter\HelpCenter::layout())

@section('description', __('help::help.home.description', ['name' => config('help-center.name')]))
@section('canonical', route('help.home'))

@section('hero')
    <section class="hc-hero">
        <h1>{{ config('help-center.headline') ?: __('help::help.home.headline') }}</h1>
        <p>{{ __('help::help.home.intro') }}</p>
        @include('help::partials.search', ['id' => 'hc-hero-search', 'placeholder' => __('help::help.home.search_placeholder'), 'autofocus' => true])
        @if ($popular->isNotEmpty())
            <p class="hc-hero-hint">{{ __('help::help.home.popular_hint') }}
                @foreach ($popular->take(3) as $article)
                    <a href="{{ route('help.articles.show', $article) }}">{{ $article->title }}</a>@if (! $loop->last), @endif
                @endforeach
            </p>
        @endif
    </section>
@endsection

@section('help')
    <main class="hc-page">
        <div style="padding-top: 1.75rem">@include('help::partials.flash')</div>

        <section class="hc-section" aria-labelledby="hc-topics" style="margin-top: 1.25rem">
            <h2 id="hc-topics">{{ __('help::help.home.topics') }}</h2>
            @if ($categories->isEmpty())
                <p class="hc-empty">
                    {{ __('help::help.home.no_articles') }}
                    @if ($canEdit)
                        {!! __('help::help.home.create_category', ['url' => e(route('help.manage.categories.index'))]) !!}
                    @else
                        {{ __('help::help.home.check_back') }}
                    @endif
                </p>
            @else
                <ul class="hc-cards">
                    @foreach ($categories as $category)
                        <li>
                            <a class="hc-card" href="{{ route('help.categories.show', $category) }}">
                                <span class="hc-card-icon" aria-hidden="true">{{ $category->icon ?: '📘' }}</span>
                                <strong>{{ $category->name }}</strong>
                                @if ($category->description)
                                    <span class="hc-card-text">{{ $category->description }}</span>
                                @endif
                                @php($count = $category->published_articles_count + ($category->wiki_pages_count ?? 0))
                                <span class="hc-card-count">{{ trans_choice(($category->wiki_pages_count ?? 0) > 0 ? 'help::help.home.pages' : 'help::help.home.articles', $count) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($popular->isNotEmpty())
            <section class="hc-section" aria-labelledby="hc-popular">
                <h2 id="hc-popular">{{ __('help::help.home.popular') }}</h2>
                <ul class="hc-popular">
                    @foreach ($popular as $article)
                        <li><a href="{{ route('help.articles.show', $article) }}">{{ $article->title }} @if ($article->category)<small>{{ $article->category->name }}</small>@endif</a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @include('help::partials.contact')
    </main>
@endsection
