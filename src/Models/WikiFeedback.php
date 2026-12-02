<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Ruvelo\HelpCenter\Events\WikiFeedbackReceived;

/**
 * One visitor's answer to "Was this helpful?" on a wiki page shown in the
 * help center. Keyed by the page's slug, since the page itself belongs to
 * ruvelo/laravel-wiki.
 *
 * @property int $id
 * @property string $page_slug
 * @property bool $helpful
 * @property string|null $comment
 * @property string $visitor
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class WikiFeedback extends Model
{
    protected $fillable = ['page_slug', 'helpful', 'comment', 'visitor'];

    protected $hidden = ['visitor'];

    protected function casts(): array
    {
        return ['helpful' => 'boolean'];
    }

    public function getTable(): string
    {
        return config('help-center.table_prefix', 'help_').'wiki_feedback';
    }

    /**
     * The visitor's vote on the page, if any.
     */
    public static function from(string $pageSlug, string $visitor): ?self
    {
        return static::query()->where('page_slug', $pageSlug)->where('visitor', hash('sha256', $visitor))->first();
    }

    /**
     * Record a vote, once per visitor per page. Like articles, a "No" may
     * get its comment in a second post.
     */
    public static function record(string $pageSlug, string $visitor, bool $helpful, ?string $comment = null): self
    {
        $comment = trim((string) $comment);
        $comment = $comment === '' ? null : $comment;

        $existing = static::from($pageSlug, $visitor);

        if ($existing !== null) {
            if ($comment !== null && ! $existing->helpful && $existing->comment === null) {
                $existing->comment = $comment;
                $existing->save();
                event(new WikiFeedbackReceived($existing, commented: true));
            }

            return $existing;
        }

        try {
            $feedback = static::query()->create([
                'page_slug' => $pageSlug,
                'visitor' => hash('sha256', $visitor),
                'helpful' => $helpful,
                'comment' => $helpful ? null : $comment,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The same visitor voted twice at once; the other vote won.
            return static::query()->where('page_slug', $pageSlug)->where('visitor', hash('sha256', $visitor))->firstOrFail();
        }

        event(new WikiFeedbackReceived($feedback));

        return $feedback;
    }
}
