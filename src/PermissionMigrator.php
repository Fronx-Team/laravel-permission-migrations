<?php

namespace Fronx\PermissionMigrations;

use BackedEnum;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class PermissionMigrator
{
    public function __construct(private readonly PermissionRegistrar $permissionRegistrar) {}

    /**
     * Run the pending permission migrations of every team, or of one team.
     *
     * @return array<int|string, list<string>> the migrations applied, keyed by team, or by '' without teams
     */
    public function migrate(int|string|null $onlyTeamId = null): array
    {
        $migrationFiles = $this->migrationFiles();
        $batch = $this->nextBatch();

        $appliedMigrationsByTeam = DB::transaction(fn () => $this->forEachTeam(
            $onlyTeamId,
            fn (int|string|null $teamId) => $this->migrateTeam($teamId, $migrationFiles, $batch),
        ));

        $this->permissionRegistrar->forgetCachedPermissions();

        return $appliedMigrationsByTeam;
    }

    /**
     * Roll back the last batch of permission migrations of every team, or of one team.
     *
     * @return array<int|string, list<string>> the migrations rolled back, keyed by team, or by '' without teams
     */
    public function rollback(int|string|null $onlyTeamId = null): array
    {
        $migrationFiles = $this->migrationFiles();

        $rolledBackMigrationsByTeam = DB::transaction(fn () => $this->forEachTeam(
            $onlyTeamId,
            fn (int|string|null $teamId) => $this->rollbackTeam($teamId, $migrationFiles),
        ));

        $this->permissionRegistrar->forgetCachedPermissions();

        return $rolledBackMigrationsByTeam;
    }

    /**
     * @return array<int|string, array{ran: list<string>, pending: list<string>}> keyed by team, or by '' without teams
     */
    public function status(): array
    {
        $migrationNames = array_keys($this->migrationFiles());
        $teamIds = $this->teamsAreEnabled() ? PermissionMigrations::teams() : [null];
        $statusByTeam = [];

        foreach ($teamIds as $teamId) {
            $ranMigrations = $this->ranMigrations($teamId);

            $statusByTeam[(string) $teamId] = [
                'ran' => $ranMigrations,
                'pending' => array_values(array_diff($migrationNames, $ranMigrations)),
            ];
        }

        return $statusByTeam;
    }

    /**
     * @template TResult
     *
     * @param  Closure(int|string|null): TResult  $runForTeam
     * @return array<int|string, TResult>
     */
    private function forEachTeam(int|string|null $onlyTeamId, Closure $runForTeam): array
    {
        if (! $this->teamsAreEnabled()) {
            return ['' => $runForTeam(null)];
        }

        $teamIds = $onlyTeamId === null ? PermissionMigrations::teams() : [$onlyTeamId];
        $resultsByTeam = [];

        foreach ($teamIds as $teamId) {
            $resultsByTeam[(string) $teamId] = PermissionMigrations::runInTeam($teamId, fn () => $runForTeam($teamId));
        }

        return $resultsByTeam;
    }

    /**
     * @param  array<string, string>  $migrationFiles
     * @return list<string>
     */
    private function migrateTeam(int|string|null $teamId, array $migrationFiles, int $batch): array
    {
        $this->createEnumRoles();

        $pendingMigrationFiles = array_diff_key($migrationFiles, array_flip($this->ranMigrations($teamId)));

        foreach ($pendingMigrationFiles as $migrationName => $migrationFile) {
            $this->loadMigration($migrationFile)->up();

            $this->migrationRecords()->insert([
                $this->teamKey() => $teamId,
                'migration' => $migrationName,
                'batch' => $batch,
                'ran_at' => now(),
            ]);
        }

        return array_keys($pendingMigrationFiles);
    }

    /**
     * @param  array<string, string>  $migrationFiles
     * @return list<string>
     */
    private function rollbackTeam(int|string|null $teamId, array $migrationFiles): array
    {
        $lastBatch = $this->teamMigrationRecords($teamId)->max('batch');

        if ($lastBatch === null) {
            return [];
        }

        $lastBatchMigrations = $this->teamMigrationRecords($teamId)
            ->where('batch', $lastBatch)
            ->orderByDesc('migration')
            ->pluck('migration')
            ->intersect(array_keys($migrationFiles))
            ->values()
            ->all();

        foreach ($lastBatchMigrations as $migrationName) {
            $this->loadMigration($migrationFiles[$migrationName])->down();

            $this->teamMigrationRecords($teamId)->where('migration', $migrationName)->delete();
        }

        return $lastBatchMigrations;
    }

    private function createEnumRoles(): void
    {
        /** @var class-string<BackedEnum>|null $roleEnum */
        $roleEnum = config('permission-migrations.role_enum');

        if ($roleEnum === null) {
            return;
        }

        $roleClass = $this->permissionRegistrar->getRoleClass();

        foreach ($roleEnum::cases() as $roleCase) {
            $roleClass::findOrCreate(Migration::nameOf($roleCase), config('permission-migrations.guard'));
        }
    }

    /**
     * @return array<string, string> the migration files, keyed by name, in the order they run
     */
    private function migrationFiles(): array
    {
        $migrationFiles = glob(config('permission-migrations.path').'/*.php') ?: [];
        sort($migrationFiles);

        return collect($migrationFiles)
            ->mapWithKeys(fn (string $migrationFile) => [pathinfo($migrationFile, PATHINFO_FILENAME) => $migrationFile])
            ->all();
    }

    private function loadMigration(string $migrationFile): Migration
    {
        return require $migrationFile;
    }

    /**
     * @return list<string>
     */
    private function ranMigrations(int|string|null $teamId): array
    {
        return $this->teamMigrationRecords($teamId)->pluck('migration')->all();
    }

    private function teamMigrationRecords(int|string|null $teamId): Builder
    {
        return $teamId === null
            ? $this->migrationRecords()->whereNull($this->teamKey())
            : $this->migrationRecords()->where($this->teamKey(), $teamId);
    }

    private function migrationRecords(): Builder
    {
        return DB::table(config('permission-migrations.table'));
    }

    private function nextBatch(): int
    {
        return (int) $this->migrationRecords()->max('batch') + 1;
    }

    private function teamKey(): string
    {
        return config('permission.column_names.team_foreign_key') ?? 'team_id';
    }

    private function teamsAreEnabled(): bool
    {
        return (bool) config('permission.teams');
    }
}
