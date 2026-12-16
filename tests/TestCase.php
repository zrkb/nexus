<?php

namespace Nexus\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Scout\ScoutServiceProvider;
use Nexus\Models\Admin;
use Nexus\Models\Permission;
use Nexus\Models\Role;
use Nexus\NexusServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Render the pages without the published assets.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMix();
    }

    /**
     * Get the packages a host app would discover.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app)
    {
        return [NexusServiceProvider::class, PermissionServiceProvider::class, ScoutServiceProvider::class];
    }

    /**
     * Get the aliases a host app would discover.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app)
    {
        return ['Nexus' => \Nexus\Facades\Nexus::class];
    }

    /**
     * Publish the config, as nexus:install does: the package reads it while it's
     * registered, before its own defaults are merged.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('nexus', require __DIR__ . '/../config/nexus.php');
    }

    /**
     * Use a database in memory and no Scout, unless a test turns it on.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function defineEnvironment($app)
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('n', 32)));
        $app['config']->set('app.locale', 'es');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('scout.driver', null);
        $app['config']->set('activitylog.enabled', false);
    }

    /**
     * Create the tables of the permissions, the activity log and the test models.
     *
     * @return void
     */
    protected function defineDatabaseMigrations()
    {
        (require __DIR__ . '/../vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();

        foreach (['create_activity_log_table', 'add_event_column_to_activity_log_table', 'add_batch_uuid_column_to_activity_log_table'] as $migration) {
            require_once __DIR__ . "/../vendor/spatie/laravel-activitylog/database/migrations/{$migration}.php.stub";

            (new (Str::studly($migration)))->up();
        }

        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('author_id')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body')->nullable();
            $table->boolean('is_public')->default(false);
            $table->string('color')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->string('secret')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('customer');
            $table->timestamps();
        });
    }

    /**
     * Create an admin with some permissions of their own.
     *
     * @param  string  $email
     * @param  string  ...$permissions
     * @return \Nexus\Models\Admin
     */
    protected function createAdmin(string $email, string ...$permissions): Admin
    {
        $admin = Admin::create([
            'firstname' => 'Ana',
            'lastname' => 'Admin',
            'email' => $email,
            'password' => bcrypt('secret'),
        ]);

        return $admin->givePermissionTo($this->permissions(...$permissions));
    }

    /**
     * Create a role with some permissions.
     *
     * @param  string  $name
     * @param  string  ...$permissions
     * @return \Nexus\Models\Role
     */
    protected function createRole(string $name, string ...$permissions): Role
    {
        return Role::create(['name' => $name, 'guard_name' => 'admin'])->givePermissionTo($this->permissions(...$permissions));
    }

    /**
     * Get some permissions, creating the missing ones.
     *
     * @param  string  ...$names
     * @return array<int, \Nexus\Models\Permission>
     */
    protected function permissions(string ...$names): array
    {
        return array_map(fn (string $name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']), $names);
    }

    /**
     * Sign in as an admin with some permissions.
     *
     * @param  string  ...$permissions
     * @return \Nexus\Models\Admin
     */
    protected function actingAsAdmin(string ...$permissions): Admin
    {
        $admin = $this->createAdmin('ana@example.com', ...$permissions);

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    /**
     * Sign in as a developer, whose role has every permission there is.
     *
     * @param  string  ...$permissions
     * @return \Nexus\Models\Admin
     */
    protected function actingAsDeveloper(string ...$permissions): Admin
    {
        $admin = $this->createAdmin('dev@example.com');
        $admin->assignRole($this->createRole(dev_role(), ...$permissions));

        $this->actingAs($admin, 'admin');

        return $admin;
    }
}
