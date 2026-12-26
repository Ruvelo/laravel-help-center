@extends(\Ruvelo\HelpCenter\HelpCenter::layout())

@section('title', $category->name)
@section('description', $category->description ?: __('help::help.category.description', ['topic' => mb_strtolower($category->name), 'name' => config('help-center.name')]))
@section('canonical', route('help.categories.show', $category))

@section('help')
    <div class="hc-shell">
        @include('help::partials.menu', ['currentCategory' => $category->id])

        <main class="hc-main">
            @include('help::partials.flash')

            <ol class="hc-crumbs" aria-label="{{ __('help::help.layout.breadcrumbs') }}">
                <li><a href="{{ route('help.home') }}">{{ config('help-center.name') }}</a></li>
                <li aria-current="page">{{ $category->name }}</li>
            </ol>

            <span class="hc-title-icon" aria-hidden="true">{{ $category->icon ?: '📘' }}</span>
            <div class="hc-head">
                <h1>{{ $category->name }}</h1>
                @if ($canEdit)
                    <div class="hc-actions">
                        <a href="{{ route('help.manage.articles.create', ['category' => $category->slug]) }}">{{ __('help::help.category.new_article') }}</a>
                    </div>
                @endif
            </div>
            @if ($category->description)
                <p class="hc-lede">{{ $category->description }}</p>
            @endif

            @if ($articles->isEmpty() && $wikiPages->isEmpty())
                <p class="hc-empty" style="margin-top: 2rem">{{ __('help::help.category.empty') }}</p>
            @elseif ($articles->isEmpty())
            @else
                <ul class="hc-list" style="margin-top: 2rem">
                    @foreach ($articles as $article)
                        <li>
                            <a href="{{ route('help.articles.show', $article) }}">{{ $article->title }}</a>
                            @unless ($article->isPublished())<span class="hc-chip hc-chip--draft">{{ __('help::help.layout.draft') }}</span>@endunless
                            <span class="hc-list-text">{{ $article->summary() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($wikiPages->isNotEmpty())
                <section aria-labelledby="hc-wiki-pages" style="margin-top: 2rem">
                    <h2 id="hc-wiki-pages" style="font-size: 1.1rem">{{ config('help-center.wiki.label') ?: __('help::help.layout.from_the_wiki') }}</h2>
                    <ul class="hc-list">
                        @foreach ($wikiPages as $wikiPage)
                            <li>
                                <a href="{{ route('help.wiki.show', [$category, $wikiPage->slug]) }}">{{ $wikiPage->title }}</a>
                                <span class="hc-list-text">{{ \Illuminate\Support\Str::limit($wikiPage->plainText(), 160, '…', preserveWords: true) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @include('help::partials.contact')
        </main>
    </div>
@endsection
