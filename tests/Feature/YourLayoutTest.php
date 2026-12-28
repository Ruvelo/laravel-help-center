<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Tests\Feature;

use Illuminate\Support\Facades\Vite;
use Ruvelo\HelpCenter\Tests\TestCase;

final class YourLayoutTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['view']->addLocation(__DIR__.'/../Fixtures/views');
    }

    public function test_without_a_layout_the_help_center_is_a_page_of_its_own(): void
    {
        $this->article('Refunds', 'Ask **us**.');

        $this->get('/help/articles/refunds')->assertOk()
            ->assertSee('<body class="ruvelo-help-center hc">', false)
            ->assertSee('<strong>us</strong>', false)
            ->assertSee('prefers-color-scheme', false)
            ->assertDontSee('ruvelo-help-center--embedded');
    }

    public function test_inside_your_layout_between_your_header_and_footer(): void
    {
        config(['help-center.layout.view' => 'site']);
        $this->article('Refunds', 'Ask **us**.');

        $html = $this->get('/help/articles/refunds')->assertOk()
            ->assertSeeInOrder(["The site's header", 'ruvelo-help-center--embedded', 'hc-bar', '<strong>us</strong>', "The site's footer"], false)
            ->assertSee('<title>Refunds · Site</title>', false)
            ->assertSee('var(--ruvelo-accent', false)
            ->getContent();

        // It leaves your page alone: no colour scheme, no OS dark mode.
        $this->assertStringNotContainsString('color-scheme', $html);
        $this->assertStringNotContainsString('<body class="ruvelo-help-center', $html);
        $this->assertSame(1, substr_count($html, '<strong>us</strong>'));
    }

    public function test_styles_and_head_tags_go_in_your_head_section_when_you_name_one(): void
    {
        config(['help-center.layout.view' => 'site', 'help-center.layout.head_section' => 'head']);
        $this->article('Refunds', 'Ask us.');

        $this->get('/help/articles/refunds')->assertOk()
            ->assertSeeInOrder(['<head>', '<meta name="description" content="Ask us.">', '<style', '</head>', "The site's header", 'ruvelo-help-center--embedded'], false);
    }

    public function test_the_home_page_fills_your_section_too(): void
    {
        config(['help-center.layout.view' => 'site']);

        $this->get('/help')->assertOk()
            ->assertSeeInOrder(["The site's header", 'ruvelo-help-center--embedded', 'How can we help?', "The site's footer"], false);
    }

    public function test_views_published_before_keep_their_embedded_page(): void
    {
        $dir = resource_path('views/vendor/help');
        @mkdir($dir, 0777, true);
        file_put_contents($dir.'/embedded.blade.php', "@extends(config('help-center.layout'))\n@section(config('help-center.section', 'content'))<p>Old published frame</p>@endsection\n");
        $this->app['view']->prependNamespace('help', $dir); // as loadViewsFrom does when the folder exists at boot

        $this->article('Refunds', 'Ask **us**.');

        try {
            $this->get('/help/articles/refunds')->assertOk()->assertDontSee('Old published frame');

            config(['help-center.layout' => ['view' => 'site', 'section' => 'content', 'head_section' => null]]);
            $this->get('/help/articles/refunds')->assertOk()->assertSeeInOrder(["The site's header", 'Old published frame', "The site's footer"]);
        } finally {
            @unlink($dir.'/embedded.blade.php');
        }
    }

    public function test_the_shared_ruvelo_settings_work_and_help_center_ones_win(): void
    {
        $this->assertSame('content', config('help-center.layout.section'));

        putenv('RUVELO_LAYOUT=site');
        putenv('HELP_CENTER_SECTION=main');
        try {
            $config = require __DIR__.'/../../config/help-center.php';
        } finally {
            putenv('RUVELO_LAYOUT');
            putenv('HELP_CENTER_SECTION');
        }

        $this->assertSame(['view' => 'site', 'section' => 'main', 'head_section' => null], $config['layout']);
    }

    public function test_a_broken_layout_still_lets_editors_in(): void
    {
        config(['help-center.layout.view' => 'broken']);

        $this->actingAs($this->editor())->get('/help/manage')->assertOk()
            ->assertSee('<body class="ruvelo-help-center hc">', false);
    }

    public function test_the_tags_carry_the_csp_nonce_inside_your_layout(): void
    {
        config(['help-center.layout.view' => 'site']);
        Vite::useCspNonce('n0nce');

        $html = $this->get('/help')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'nonce="n0nce"')); // the style and the script
    }
}
