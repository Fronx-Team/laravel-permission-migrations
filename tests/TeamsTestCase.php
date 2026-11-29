<?php

namespace Fronx\PermissionMigrations\Tests;

use Spatie\Permission\Models\Role;

class TeamsTestCase extends TestCase
{
    protected function usesTeams(): bool
    {
        return true;
    }

    /**
     * @return list<string>
     */
    protected function rolePermissionNames(string $roleName, int $teamId): array
    {
        return Role::query()
            ->where('name', $roleName)
            ->where('team_id', $teamId)
            ->sole()
            ->permissions()
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }
}
