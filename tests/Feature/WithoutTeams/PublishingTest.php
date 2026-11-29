<?php

use Illuminate\Support\ServiceProvider;

it('offers its config and migrations to publish', function () {
    expect(ServiceProvider::publishableGroups())
        ->toContain('permission-migrations-config', 'permission-migrations-migrations');
});
