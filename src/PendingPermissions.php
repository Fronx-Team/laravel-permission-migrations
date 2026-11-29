<?php

namespace Fronx\PermissionMigrations;

use BackedEnum;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\PermissionRegistrar;

class PendingPermissions
{
    /**
     * @param  list<Permission>  $permissions
     */
    public function __construct(
        private readonly array $permissions,
        private readonly string $guardName,
    ) {}

    /**
     * Give the permissions to these roles of the current team, creating the roles that are missing.
     */
    public function for(BackedEnum|string ...$roleNames): static
    {
        $roleClass = app(PermissionRegistrar::class)->getRoleClass();

        foreach ($roleNames as $roleName) {
            $roleClass::findOrCreate(Migration::nameOf($roleName), $this->guardName)
                ->givePermissionTo($this->permissions);
        }

        return $this;
    }
}
