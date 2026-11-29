<?php

namespace Fronx\PermissionMigrations\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Traits\HasRoles;

class TeamMember extends Model
{
    use HasRoles;

    protected $guarded = [];

    protected string $guard_name = 'web';
}
