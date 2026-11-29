<?php

namespace Fronx\PermissionMigrations\Commands\Concerns;

trait DescribesTeamMigrations
{
    private function teamMigrationLabel(int|string $teamId, string $migrationName): string
    {
        return $teamId === '' ? $migrationName : "[{$teamId}] {$migrationName}";
    }
}
