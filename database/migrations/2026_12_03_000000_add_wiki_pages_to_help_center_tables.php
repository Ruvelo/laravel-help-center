<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: lets a category list wiki pages (ruvelo/laravel-wiki), and keeps
 * "Was this helpful?" votes on them. Harmless when the wiki isn't installed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('help-center.table_prefix', 'help_');

        Schema::table($prefix.'categories', function (Blueprint $table) {
            // Wiki page slugs, in order, and/or a wiki space to include whole.
            $table->json('wiki_pages')->nullable();
            $table->string('wiki_space')->nullable();
        });

        Schema::create($prefix.'wiki_feedback', function (Blueprint $table) {
            $table->id();
            // The wiki page's slug: pages live in another package's tables.
            $table->string('page_slug');
            $table->boolean('helpful');
            $table->string('comment', 1000)->nullable();
            // A hash of the visitor's cookie, or of the signed-in user's ID.
            $table->string('visitor', 64);
            $table->timestamps();

            $table->unique(['page_slug', 'visitor']);
            $table->index(['helpful', 'created_at']);
        });
    }

    public function down(): void
    {
        $prefix = config('help-center.table_prefix', 'help_');

        Schema::dropIfExists($prefix.'wiki_feedback');

        Schema::table($prefix.'categories', function (Blueprint $table) {
            $table->dropColumn(['wiki_pages', 'wiki_space']);
        });
    }
};
