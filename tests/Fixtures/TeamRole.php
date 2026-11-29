<?php

namespace Fronx\PermissionMigrations\Tests\Fixtures;

enum TeamRole: string
{
    case Owner = 'owner';
    case Accountant = 'accountant';
}
