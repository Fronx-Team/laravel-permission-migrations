<?php

use Fronx\PermissionMigrations\Tests\TeamsTestCase;
use Fronx\PermissionMigrations\Tests\TestCase;

uses(TestCase::class)->in('Feature/WithoutTeams');
uses(TeamsTestCase::class)->in('Feature/WithTeams');
