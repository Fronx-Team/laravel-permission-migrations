<?php

use Fronx\PermissionMigrations\Migration;
use Fronx\PermissionMigrations\Tests\Fixtures\ProductPermission;
use Fronx\PermissionMigrations\Tests\Fixtures\TeamRole;

return new class extends Migration
{
    protected ?string $group = 'products';

    public function up(): void
    {
        $this->create(ProductPermission::View, ProductPermission::Update)->for(TeamRole::Owner);
    }

    public function down(): void
    {
        $this->drop(ProductPermission::View, ProductPermission::Update);
    }
};
