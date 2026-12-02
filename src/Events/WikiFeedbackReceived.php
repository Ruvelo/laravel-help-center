<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\HelpCenter\Models\WikiFeedback;

/**
 * Fired when a visitor votes on a wiki page shown in the help center, and
 * again when they add a comment to their "No" vote ($commented is then true).
 */
final class WikiFeedbackReceived
{
    use Dispatchable;

    public function __construct(
        public readonly WikiFeedback $feedback,
        public readonly bool $commented = false,
    ) {}
}
