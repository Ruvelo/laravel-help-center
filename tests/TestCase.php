<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\McpServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\HelpCenter\HelpCenter;
use Ruvelo\HelpCenter\HelpCenterServiceProvider;
use Ruvelo\HelpCenter\Models\Article;
use Ruvelo\HelpCenter\Models\Category;
use Ruvelo\HelpCenter\Tests\Fixtures\User;
use Ruvelo\Wiki\WikiServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            // Optional: laravel/mcp is a dev dependency, not a requirement.
            ...(class_exists(McpServiceProvider::class) ? [McpServiceProvider::class] : []),
            HelpCenterServiceProvider::class,
            // Optional too: ruvelo/laravel-wiki, for the wiki integration.
            ...(class_exists(WikiServiceProvider::class) ? [WikiServiceProvider::class] : []),
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('h', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', self::database());
        $app['config']->set('auth.providers.users.model', User::class);
    }

    /**
     * SQLite in memory, or the MySQL, MariaDB or PostgreSQL that
     * DB_CONNECTION names (CI runs the suite on each).
     *
     * @return array<string, mixed>
     */
    private static function database(): array
    {
        $driver = getenv('DB_CONNECTION') ?: 'sqlite';
        $driver = $driver === 'testing' ? 'sqlite' : $driver;

        if ($driver === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        return [
            'driver' => $driver,
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: ($driver === 'pgsql' ? '5432' : '3306'),
            'database' => getenv('DB_DATABASE') ?: 'help_test',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset' => $driver === 'pgsql' ? 'utf8' : 'utf8mb4',
            'collation' => $driver === 'pgsql' ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ];
    }

    /**
     * The app's users table is a fixture migration, so RefreshDatabase
     * builds it with the help center's.
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->app->afterResolving('migrator', fn ($migrator) => $migrator->path(__DIR__.'/Fixtures/migrations'));
    }

    protected function tearDown(): void
    {
        HelpCenter::flush();

        parent::tearDown();
    }

    protected function user(string $name = 'Ada', bool $editor = false): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => strtolower($name).'@example.com',
            'password' => 'secret',
            'is_editor' => $editor,
        ]);
    }

    /**
     * Defines the gate the way a host app would, and returns an editor.
     */
    protected function editor(string $name = 'Maya'): User
    {
        Gate::define('help-center-edit', fn (User $user) => (bool) $user->is_editor);

        return $this->user($name, editor: true);
    }

    protected function category(string $name = 'Billing', ?string $icon = '💳'): Category
    {
        return (new Category)->commit(['name' => $name, 'icon' => $icon, 'description' => "All about {$name}."]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function article(string $title, string $body = 'Some text.', ?Category $category = null, string $status = Article::PUBLISHED, array $attributes = []): Article
    {
        return (new Article)->commit([
            'title' => $title,
            'body' => $body,
            'status' => $status,
            'category_id' => $category?->id,
            ...$attributes,
        ]);
    }
}
