<?php

namespace Fronx\PermissionMigrations\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class MakePermissionMigrationCommand extends Command
{
    protected $signature = 'make:permission-migration
        {name : The name of the permission migration, such as add_product_permissions}
        {--group= : The group of the permissions it creates}';

    protected $description = 'Create a new permission migration file';

    public function handle(Filesystem $filesystem): int
    {
        $migrationsPath = config('permission-migrations.path');
        $migrationPath = $migrationsPath.'/'.now()->format('Y_m_d_His').'_'.Str::snake($this->argument('name')).'.php';

        $filesystem->ensureDirectoryExists($migrationsPath);
        $filesystem->put($migrationPath, $this->migrationContents($filesystem));

        $this->components->info(sprintf('Permission migration [%s] created successfully.', $migrationPath));

        return self::SUCCESS;
    }

    private function migrationContents(Filesystem $filesystem): string
    {
        $permissionsGroup = $this->option('group');

        return str_replace(
            '{{ groupProperty }}',
            $permissionsGroup === null ? '' : '    protected ?string $group = '.var_export($permissionsGroup, true).";\n\n",
            $filesystem->get(__DIR__.'/../../stubs/permission-migration.stub'),
        );
    }
}
