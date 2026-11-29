# Changelog

All notable changes to `laravel-permission-migrations` will be documented in this file.

## v1.0.0 - 2026-11-29

First stable release.

### Fixed

- `drop()` takes permissions away from the roles and members of the current team only, and removes them from the catalogue once no team uses them anymore. Rolling back one team with `permission:rollback --team=…` now leaves the other teams untouched, and a team that migrates again gets its permissions back.

The API is the same as in 0.1.0.

## v0.1.0 - 2026-11-29

First release.

Versioned, reversible migrations for the permissions and roles of spatie/laravel-permission, recorded per Spatie team.

- Permission migrations in `database/permissions`, written with `create()->for()`, `drop()` and `group()`, using backed enums or strings.
- With Spatie teams, every migration runs once per team: register the teams with `PermissionMigrations::resolveTeamsUsing()`, and wrap each run in your own context with `runInTeamUsing()`. Without teams, migrations run once for the whole app.
- A `role_enum` config option creates every role of a backed enum in each team.
- Commands: `permission:migrate` and `permission:rollback` (both with `--team`), `permission:migrate:status` and `make:permission-migration` (with `--group`).
- Publishable migrations for the table that records the runs, and for a `group` column on the permissions table.

Requires PHP 8.3+, Laravel 12 or 13 and spatie/laravel-permission 8.

Known limitation: `drop()` removes a permission from the catalogue for every team, so rolling back a single team with `--team` also takes that permission away from the other teams.
