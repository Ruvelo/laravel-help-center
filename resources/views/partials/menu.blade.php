{{-- The left-hand menu: categories and their articles, the current one marked. --}}
<aside class="hc-sidebar">
    <details class="hc-menu" open>
        <summary>{{ __('help::help.menu.browse') }}</summary>
        <nav class="hc-menu-links" aria-label="{{ __('help::help.menu.label') }}">
            @forelse ($menu as $group)
                <h2><span aria-hidden="true">{{ $group->icon }}</span><a href="{{ route('help.categories.show', $group) }}"@if (($currentCategory ?? null) === $group->id && empty($currentArticle) && empty($currentWikiPage)) aria-current="page"@endif>{{ $group->name }}</a></h2>
                @php($wikiItems = $group->relationLoaded('wikiPages') ? $group->wikiPages : collect())
                @if ($group->articles->isNotEmpty() || $wikiItems->isNotEmpty())
                    <ul>
                        @foreach ($group->articles as $item)
                            <li><a href="{{ route('help.articles.show', $item) }}"@if (($currentArticle ?? null) === $item->id) aria-current="page"@endif>{{ $item->title }}@if ($item->status !== 'published')<span class="hc-chip hc-chip--draft">{{ __('help::help.layout.draft') }}</span>@endif</a></li>
                        @endforeach
                        @foreach ($wikiItems as $item)
                            <li><a href="{{ route('help.wiki.show', [$group, $item->slug]) }}"@if (($currentCategory ?? null) === $group->id && ($currentWikiPage ?? null) === $item->slug) aria-current="page"@endif>{{ $item->title }}</a></li>
                        @endforeach
                    </ul>
                @endif
            @empty
                <p class="hc-muted">{{ __('help::help.menu.empty') }}</p>
            @endforelse
        </nav>
    </details>
</aside>
