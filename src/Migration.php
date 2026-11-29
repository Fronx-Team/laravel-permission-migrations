<?php

namespace Fronx\PermissionMigrations;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\PermissionRegistrar;

abstract class Migration
{
    protected ?string $group = null;

    protected ?string $guard = null;

    private ?string $groupOfNextPermissions = null;

    abstract public function up(): void;

    abstract public function down(): void;

    /**
     * Register permissions in the global catalogue, ready to be given to roles with for().
     */
    protected function create(BackedEnum|string ...$permissionNames): PendingPermissions
    {
        $permissionsGroup = $this->takePermissionsGroup();
        $permissionClass = app(PermissionRegistrar::class)->getPermissionClass();

        $createdPermissions = array_map(
            fn (BackedEnum|string $permissionName) => $permissionClass::firstOrCreate(
                ['name' => self::nameOf($permissionName), 'guard_name' => $this->guardName()],
                $permissionsGroup === null ? [] : ['group' => $permissionsGroup],
            ),
            $permissionNames,
        );

        return new PendingPermissions($createdPermissions, $this->guardName());
    }

    /**
     * Take permissions away from the roles and members of the current team, then remove them from the catalogue once no team uses them.
     */
    protected function drop(BackedEnum|string ...$permissionNames): void
    {
        $droppedPermissions = app(PermissionRegistrar::class)->getPermissionClass()::query()
            ->where('guard_name', $this->guardName())
            ->whereIn('name', array_map(self::nameOf(...), $permissionNames))
            ->get();

        foreach ($droppedPermissions as $droppedPermission) {
            $this->revokeFromCurrentTeam($droppedPermission);

            if (! $this->isGrantedAnywhere($droppedPermission)) {
                $droppedPermission->delete();
            }
        }
    }

    /**
     * Put the permissions of the next create() in another group than the migration's.
     */
    protected function group(string $permissionsGroup): static
    {
        $this->groupOfNextPermissions = $permissionsGroup;

        return $this;
    }

    public static function nameOf(BackedEnum|string $name): string
    {
        return $name instanceof BackedEnum ? (string) $name->value : $name;
    }

    private function revokeFromCurrentTeam(PermissionContract&Model $droppedPermission): void
    {
        $permissionRegistrar = app(PermissionRegistrar::class);
        $currentTeamId = $permissionRegistrar->getPermissionsTeamId();

        $currentTeamRoles = $droppedPermission->roles();
        $currentTeamDirectGrants = DB::table(config('permission.table_names.model_has_permissions'))
            ->where($permissionRegistrar->pivotPermission, $droppedPermission->getKey());

        if ($permissionRegistrar->teams) {
            $currentTeamRoles->where($currentTeamRoles->getRelated()->qualifyColumn($permissionRegistrar->teamsKey), $currentTeamId);
            $currentTeamDirectGrants->where($permissionRegistrar->teamsKey, $currentTeamId);
        }

        $droppedPermission->roles()->detach($currentTeamRoles->get());
        $currentTeamDirectGrants->delete();
    }

    private function isGrantedAnywhere(PermissionContract&Model $droppedPermission): bool
    {
        $pivotPermission = app(PermissionRegistrar::class)->pivotPermission;

        return DB::table(config('permission.table_names.role_has_permissions'))->where($pivotPermission, $droppedPermission->getKey())->exists()
            || DB::table(config('permission.table_names.model_has_permissions'))->where($pivotPermission, $droppedPermission->getKey())->exists();
    }

    private function takePermissionsGroup(): ?string
    {
        $permissionsGroup = $this->groupOfNextPermissions ?? $this->group;
        $this->groupOfNextPermissions = null;

        return $permissionsGroup;
    }

    private function guardName(): string
    {
        return $this->guard ?? config('permission-migrations.guard');
    }
}
