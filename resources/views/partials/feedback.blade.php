{{-- "Was this helpful?": works without JavaScript; the inline script posts it as JSON. --}}
<section class="hc-feedback" id="feedback" data-state="{{ $state }}" data-article="{{ $key }}" aria-live="polite">
    <div class="hc-fb-ask">
        <form method="post" action="{{ $action }}">
            @csrf
            <h2>Was this {{ $noun }} helpful?</h2>
            <div class="hc-fb-buttons">
                <button type="submit" name="helpful" value="1" class="hc-btn--quiet">Yes</button>
                <button type="submit" name="helpful" value="0" class="hc-btn--quiet">No</button>
            </div>
        </form>
    </div>
    <div class="hc-fb-yes">
        <p class="hc-thanks" tabindex="-1">Thanks! Glad it helped.</p>
    </div>
    <div class="hc-fb-no">
        <form method="post" action="{{ $action }}">
            @csrf
            <input type="hidden" name="helpful" value="0">
            <h2>Sorry about that. What were you looking for?</h2>
            <label for="hc-feedback-comment">Tell us what was missing or unclear <span class="hc-muted">(optional)</span></label>
            <textarea id="hc-feedback-comment" name="comment" maxlength="500" rows="3" placeholder="I wanted to know how to…"></textarea>
            @error('comment') <p class="hc-error">{{ $message }}</p> @enderror
            <div class="hc-row">
                <button type="submit">Send feedback</button>
            </div>
        </form>
    </div>
    <div class="hc-fb-done">
        <p class="hc-thanks" tabindex="-1">Thanks for telling us. We'll use it to improve this {{ $noun }}.</p>
    </div>
</section>
