<?php

use Fronx\PermissionMigrations\Migration;
use Fronx\PermissionMigrations\Tests\Fixtures\TeamRole;

return new class extends Migration
{
    public function up(): void
    {
        $this->group('invoices')->create('invoices.view')->for('accountant', TeamRole::Owner);

        $this->create('invoices.export')->for(TeamRole::Owner);
    }

    public function down(): void
    {
        $this->drop('invoices.view', 'invoices.export');
    }
};
