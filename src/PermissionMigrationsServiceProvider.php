<?php

namespace Fronx\PermissionMigrations;

use Fronx\PermissionMigrations\Commands\MakePermissionMigrationCommand;
use Fronx\PermissionMigrations\Commands\MigratePermissionsCommand;
use Fronx\PermissionMigrations\Commands\PermissionMigrationsStatusCommand;
use Fronx\PermissionMigrations\Commands\RollbackPermissionsCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class PermissionMigrationsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-permission-migrations')
            ->hasConfigFile()
            ->hasMigrations(['create_permission_migrations_table', 'add_group_to_permissions_table'])
            ->hasCommands([
                MakePermissionMigrationCommand::class,
                MigratePermissionsCommand::class,
                PermissionMigrationsStatusCommand::class,
                RollbackPermissionsCommand::class,
            ]);
    }
}
