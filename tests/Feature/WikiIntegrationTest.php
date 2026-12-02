<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Tests\Feature;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Event;
use Ruvelo\HelpCenter\Events\WikiFeedbackReceived;
use Ruvelo\HelpCenter\HelpCenter;
use Ruvelo\HelpCenter\Models\WikiFeedback;
use Ruvelo\HelpCenter\Tests\TestCase;
use Ruvelo\Wiki\Wiki;

class WikiIntegrationTest extends TestCase
{
    public function test_a_category_lists_chosen_wiki_pages_in_order(): void
    {
        $billing = $this->category('Billing');
        Wiki::create('Refund policy', "# Refunds\n\nWe refund within **30 days**.");
        Wiki::create('VAT rates', 'Rates by country.');
        Wiki::create('Internal runbook', 'Secret ops.');

        HelpCenter::embedWiki('billing', pages: ['VAT rates', 'refund-policy', 'Missing page']);

        $this->assertSame(['vat-rates', 'refund-policy'], HelpCenter::wikiPages('billing')->pluck('slug')->all());
        $this->assertSame(['vat-rates', 'refund-policy', 'missing-page'], $billing->fresh()?->wiki_pages);

        $this->get('/help/categories/billing')
            ->assertOk()
            ->assertSee('From the wiki')
            ->assertSeeInOrder(['VAT rates', 'Refund policy'])
            ->assertDontSee('Internal runbook')
            ->assertSee(route('help.wiki.show', ['billing', 'refund-policy']), false);
    }

    public function test_a_category_with_only_wiki_pages_shows_on_the_home_page_and_menu(): void
    {
        $this->category('Policies', '📜');
        Wiki::create('Refund policy', 'Within 30 days.');
        HelpCenter::embedWiki('policies', pages: ['Refund policy']);

        $this->get('/help')->assertOk()->assertSee('Policies')->assertSee('1 page');
        $this->get('/help/search')->assertSee(route('help.wiki.show', ['policies', 'refund-policy']), false);
    }

    public function test_a_wiki_page_renders_in_the_help_center_look_and_links_back(): void
    {
        $this->category('Billing');
        Wiki::create('Refund policy', "## How long\n\nWe refund within **30 days**.\n\n## Exceptions\n\nGift cards.");
        HelpCenter::embedWiki('billing', pages: ['Refund policy']);

        $this->get('/help/categories/billing/wiki/refund-policy')
            ->assertOk()
            ->assertSee('class="hc-shell"', false)
            ->assertSee('<strong>30 days</strong>', false)
            ->assertSee('On this page')
            ->assertSee('View in the wiki')
            ->assertSee('href="'.route('wiki.show', 'refund-policy').'"', false)
            ->assertSee('<link rel="canonical" href="'.route('wiki.show', 'refund-policy').'">', false)
            ->assertSee('Was this page helpful?')
            ->assertSee('aria-current="page"', false);
    }

    public function test_pages_not_listed_in_the_category_are_not_found(): void
    {
        $this->category('Billing');
        $this->category('Shipping');
        Wiki::create('Refund policy', 'Text.');
        Wiki::create('Internal runbook', 'Secret ops.');
        HelpCenter::embedWiki('billing', pages: ['Refund policy']);

        $this->get('/help/categories/billing/wiki/internal-runbook')->assertNotFound();
        $this->get('/help/categories/shipping/wiki/refund-policy')->assertNotFound();
        $this->get('/help/categories/billing/wiki/nope')->assertNotFound();
    }

    public function test_a_space_is_a_hub_page_and_the_pages_it_links_to(): void
    {
        $this->category('Guides');
        Wiki::create('Getting started', 'Read [[Install]] then [[Configure]] and [[Not written yet]].');
        Wiki::create('Install', 'Run composer.');
        Wiki::create('Configure', 'Edit the config.');
        Wiki::create('Unrelated', 'Elsewhere.');

        HelpCenter::embedWiki('guides', space: 'Getting started');

        $this->assertSame(['getting-started', 'configure', 'install'], HelpCenter::wikiPages('guides')->pluck('slug')->all());
        $this->get('/help/categories/guides/wiki/install')->assertOk()->assertSee('Run composer.');
        $this->get('/help/categories/guides/wiki/unrelated')->assertNotFound();
    }

    public function test_wiki_pages_are_searchable(): void
    {
        $this->category('Billing');
        $this->article('Download an invoice', 'Go to billing and download the refund receipt.', $this->category('Invoices'));
        Wiki::create('Refund policy', 'We refund within 30 days of purchase.');
        Wiki::create('Hidden refund notes', 'Refund internals.');
        HelpCenter::embedWiki('billing', pages: ['Refund policy']);

        $this->get('/help/search?q=refund+days')
            ->assertOk()
            ->assertSee('From the wiki')
            ->assertSee('<mark>Refund</mark> policy', false)
            ->assertDontSee('Hidden refund notes');

        $results = $this->getJson('/help/search/suggest?q=refund')->assertOk()->json('results');
        $this->assertSame(['Download an invoice', 'Refund policy'], array_column($results, 'title'));
        $this->assertSame(route('help.wiki.show', ['billing', 'refund-policy']), $results[1]['url']);
        $this->assertSame('wiki', $results[1]['source']);
    }

