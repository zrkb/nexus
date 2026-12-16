<?php

namespace Nexus\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Scout\ScoutServiceProvider;
use Nexus\Models\Admin;
use Nexus\Models\Permission;
use Nexus\NexusServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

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
     * Create the tables of the permissions and of the test models.
     *
     * @return void
     */
    protected function defineDatabaseMigrations()
    {
        (require __DIR__ . '/../vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();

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

        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('customer');
            $table->timestamps();
        });
    }

    /**
     * Sign in as an admin with some permissions.
     *
     * @param  string  ...$permissions
     * @return \Nexus\Models\Admin
     */
    protected function actingAsAdmin(string ...$permissions): Admin
    {
        $admin = Admin::create([
            'firstname' => 'Ana',
            'lastname' => 'Admin',
            'email' => 'ana@example.com',
            'password' => 'secret',
        ]);

        foreach ($permissions as $permission) {
            $admin->givePermissionTo(Permission::create(['name' => $permission, 'guard_name' => 'admin']));
        }

        $this->actingAs($admin, 'admin');

        return $admin;
    }
}
