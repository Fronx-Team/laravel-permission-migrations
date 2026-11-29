<?php

namespace Fronx\PermissionMigrations\Commands;

use Fronx\PermissionMigrations\Commands\Concerns\DescribesTeamMigrations;
use Fronx\PermissionMigrations\PermissionMigrator;
use Illuminate\Console\Command;

class MigratePermissionsCommand extends Command
{
    use DescribesTeamMigrations;

    protected $signature = 'permission:migrate {--team= : Only run the migrations of this team}';

    protected $description = 'Run the pending permission migrations of every team';

    public function handle(PermissionMigrator $permissionMigrator): int
    {
        $appliedMigrationsByTeam = $permissionMigrator->migrate($this->option('team'));

        if (collect($appliedMigrationsByTeam)->flatten()->isEmpty()) {
            $this->components->info('Nothing to migrate.');

            return self::SUCCESS;
        }

        $this->components->info('Running permission migrations.');

        foreach ($appliedMigrationsByTeam as $teamId => $appliedMigrations) {
            foreach ($appliedMigrations as $appliedMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $appliedMigration), '<fg=green;options=bold>DONE</>');
            }
        }

        return self::SUCCESS;
    }
}
