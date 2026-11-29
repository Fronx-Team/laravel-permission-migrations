<?php

use Fronx\PermissionMigrations\PermissionMigrations;
use Fronx\PermissionMigrations\PermissionMigrator;
use Fronx\PermissionMigrations\Tests\Fixtures\TeamMember;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    PermissionMigrations::resolveTeamsUsing(fn () => [1, 2]);

    $this->usePermissionMigrations('add_product_permissions');
});

it('takes the dropped permissions away from the roles of the rolled back team only', function () {
    $permissionMigrator = app(PermissionMigrator::class);
    $permissionMigrator->migrate();

    $permissionMigrator->rollback(1);

    expect($this->rolePermissionNames('owner', 1))->toBe([])
        ->and($this->rolePermissionNames('owner', 2))->toBe(['products.update', 'products.view'])
        ->and(Permission::where('name', 'like', 'products.%')->count())->toBe(2)
        ->and($permissionMigrator->status())->toBe([
            1 => ['ran' => [], 'pending' => ['2026_01_01_000000_add_product_permissions']],
            2 => ['ran' => ['2026_01_01_000000_add_product_permissions'], 'pending' => []],
        ]);
});

it('takes the dropped permissions away from the members of the rolled back team only', function () {
    $permissionMigrator = app(PermissionMigrator::class);
    $permissionMigrator->migrate();

    $teamMember = TeamMember::create();

    foreach ([1, 2] as $teamId) {
        setPermissionsTeamId($teamId);
        $teamMember->unsetRelation('permissions');
        $teamMember->givePermissionTo('products.update');
    }

    $permissionMigrator->rollback(1);

    expect(DB::table('model_has_permissions')->pluck('team_id')->all())->toBe([2]);
});

it('removes the dropped permissions from the catalogue once every team rolled back', function () {
    $permissionMigrator = app(PermissionMigrator::class);
    $permissionMigrator->migrate();

    $permissionMigrator->rollback();

    expect(Permission::count())->toBe(0);
});

it('gives a rolled back team its permissions again when it migrates again', function () {
    $permissionMigrator = app(PermissionMigrator::class);
    $permissionMigrator->migrate();
    $permissionMigrator->rollback(1);

    $permissionMigrator->migrate(1);

    expect($this->rolePermissionNames('owner', 1))->toBe(['products.update', 'products.view']);
});
