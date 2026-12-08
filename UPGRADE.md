Upgrade Guide
=============

## v3.0

### PHP, Symfony and ProcessBundle versions

PHP 8.2 and Symfony 6.4 are no longer supported: upgrade to PHP 8.3 or later, to Symfony 7.4 or 8.x and to
`cleverage/process-bundle` 6 (see its `UPGRADE.md`) before installing v3.0 (Composer keeps the bundle on v2
otherwise).

### Renamed options

The options of the archive tasks have the same names as in the core tasks (`csv_reader`, `input_csv_reader`...),
without deprecation in 2.x:

| Tasks                          | 2.x               | 3.0         |
|--------------------------------|-------------------|-------------|
| `archive_zip`, `archive_unzip` | `filename`        | `file_path` |
| `archive_zip`                  | `files_base_path` | `base_path` |

The options of these tasks are also read from the keys of their input array: rename the keys built by the process too
(`wrapper_key: filename` of a `wrapper` transformer, `mapping` targets, `constant_output` or
`constant_iterable_output` values). A former name throws
`The option "filename" does not exist. Defined options are: …`: in the task options, at process initialization (the
process fails before running, see below); in the input, when the first item reaches the task, and with
`error_strategy: skip` the items are skipped and no archive is written. Find them in the processes:

```bash
grep -rnE '\b(filename|files_base_path)\b' config/
```

and check the occurrences used by the archive tasks only: `filename` may also be the name of a task or an option of
another bundle. A class extending `ZipTask` or `UnzipTask` reads `$options['file_path']` and `$options['base_path']`.

### Options validated at initialization

The configured options of `archive_zip` and `archive_unzip` are validated at process initialization, as in the core
tasks: an undefined or former option name, or a wrong value (e.g. `file_path: ~` overridden by the input, or a
negative `max_files` or `max_size` of `archive_unzip`), makes the process fail before any task is executed
(`ProcessFailedException`), whatever the `error_strategy`, even if the task never receives an item (empty source,
error branch). It failed when the first item reached the task (a negative limit was accepted and every extraction
failed), and the items were skipped with `error_strategy: skip`.
Remove the options that are not defined, and give the options a valid value or provide them through the input only.
The keys of the input (undefined or former option name, wrong type) are still checked when an item reaches the task,
and the item is skipped with `error_strategy: skip`. A sub-process run by `process_executor` still fails on its
execution, for each item of the parent process (skipped with `error_strategy: skip` on the `process_executor` task).

### Removal of the code deprecated in 2.x

The deprecations of 2.x are removed: fix the `Since cleverage/archive-process-bundle 2.x` notices of your logs before
upgrading.

#### Configuration key

A key under `cleverage_archive_process` is rejected (it was ignored with a deprecation since 2.3): `cache:clear` fails
with `Unrecognized option "foo" under "cleverage_archive_process"`. The bundle has no configuration: remove the key
(`cleverage_archive_process: ~` is still accepted).

#### Tasks and service container

The tasks are private services and their former ids are removed (deprecated aliases since 2.3):

| Removed service id                     | Class       | Code            |
|----------------------------------------|-------------|-----------------|
| `cleverage_archive_process.task.zip`   | `ZipTask`   | `archive_zip`   |
| `cleverage_archive_process.task.unzip` | `UnzipTask` | `archive_unzip` |

Reference them by their code in the processes (`task: archive_zip`). `$container->get(ZipTask::class)` fails: use
dependency injection, or in a functional test the test container (`static::getContainer()->get()`).

#### `archive_unzip` limits in the input

`max_files` and `max_size` given by the input of `archive_unzip` are ignored (deprecated since 2.5): only the limits of
the task options apply, and the input can no longer disable or raise them. A limit set only in the input is dropped:
without the option, the archive is extracted without limit. Set them in the task options.

#### Final classes

`ZipTask`, `UnzipTask` and `CleverAgeArchiveProcessBundle` are `final` (`@final since 2.3`): a class extending one of
them fails with `Class ... cannot extend final class ...`, and PHPUnit can no longer create a mock or a stub of them.
Write your own task (extending `AbstractConfigurableTask`) instead, and build the real tasks in your tests.

## v2.5

### `archive_unzip` limits in the input

`max_files` and `max_size` given by the input of `archive_unzip` are deprecated
(`Since cleverage/archive-process-bundle 2.5: The "max_size" key of the input...`) and will be ignored in 3.0: set them
in the task options.

## v2.4

No deprecation and no change requiring an action. `archive_unzip` has new `max_files` and `max_size` options (no limit
by default): set them when the archives come from an untrusted source.

## v2.3

Unless stated otherwise, the deprecations below trigger a notice (`Since cleverage/archive-process-bundle 2.3: ...`)
and will be removed in 3.0.

### Process bundle 5.4

`cleverage/process-bundle` `^5.4` is required: follow its
[upgrade guide](https://github.com/cleverage/process-bundle/blob/main/UPGRADE.md#v54).

### Configuration key

The configuration key of the bundle is `cleverage_archive_process`: `clever_age_archive_process` is no longer
recognized. The bundle has no configuration, so remove the key: configuring one under `cleverage_archive_process` is
deprecated (the keys were ignored), it will be rejected in 3.0.

### Task codes and service ids

Reference the tasks by their code instead of their service:

```yaml
tasks:
    zip:
        # Before (deprecated)
        service: '@CleverAge\ArchiveProcessBundle\Task\ZipTask'
        # After
        task: archive_zip
```

| Former service id (deprecated alias)   | Class       | Code            |
|----------------------------------------|-------------|-----------------|
| `cleverage_archive_process.task.zip`   | `ZipTask`   | `archive_zip`   |
| `cleverage_archive_process.task.unzip` | `UnzipTask` | `archive_unzip` |

The service id of the tasks is their class name. Fetching them from the service container (`$container->get()`) is
deprecated: they will be private in 3.0.

### Final classes

`ZipTask`, `UnzipTask` and `CleverAgeArchiveProcessBundle` are marked `@final`, they will be `final` in 3.0
(extending them triggers a deprecation with the Symfony `DebugClassLoader`). `CleverAgeArchiveProcessExtension` is
`@internal`.

### Exceptions

The bundle throws exceptions implementing `ProcessExceptionInterface` of the process bundle, extending the SPL
exceptions thrown before: existing `catch` blocks keep working.

## v2.0

### PHP, Symfony and ProcessBundle versions

PHP 8.1 and Symfony 7.3 are no longer supported: upgrade to PHP 8.2 or later, to Symfony 6.4, 7.4 or 8.x and to
`cleverage/process-bundle` 5 (see its `UPGRADE.md`) before installing v2.0 (Composer keeps the bundle on v1
otherwise). There is no other change for the applications.
