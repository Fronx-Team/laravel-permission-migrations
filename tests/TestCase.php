<?php

namespace Fronx\PermissionMigrations\Tests;

use Fronx\PermissionMigrations\PermissionMigrations;
use Fronx\PermissionMigrations\PermissionMigrationsServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use ReflectionProperty;
use Spatie\Permission\PermissionServiceProvider;

class TestCase extends Orchestra
{
    private string $permissionMigrationsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->forgetColumnsCachedForAnotherSchema();
        $this->createPermissionTables();

        $this->permissionMigrationsPath = sys_get_temp_dir().'/permission-migrations-'.uniqid();
        (new Filesystem)->ensureDirectoryExists($this->permissionMigrationsPath);
        config()->set('permission-migrations.path', $this->permissionMigrationsPath);
    }

    protected function tearDown(): void
    {
        PermissionMigrations::forgetTeamResolvers();
        (new Filesystem)->deleteDirectory($this->permissionMigrationsPath);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            PermissionServiceProvider::class,
            PermissionMigrationsServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('permission.teams', $this->usesTeams());
    }

    protected function usesTeams(): bool
    {
        return false;
    }

    /**
     * Add fixture permission migrations, such as add_product_permissions, to the migrations folder.
     */
    protected function usePermissionMigrations(string ...$migrationNames): void
    {
        $filesystem = new Filesystem;

        foreach ($migrationNames as $migrationName) {
            foreach ($filesystem->glob(__DIR__."/Fixtures/permissions/*_{$migrationName}.php") as $fixtureMigration) {
                $filesystem->copy($fixtureMigration, $this->permissionMigrationsPath.'/'.basename($fixtureMigration));
            }
        }
    }

    /**
     * Forget the table columns Eloquent cached during a test with the other schema, with or without teams.
     */
    private function forgetColumnsCachedForAnotherSchema(): void
    {
        (new ReflectionProperty(Model::class, 'guardableColumns'))->setValue(null, []);
    }

    private function createPermissionTables(): void
    {
        $migrationStubs = [
            __DIR__.'/../vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub',
            __DIR__.'/../database/migrations/add_group_to_permissions_table.php.stub',
            __DIR__.'/../database/migrations/create_permission_migrations_table.php.stub',
        ];

        foreach ($migrationStubs as $migrationStub) {
            (include $migrationStub)->up();
        }

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }
}
