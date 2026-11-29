<?php

namespace Fronx\PermissionMigrations;

use Closure;
use LogicException;
use Spatie\Permission\PermissionRegistrar;

class PermissionMigrations
{
    /** @var (Closure(): iterable<int|string>)|null */
    private static ?Closure $teamsResolver = null;

    /** @var (Closure(int|string, Closure(): mixed): mixed)|null */
    private static ?Closure $teamContextRunner = null;

    /**
     * Tell the package which teams the permission migrations run for.
     *
     * @param  Closure(): iterable<int|string>  $teamsResolver
     */
    public static function resolveTeamsUsing(Closure $teamsResolver): void
    {
        self::$teamsResolver = $teamsResolver;
    }

    /**
     * Run the migrations of each team inside the app's own context for it, such as an initialized tenant.
     *
     * @param  Closure(int|string, Closure(): mixed): mixed  $teamContextRunner
     */
    public static function runInTeamUsing(Closure $teamContextRunner): void
    {
        self::$teamContextRunner = $teamContextRunner;
    }

    /**
     * @return list<int|string>
     */
    public static function teams(): array
    {
        if (self::$teamsResolver === null) {
            throw new LogicException('Permission teams are enabled: register the teams with PermissionMigrations::resolveTeamsUsing() in a service provider.');
        }

        return collect((self::$teamsResolver)())->values()->all();
    }

    /**
     * Run a callback as the given team, with the app's context runner or by switching the Spatie team.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $runAsTeam
     * @return TResult
     */
    public static function runInTeam(int|string $teamId, Closure $runAsTeam): mixed
    {
        if (self::$teamContextRunner !== null) {
            return (self::$teamContextRunner)($teamId, $runAsTeam);
        }

        $permissionRegistrar = app(PermissionRegistrar::class);
        $previousTeamId = $permissionRegistrar->getPermissionsTeamId();
        $permissionRegistrar->setPermissionsTeamId($teamId);

        try {
            return $runAsTeam();
        } finally {
            $permissionRegistrar->setPermissionsTeamId($previousTeamId);
        }
    }

    public static function forgetTeamResolvers(): void
    {
        self::$teamsResolver = null;
        self::$teamContextRunner = null;
    }
}
