{{-- "Was this helpful?": works without JavaScript; the inline script posts it as JSON. --}}
<section class="hc-feedback" id="feedback" data-state="{{ $state }}" data-article="{{ $key }}" aria-live="polite">
    <div class="hc-fb-ask">
        <form method="post" action="{{ $action }}">
            @csrf
            <h2>{{ __('help::help.feedback.question.'.$noun) }}</h2>
            <div class="hc-fb-buttons">
                <button type="submit" name="helpful" value="1" class="hc-btn--quiet">{{ __('help::help.feedback.yes') }}</button>
                <button type="submit" name="helpful" value="0" class="hc-btn--quiet">{{ __('help::help.feedback.no') }}</button>
            </div>
        </form>
    </div>
    <div class="hc-fb-yes">
        <p class="hc-thanks" tabindex="-1">{{ __('help::help.feedback.glad') }}</p>
    </div>
    <div class="hc-fb-no">
        <form method="post" action="{{ $action }}">
            @csrf
            <input type="hidden" name="helpful" value="0">
            @if (is_string($honeypot = config('help-center.feedback.honeypot')) && $honeypot !== '')
                <div class="hc-sr" aria-hidden="true"><label>{{ __('help::help.feedback.honeypot') }} <input type="text" name="{{ $honeypot }}" tabindex="-1" autocomplete="off"></label></div>
            @endif
            <h2>{{ __('help::help.feedback.sorry') }}</h2>
            <label for="hc-feedback-comment">{{ __('help::help.feedback.tell_us') }} <span class="hc-muted">{{ __('help::help.feedback.optional') }}</span></label>
            <textarea id="hc-feedback-comment" name="comment" maxlength="500" rows="3" placeholder="{{ __('help::help.feedback.placeholder') }}"></textarea>
            @error('comment') <p class="hc-error">{{ $message }}</p> @enderror
            <div class="hc-row">
                <button type="submit">{{ __('help::help.feedback.send') }}</button>
            </div>
        </form>
    </div>
    <div class="hc-fb-done">
        <p class="hc-thanks" tabindex="-1">{{ __('help::help.feedback.done.'.$noun) }}</p>
    </div>
</section>
