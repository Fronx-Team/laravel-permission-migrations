<?php

namespace Fronx\PermissionMigrations;

use BackedEnum;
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
     * Remove permissions from the global catalogue, which removes them from the roles of every team.
     */
    protected function drop(BackedEnum|string ...$permissionNames): void
    {
        app(PermissionRegistrar::class)->getPermissionClass()::query()
            ->where('guard_name', $this->guardName())
            ->whereIn('name', array_map(self::nameOf(...), $permissionNames))
            ->delete();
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
