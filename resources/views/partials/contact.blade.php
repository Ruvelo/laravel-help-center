@php
    $contactUrl = config('help-center.contact.url') ?: (config('help-center.contact.email') ? 'mailto:'.config('help-center.contact.email') : null);
@endphp
@if ($contactUrl)
    <aside class="hc-contact" aria-labelledby="hc-contact-title">
        <div>
            <h2 id="hc-contact-title">{{ __('help::help.contact.title') }}</h2>
            <p>{{ config('help-center.contact.text') ?: __('help::help.contact.text') }}</p>
        </div>
        <a class="hc-btn" href="{{ $contactUrl }}">{{ config('help-center.contact.label') ?: __('help::help.contact.button') }}</a>
    </aside>
@endif
