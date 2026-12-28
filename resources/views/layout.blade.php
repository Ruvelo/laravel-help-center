{{--
    Every page extends this. Without a layout of yours (HELP_CENTER_LAYOUT
    or RUVELO_LAYOUT) the help center is a page of its own; with one, it
    sits inside that layout's `section`, under your header, in your colours.
--}}
@if ($helpLayout = config('help-center.layout.view'))
    @if ($helpHead = config('help-center.layout.head_section'))
        @section($helpHead)
            {!! View::yieldContent($helpHead) !!}
            @include('help::partials.meta')
            @include('help::partials.styles', ['embedded' => true])
            @stack('help-head')
        @overwrite
    @else
        @push('help-head')
            @include('help::partials.meta')
        @endpush
    @endif
    {{-- The page's own sections are printed in the help center's frame first, so your section may be called `content` too. --}}
    @section(config('help-center.layout.section', 'content'))
        <div class="ruvelo-help-center ruvelo-help-center--embedded">
            @unless ($helpHead)
                @include('help::partials.styles', ['embedded' => true])
            @endunless
            @include('help::partials.page')
        </div>
    @overwrite
@endif
@extends($helpLayout ?: 'help::standalone')
