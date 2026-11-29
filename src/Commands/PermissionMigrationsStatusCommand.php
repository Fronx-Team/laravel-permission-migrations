<?php

namespace Fronx\PermissionMigrations\Commands;

use Fronx\PermissionMigrations\Commands\Concerns\DescribesTeamMigrations;
use Fronx\PermissionMigrations\PermissionMigrator;
use Illuminate\Console\Command;

class PermissionMigrationsStatusCommand extends Command
{
    use DescribesTeamMigrations;

    protected $signature = 'permission:migrate:status';

    protected $description = 'Show which permission migrations ran and which are pending, for every team';

    public function handle(PermissionMigrator $permissionMigrator): int
    {
        $statusByTeam = $permissionMigrator->status();

        if (collect($statusByTeam)->flatten()->isEmpty()) {
            $this->components->info('No permission migrations found.');

            return self::SUCCESS;
        }

        foreach ($statusByTeam as $teamId => $teamStatus) {
            foreach ($teamStatus['ran'] as $ranMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $ranMigration), '<fg=green;options=bold>Ran</>');
            }

            foreach ($teamStatus['pending'] as $pendingMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $pendingMigration), '<fg=yellow;options=bold>Pending</>');
            }
        }

        return self::SUCCESS;
    }
}
