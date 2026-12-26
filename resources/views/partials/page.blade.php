<div class="hc" id="help-center">
    <header class="hc-bar">
        <a class="hc-brand" href="{{ route('help.home') }}"><span class="hc-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr(config('help-center.name'), 0, 1)) }}</span>{{ config('help-center.name') }}</a>
        @unless (View::hasSection('hero'))
            @include('help::partials.search', ['id' => 'hc-bar-search', 'placeholder' => __('help::help.layout.search_articles'), 'value' => request()->routeIs('help.search') && is_string(request('q')) ? request('q') : ''])
        @endunless
        <nav aria-label="{{ __('help::help.layout.nav') }}">
            @if (config('help-center.app.url') && config('help-center.app.label'))
                <a href="{{ config('help-center.app.url') }}">{{ config('help-center.app.label') }}</a>
            @endif
            @if ($canEdit)
                @if (request()->routeIs('help.manage.*'))
                    <a href="{{ route('help.home') }}">{{ __('help::help.layout.view_help_center') }}</a>
                @else
                    <a class="hc-btn hc-btn--small" href="{{ route('help.manage.articles.index') }}">{{ __('help::help.layout.manage') }}</a>
                @endif
            @endif
        </nav>
    </header>

    @yield('hero')

    @yield('help')

    <footer class="hc-foot">
        <div class="hc-foot-in">
            <span>© {{ date('Y') }} {{ config('help-center.name') }}</span>
            <span>{!! __('help::help.layout.powered_by') !!}</span>
        </div>
    </footer>

    @include('help::partials.scripts')
</div>
