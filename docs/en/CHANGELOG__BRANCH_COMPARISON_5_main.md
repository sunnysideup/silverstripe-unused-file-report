# Breaking changes: 5 -> main

Compared: `5` (0729026) -> `main` (d477c4a), generated 2026-12-07.

## Summary

The `main` branch targets Silverstripe 6 (framework ^6.3.10, assets ^3.0). The build tasks were rewritten to the new Symfony-based `BuildTask` API, which changes how they are run, their names and their signatures.

## Breaking changes

### PHP

- `UnusedFileReportBuildTask`, `DeleteAllUnusedFiles`: `run($request)` (HTTPRequest) is replaced by `protected execute(InputInterface $input, PolyOutput $output): int`. Code calling `->run($request)` must now call `->run($input, $output)` with a Symfony `ArrayInput` and a `PolyOutput`. Options come from the new `getOptions()` method.
- `UnusedFileReportBuildTask::buildReportTable()` now requires a `PolyOutput $output` argument. Update any callers.
- `UnusedFileReportBuildTask::outputMessage()` is removed. Use `PolyOutput::writeln()`.
- `DeleteAllUnusedFiles::deleteFile()` and `deletePhysicalFile()` (protected) now require an extra `PolyOutput $output` parameter. Subclasses overriding them must be updated.
- Task properties are now typed or static: `$segment` becomes `protected static string $commandName`, `$title` becomes `protected string $title`, `$description` becomes `protected static string $description`, and `$enabled` becomes `private static bool $is_enabled`. Subclasses and YAML config that use the old names must be updated.
- `UnusedFileReportJob::process()` now runs the task through the new input/output API (no `HTTPRequest`). Any customisation relying on the old call breaks.
- `UnusedFilesReport`: the `VersionedGridFieldState` component is no longer added to the report grid. Status flags are shown through `GridFieldDataColumns::setColumnsForStatusFlag(['Name'])` instead. The File name column is now XML-escaped.
- `DeleteAllUnusedFiles`: behaviour changed (unconfirmed). In `deletePhysicalFile()`, the "Could not delete file" error and `return false` appear to run even when the file was deleted. This is a diff-based reading and needs checking.

### Templates

No template changes.

### Configuration

- Task URL segments and CLI names changed:
  - `UnusedFileReportBuildTask`: `UnusedFileReportBuildTask` becomes `unused-file-report-build`.
  - `DeleteAllUnusedFiles`: `delete-all-unused-files` stays as the command name.
  - Update cron jobs, scripts and bookmarks that use `dev/tasks/...` or `sake dev/tasks/...`. In Silverstripe 6 these run as `sake tasks:<name>`.
- Task arguments changed from query vars to CLI options:
  - `forreal=1` becomes `--forreal`.
  - `check=ID` becomes `--check=ID` (shortcut `-c`).
- `DeleteAllUnusedFiles` no longer has its own "CLI only" check. Execution restrictions are now those of the Silverstripe 6 task system.
- The `enabled` flag is now the config static `is_enabled`.

### Composer

- `silverstripe/framework` raised from `^5` to `^6.3.10`. This requires Silverstripe 6 and its PHP minimum.
- `silverstripe/assets` raised from `^2` to `^3.0`.
- This branch no longer works with Silverstripe 5.
