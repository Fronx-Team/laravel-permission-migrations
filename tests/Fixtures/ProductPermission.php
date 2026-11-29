<?php

namespace Fronx\PermissionMigrations\Tests\Fixtures;

enum ProductPermission: string
{
    case View = 'products.view';
    case Update = 'products.update';
}
