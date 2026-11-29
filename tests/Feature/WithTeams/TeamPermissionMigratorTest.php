<?php

use Fronx\PermissionMigrations\PermissionMigrations;
use Fronx\PermissionMigrations\PermissionMigrator;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    PermissionMigrations::resolveTeamsUsing(fn () => [1, 2]);

    $this->usePermissionMigrations('add_product_permissions');
});

it('runs the migrations once for each team', function () {
    expect(app(PermissionMigrator::class)->migrate())->toBe([
        1 => ['2026_01_01_000000_add_product_permissions'],
        2 => ['2026_01_01_000000_add_product_permissions'],
    ])->and(Role::where('name', 'owner')->pluck('team_id')->sort()->values()->all())->toBe([1, 2]);
});

it('gives the roles of each team their permissions', function () {
    app(PermissionMigrator::class)->migrate();

    foreach ([1, 2] as $teamId) {
        setPermissionsTeamId($teamId);

        expect(Role::findByName('owner')->hasPermissionTo('products.view'))->toBeTrue();
    }
});

it('migrates only the given team', function () {
    $permissionMigrator = app(PermissionMigrator::class);

    expect($permissionMigrator->migrate(2))->toBe([2 => ['2026_01_01_000000_add_product_permissions']])
        ->and($permissionMigrator->status())->toBe([
            1 => ['ran' => [], 'pending' => ['2026_01_01_000000_add_product_permissions']],
            2 => ['ran' => ['2026_01_01_000000_add_product_permissions'], 'pending' => []],
        ]);
});

it('runs each team inside the context the app provides', function () {
    $teamsRunInContext = [];

    PermissionMigrations::runInTeamUsing(function (int|string $teamId, Closure $runAsTeam) use (&$teamsRunInContext) {
        $teamsRunInContext[] = $teamId;
        setPermissionsTeamId($teamId);

        return $runAsTeam();
    });

    app(PermissionMigrator::class)->migrate();

    expect($teamsRunInContext)->toBe([1, 2]);
});

it('puts the Spatie team back after running as each team', function () {
    setPermissionsTeamId(7);

    app(PermissionMigrator::class)->migrate();

    expect(getPermissionsTeamId())->toBe(7);
});

it('asks the app for its teams when none are registered', function () {
    PermissionMigrations::forgetTeamResolvers();

    app(PermissionMigrator::class)->migrate();
})->throws(LogicException::class, 'resolveTeamsUsing');

it('migrates one team from the console', function () {
    $this->artisan('permission:migrate', ['--team' => 2])
        ->expectsOutputToContain('[2] 2026_01_01_000000_add_product_permissions')
        ->assertSuccessful();
});
