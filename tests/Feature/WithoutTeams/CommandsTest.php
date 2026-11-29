<?php

use Fronx\PermissionMigrations\Migration;

it('migrates, shows the status and rolls back from the console', function () {
    $this->usePermissionMigrations('add_product_permissions');

    $this->artisan('permission:migrate')
        ->expectsOutputToContain('2026_01_01_000000_add_product_permissions')
        ->assertSuccessful();

    $this->artisan('permission:migrate')->expectsOutputToContain('Nothing to migrate.')->assertSuccessful();

    $this->artisan('permission:migrate:status')->expectsOutputToContain('Ran')->assertSuccessful();

    $this->artisan('permission:rollback')
        ->expectsOutputToContain('2026_01_01_000000_add_product_permissions')
        ->assertSuccessful();

    $this->artisan('permission:rollback')->expectsOutputToContain('Nothing to roll back.')->assertSuccessful();
});

it('creates a permission migration in its group', function () {
    $this->artisan('make:permission-migration', ['name' => 'AddReportPermissions', '--group' => 'reports'])
        ->assertSuccessful();

    $createdMigration = collect(glob(config('permission-migrations.path').'/*_add_report_permissions.php'))->sole();

    expect(file_get_contents($createdMigration))->toContain("protected ?string \$group = 'reports';")
        ->and(require $createdMigration)->toBeInstanceOf(Migration::class);
});
