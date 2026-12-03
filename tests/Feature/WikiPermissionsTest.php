<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Tests\Feature;

use Ruvelo\HelpCenter\HelpCenter;
use Ruvelo\HelpCenter\Tests\TestCase;
use Ruvelo\Wiki\Models\Page;
use Ruvelo\Wiki\Models\Space;
use Ruvelo\Wiki\Wiki;

/**
 * laravel-wiki 1.3 has spaces and permissions: the help center only ever
 * shows what a guest may read in the wiki, whatever a category lists.
 */
class WikiPermissionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(Space::class)) {
            $this->markTestSkipped('Needs ruvelo/laravel-wiki 1.3 or later.');
        }
    }

    public function test_a_page_in_a_private_space_is_never_shown_even_when_listed(): void
    {
        $this->category('Billing');
        Space::create(['name' => 'HR', 'slug' => 'hr', 'visibility' => Space::PRIVATE]);
        Wiki::write('Salaries', 'Secret salary table.', 'First draft', null, space: 'hr');
        Wiki::create('Refund policy', 'Refunds within 30 days.');
        HelpCenter::embedWiki('billing', pages: ['Salaries', 'Refund policy']);

        $this->assertSame(['refund-policy'], HelpCenter::wikiPages('billing')->pluck('slug')->all());
        $this->assertHidden('billing', 'salaries', 'Salaries', 'salary');

        // Signed-in editors and readers get the public view too.
        $this->actingAs($this->editor())->get('/help/categories/billing/wiki/salaries')->assertNotFound();
    }

    public function test_a_members_only_page_is_hidden_from_guests(): void
    {
        $this->category('Billing');
        Wiki::create('Partner pricing', 'Members-only discount table.');
        Page::query()->where('slug', 'partner-pricing')->update(['visibility' => Space::MEMBERS]);
        HelpCenter::embedWiki('billing', pages: ['Partner pricing']);

        $this->assertSame([], HelpCenter::wikiPages('billing')->pluck('slug')->all());
        $this->assertHidden('billing', 'partner-pricing', 'Partner pricing', 'discount');
    }

    public function test_a_page_in_a_members_space_is_hidden_from_guests(): void
    {
        $this->category('Billing');
        Space::create(['name' => 'Customers', 'slug' => 'customers', 'visibility' => Space::MEMBERS]);
        Wiki::write('Partner pricing', 'Members-only discount table.', 'x', null, space: 'customers');
        HelpCenter::embedWiki('billing', pages: ['Partner pricing']);

        $this->assertHidden('billing', 'partner-pricing', 'Partner pricing', 'discount');
    }

    public function test_a_public_page_is_shown(): void
    {
        $this->category('Billing');
        Wiki::create('Refund policy', 'Refunds within 30 days.');
        HelpCenter::embedWiki('billing', pages: ['Refund policy']);

        $this->get('/help/categories/billing')->assertOk()->assertSee('Refund policy');
        $this->get('/help/categories/billing/wiki/refund-policy')->assertOk()->assertSee('Refunds within 30 days.');
        $this->get('/help/search?q=refunds')->assertOk()->assertSee('Refund policy');
    }

    public function test_a_space_lists_its_public_pages_by_slug_or_name(): void
    {
        $this->category('Guides');
        $this->category('Handbook');
        Space::create(['name' => 'Getting started', 'slug' => 'getting-started']);
        Wiki::write('Install', 'Run composer.', 'x', null, space: 'getting-started');
        Wiki::write('Configure', 'Edit the config.', 'x', null, space: 'getting-started');
        Wiki::create('Unrelated', 'Elsewhere.');
        Wiki::create('Hidden step', 'Internal only.');
        $hidden = Page::query()->where('slug', 'hidden-step')->firstOrFail();
        $hidden->forceFill(['space_id' => Space::query()->where('slug', 'getting-started')->value('id'), 'visibility' => Space::PRIVATE])->save();

        HelpCenter::embedWiki('guides', space: 'getting-started');
        HelpCenter::embedWiki('handbook', space: 'Getting started');

        $this->assertSame(['configure', 'install'], HelpCenter::wikiPages('guides')->pluck('slug')->all());
        $this->assertSame(['configure', 'install'], HelpCenter::wikiPages('handbook')->pluck('slug')->all());
        $this->get('/help/categories/guides/wiki/install')->assertOk()->assertSee('Run composer.');
        $this->get('/help/categories/guides/wiki/unrelated')->assertNotFound();
        $this->get('/help/categories/guides/wiki/hidden-step')->assertNotFound();
    }

    public function test_a_private_space_lists_nothing(): void
    {
        $this->category('Guides');
        Space::create(['name' => 'HR', 'slug' => 'hr', 'visibility' => Space::PRIVATE]);
        Wiki::write('Salaries', 'Secret salary table.', 'x', null, space: 'hr');
        HelpCenter::embedWiki('guides', space: 'hr');

        $this->assertSame([], HelpCenter::wikiPages('guides')->pluck('slug')->all());
        $this->get('/help/categories/guides/wiki/salaries')->assertNotFound();
    }

    private function assertHidden(string $category, string $slug, string $title, string $word): void
    {
        $this->get("/help/categories/{$category}")->assertOk()->assertDontSee($title);
        $this->get("/help/categories/{$category}/wiki/{$slug}")->assertNotFound();
        $this->post("/help/categories/{$category}/wiki/{$slug}/feedback", ['helpful' => '1'])->assertNotFound();
        $this->get('/help/search?q='.$word)->assertOk()->assertDontSee($title);
        $this->getJson('/help/search/suggest?q='.$word)->assertOk()->assertDontSee($title);
        $this->get('/help')->assertOk()->assertDontSee($title);
    }
}
