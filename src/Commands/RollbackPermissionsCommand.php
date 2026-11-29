<?php

namespace Fronx\PermissionMigrations\Commands;

use Fronx\PermissionMigrations\Commands\Concerns\DescribesTeamMigrations;
use Fronx\PermissionMigrations\PermissionMigrator;
use Illuminate\Console\Command;

class RollbackPermissionsCommand extends Command
{
    use DescribesTeamMigrations;

    protected $signature = 'permission:rollback {--team= : Only roll back the migrations of this team}';

    protected $description = 'Roll back the last batch of permission migrations of every team';

    public function handle(PermissionMigrator $permissionMigrator): int
    {
        $rolledBackMigrationsByTeam = $permissionMigrator->rollback($this->option('team'));

        if (collect($rolledBackMigrationsByTeam)->flatten()->isEmpty()) {
            $this->components->info('Nothing to roll back.');

            return self::SUCCESS;
        }

        $this->components->info('Rolling back permission migrations.');

        foreach ($rolledBackMigrationsByTeam as $teamId => $rolledBackMigrations) {
            foreach ($rolledBackMigrations as $rolledBackMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $rolledBackMigration), '<fg=green;options=bold>DONE</>');
            }
        }

        return self::SUCCESS;
    }
}
