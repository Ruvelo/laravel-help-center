<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Tests\Feature;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Vite;
use Ruvelo\HelpCenter\HelpCenterServiceProvider;
use Ruvelo\HelpCenter\Models\Feedback;
use Ruvelo\HelpCenter\Tests\TestCase;

class HardeningTest extends TestCase
{
    public function test_there_is_no_honeypot_by_default(): void
    {
        $this->article('Refunds');

        $this->get('/help/articles/refunds')->assertDontSee('Leave this empty');
        $this->post('/help/articles/refunds/feedback', ['helpful' => '0', 'comment' => 'Too short.', 'website' => 'x']);

        $this->assertSame(1, Feedback::query()->count());
    }

    public function test_the_honeypot_quietly_drops_bots(): void
    {
        config(['help-center.feedback.honeypot' => 'website']);
        $article = $this->article('Refunds');

        $this->get('/help/articles/refunds')->assertSee('name="website"', false);

        $this->postJson('/help/articles/refunds/feedback', ['helpful' => '0', 'comment' => 'Buy pills', 'website' => 'https://spam.example'])
            ->assertOk()->assertExactJson(['state' => 'done']);
        $this->post('/help/articles/refunds/feedback', ['helpful' => '0', 'comment' => 'Buy pills', 'website' => 'https://spam.example'])
            ->assertRedirect(route('help.articles.show', 'refunds').'#feedback');

        $this->assertSame(0, Feedback::query()->count());
        $this->assertSame(0, $article->fresh()?->not_helpful_count);

        // People leave it empty, and are counted.
        $this->post('/help/articles/refunds/feedback', ['helpful' => '0', 'comment' => 'Unclear.', 'website' => '']);
        $this->assertSame(1, Feedback::query()->count());
    }

    public function test_an_enabled_mcp_server_without_laravel_mcp_is_logged(): void
    {
        Log::shouldReceive('warning')->once()->withArgs(fn (string $message) => str_contains($message, 'composer require laravel/mcp'));

        $provider = new class($this->app) extends HelpCenterServiceProvider
        {
            protected function mcpInstalled(): bool
            {
                return false;
            }

            public function check(): void
            {
                $this->registerMcpIfInstalled();
            }
        };

        $provider->check();
    }

    public function test_strings_are_translatable(): void
    {
        app('translator')->addLines(['help.feedback.yes' => 'Oui', 'help.home.headline' => 'Comment pouvons-nous aider ?'], 'en', 'help');
        $this->article('Refunds');

        $this->get('/help')->assertSee('Comment pouvons-nous aider ?');
        $this->get('/help/articles/refunds')->assertSee('>Oui</button>', false);
    }

    public function test_inline_tags_carry_the_csp_nonce(): void
    {
        Vite::useCspNonce('n0nce');
        $this->article('Refunds');

        $html = (string) $this->get('/help/articles/refunds')->getContent();

        $this->assertSame(substr_count($html, '<style'), preg_match_all('/<style[^>]*\bnonce="n0nce"/', $html));
        $this->assertSame(substr_count($html, '<script'), preg_match_all('/<script[^>]*\bnonce="n0nce"/', $html));
        $this->assertGreaterThan(0, substr_count($html, '<script'));

        $edit = (string) $this->actingAs($this->editor())->get(route('help.manage.articles.edit', 'refunds'))->getContent();
        $this->assertStringNotContainsString('onsubmit=', $edit);
        $this->assertSame(substr_count($edit, '<script'), preg_match_all('/<script[^>]*\bnonce="n0nce"/', $edit));
    }
}