    public function test_was_this_helpful_works_on_wiki_pages(): void
    {
        Event::fake([WikiFeedbackReceived::class]);
        $this->category('Billing');
        Wiki::create('Refund policy', 'Text.');
        HelpCenter::embedWiki('billing', pages: ['Refund policy']);

        $this->post('/help/categories/billing/wiki/refund-policy/feedback', ['helpful' => '0'])
            ->assertRedirect(route('help.wiki.show', ['billing', 'refund-policy']).'#feedback');
        $this->get('/help/categories/billing/wiki/refund-policy')->assertSee('data-state="no"', false);

        $this->postJson('/help/categories/billing/wiki/refund-policy/feedback', ['helpful' => '0', 'comment' => 'Which countries?'])
            ->assertOk()->assertJson(['state' => 'done']);
        $this->post('/help/categories/billing/wiki/refund-policy/feedback', ['helpful' => '1']);

        $feedback = WikiFeedback::query()->sole();
        $this->assertSame(['refund-policy', false, 'Which countries?'], [$feedback->page_slug, $feedback->helpful, $feedback->comment]);
        Event::assertDispatchedTimes(WikiFeedbackReceived::class, 2);

        $this->post('/help/categories/billing/wiki/internal/feedback', ['helpful' => '1'])->assertNotFound();

        Event::assertDispatched(WikiFeedbackReceived::class, fn (WikiFeedbackReceived $event) => $event->commented);
        $this->actingAs($this->editor())->get('/help/manage/feedback')
            ->assertOk()->assertSee('Wiki pages')->assertSee('refund-policy')->assertSee('Which countries?');
    }

    public function test_a_private_wiki_is_never_shown(): void
    {
        config(['wiki.middleware' => ['web', 'auth']]);
        $this->category('Billing');
        Wiki::create('Refund policy', 'Text.');
        HelpCenter::embedWiki('billing', pages: ['Refund policy']);

        $this->get('/help/categories/billing')->assertOk()->assertDontSee('Refund policy');
        $this->get('/help/categories/billing/wiki/refund-policy')->assertNotFound();
        $this->getJson('/help/search/suggest?q=refund')->assertJsonCount(0, 'results');

        config(['help-center.wiki.require_public_wiki' => false]);
        $this->get('/help/categories/billing/wiki/refund-policy')->assertOk();
    }

    public function test_hosts_can_narrow_the_pages_and_switch_it_off(): void
    {
        $this->category('Billing');
        Wiki::create('Refund policy', 'Text.');
        Wiki::create('VAT rates', 'Text.');
        HelpCenter::embedWiki('billing', pages: ['Refund policy', 'VAT rates']);

        HelpCenter::filterWikiPagesUsing(fn (Builder $pages) => $pages->where('slug', '!=', 'vat-rates'));
        $this->assertSame(['refund-policy'], HelpCenter::wikiPages('billing')->pluck('slug')->all());
        $this->get('/help/categories/billing/wiki/vat-rates')->assertNotFound();

        config(['help-center.wiki.enabled' => false]);
        $this->assertTrue(HelpCenter::wikiPages('billing')->isEmpty());
        $this->get('/help/categories/billing/wiki/refund-policy')->assertNotFound();
        $this->get('/help/categories/billing')->assertOk()->assertDontSee('From the wiki');
    }

    public function test_link_back_can_be_turned_off(): void
    {
        config(['help-center.wiki.link_back' => false]);
        $this->category('Billing');
        Wiki::create('Refund policy', 'Text.');
        HelpCenter::embedWiki('billing', pages: ['Refund policy']);

        $this->get('/help/categories/billing/wiki/refund-policy')->assertOk()->assertDontSee('View in the wiki')
            ->assertSee('<link rel="canonical" href="'.route('help.wiki.show', ['billing', 'refund-policy']).'">', false);
    }

    public function test_editors_pick_wiki_pages_in_manage_categories(): void
    {
        $editor = $this->editor();
        $billing = $this->category('Billing');

        $this->actingAs($editor)->get('/help/manage/categories')->assertOk()->assertSee('name="wiki_pages"', false);

        $this->actingAs($editor)->put('/help/manage/categories/billing', [
            'name' => 'Billing',
            'wiki_pages' => "Refund policy\nVAT rates",
            'wiki_space' => 'Billing hub',
        ])->assertRedirect(route('help.manage.categories.index'));

        $this->assertSame(['refund-policy', 'vat-rates'], $billing->fresh()?->wiki_pages);
        $this->assertSame('Billing hub', $billing->fresh()?->wiki_space);

        // A form without the wiki fields leaves them alone; empty ones clear them.
        $this->actingAs($editor)->put('/help/manage/categories/billing', ['name' => 'Billing & invoices']);
        $this->assertSame(['refund-policy', 'vat-rates'], $billing->fresh()?->wiki_pages);

        $this->actingAs($editor)->put('/help/manage/categories/billing', ['name' => 'Billing', 'wiki_pages' => '', 'wiki_space' => '']);
        $this->assertNull($billing->fresh()?->wiki_pages);
        $this->assertNull($billing->fresh()?->wiki_space);
    }
}
