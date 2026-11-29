<?php

use Fronx\PermissionMigrations\PermissionMigrator;
use Fronx\PermissionMigrations\Tests\Fixtures\TeamRole;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('registers the permissions in their group and gives them to the roles', function () {
    $this->usePermissionMigrations('add_product_permissions', 'add_invoice_permissions');

    app(PermissionMigrator::class)->migrate();

    expect(Permission::findByName('products.view')->group)->toBe('products')
        ->and(Permission::findByName('invoices.view')->group)->toBe('invoices')
        ->and(Permission::findByName('invoices.export')->group)->toBeNull()
        ->and(Role::findByName('owner')->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['invoices.export', 'invoices.view', 'products.update', 'products.view'])
        ->and(Role::findByName('accountant')->permissions->pluck('name')->all())->toBe(['invoices.view']);
});

it('runs each migration only once', function () {
    $this->usePermissionMigrations('add_product_permissions', 'add_invoice_permissions');
    $permissionMigrator = app(PermissionMigrator::class);

    expect($permissionMigrator->migrate())->toBe([
        '' => ['2026_01_01_000000_add_product_permissions', '2026_01_02_000000_add_invoice_permissions'],
    ])->and($permissionMigrator->migrate())->toBe(['' => []]);
});

it('rolls back only the last batch', function () {
    $permissionMigrator = app(PermissionMigrator::class);

    $this->usePermissionMigrations('add_product_permissions');
    $permissionMigrator->migrate();

    $this->usePermissionMigrations('add_invoice_permissions');
    $permissionMigrator->migrate();

    expect($permissionMigrator->rollback())->toBe(['' => ['2026_01_02_000000_add_invoice_permissions']])
        ->and(Permission::where('name', 'like', 'invoices.%')->exists())->toBeFalse()
        ->and(Permission::where('name', 'like', 'products.%')->count())->toBe(2)
        ->and($permissionMigrator->status())->toBe([
            '' => [
                'ran' => ['2026_01_01_000000_add_product_permissions'],
                'pending' => ['2026_01_02_000000_add_invoice_permissions'],
            ],
        ]);
});

it('creates every role of the configured enum', function () {
    config()->set('permission-migrations.role_enum', TeamRole::class);

    app(PermissionMigrator::class)->migrate();

    expect(Role::pluck('name')->sort()->values()->all())->toBe(['accountant', 'owner']);
});
