Latest
------

v3.0
------

### BC breaks
* [#57](https://github.com/cleverage/archive-process-bundle/issues/57) Remove the code deprecated in 2.x: the tasks are private services and their `cleverage_archive_process.task.*` aliases are removed, a key under `cleverage_archive_process` is rejected, `max_files` and `max_size` given by the input of `archive_unzip` are ignored, and `ZipTask`, `UnzipTask` and `CleverAgeArchiveProcessBundle` are `final` (see `UPGRADE.md`). Update documentation and tests.
* [#83](https://github.com/cleverage/archive-process-bundle/issues/83) `archive_zip`, `archive_unzip`: the `filename` option is renamed `file_path` and the `files_base_path` option of `archive_zip` is renamed `base_path`, as in the core tasks (cleverage/process-bundle#505), without deprecation in 2.x; the former names are rejected in the options and in the input array (see `UPGRADE.md`). Update documentation and tests.
* [#79](https://github.com/cleverage/archive-process-bundle/issues/79) Drop the support of PHP 8.2 and Symfony 6.4: PHP 8.3 or later, Symfony 7.4 or 8.x and `cleverage/process-bundle` 6 are required, `symfony/polyfill-php83` is no longer required (see `UPGRADE.md`). Update documentation.
* [#84](https://github.com/cleverage/archive-process-bundle/issues/84) `archive_zip`, `archive_unzip`: the configured options are validated at initialization, as in the core tasks: an undefined or former option name, or a wrong value, makes the process fail before running (`ProcessFailedException`, whatever the `error_strategy`, even if the task receives no item) instead of at its first item; the options that the input may provide are required on execution only, and the keys of the input (undefined, former or of a wrong type) are still checked on execution, the item being skipped with `error_strategy: skip`; in a sub-process run by `process_executor`, the process still fails on its execution, for each item of the parent process. A negative `max_files` or `max_size` of `archive_unzip` is rejected (see `UPGRADE.md`). Update documentation and tests.

### Changes
* [#85](https://github.com/cleverage/archive-process-bundle/issues/85) ZipTask and UnzipTask: `getOptions()` returns an `array` (it was `?array`) and always resolves the options; they are still resolved on every execution (they depend on the input), `initialize()` no longer calls it. Compatible with cleverage/process-bundle v6.0, where `AbstractConfigurableTask::getOptions()` returns an `array`: require `cleverage/process-bundle` `^6.0` (cleverage/process-bundle#143).
* [#79](https://github.com/cleverage/archive-process-bundle/issues/79) Tests on PHPUnit 12.5 and 13 (PHPUnit 10 and 11 dropped), with the lowest dependencies on PHP 8.3 and 8.5.
* [#87](https://github.com/cleverage/archive-process-bundle/issues/87) Support PHP 8.6: tests on PHP 8.6 (lowest dependencies, highest with Symfony 7.4 and 8.x), PHPStan and Rector on PHP 8.6, `symfony/polyfill-php86` is required so that the PHP 8.6 functions can be used on PHP 8.3 to 8.5.
* [#80](https://github.com/cleverage/archive-process-bundle/issues/80) Documentation: the root of the configuration of `cleverage/process-bundle` 6 is `cleverage_process` (cleverage/process-bundle#111), in the documentation and the bug report template.
* [#81](https://github.com/cleverage/archive-process-bundle/issues/81) `CleverAgeArchiveProcessBundle` extends `AbstractBundle`: the configuration tree (`configure()`, empty) and the loading of the services (`loadExtension()`) move from the internal `Configuration` and `CleverAgeArchiveProcessExtension` classes, removed, to the bundle, and the service definitions are written in PHP (`config/services/*.php`, analysed by PHPStan, Rector and PHP-CS-Fixer) instead of YAML (cleverage/process-bundle#277). Same configuration root (`cleverage_archive_process`), same service ids and definitions. Update tests.

v2.6
------

### Changes
* [#77](https://github.com/cleverage/archive-process-bundle/issues/77) Documentation: the `max_size` option of `archive_unzip` decompresses every entry once more to count the bytes, which makes the extraction about 77 % slower. Update documentation.
* [#75](https://github.com/cleverage/archive-process-bundle/issues/75) Documentation: the `import_archive` cookbook uses the `form` option of cleverage/ui-process-bundle 3.5 instead of the deprecated `entrypoint_type` and `constraints` UI options.
* [#73](https://github.com/cleverage/archive-process-bundle/issues/73) Documentation: the Flysystem storages of the `export_archive_upload` cookbook are configured with the format of league/flysystem-bundle 3.5 and later, the `adapter` / `options` format being deprecated since flysystem-bundle 3.5.

v2.5
------

### Changes
* [#69](https://github.com/cleverage/archive-process-bundle/issues/69) `UnzipTask` (`archive_unzip`): `max_files` and `max_size` given by the input are deprecated, they will be ignored in 3.0: an input coming from the processed data (e.g. `max_size: null`) could disable the limits set in the task options. Update documentation, add tests.

### Fixes
* [#71](https://github.com/cleverage/archive-process-bundle/issues/71) `ZipTask` (`archive_zip`): the files are checked before the archive is opened, and the archive is written to a temporary file next to `filename`, renamed once complete: a missing or unreadable file, or a file that cannot be added, no longer replaces an existing archive with a partial one (written by the `ZipArchive` destructor). The permissions of a replaced archive are kept. Update documentation, add tests.
* [#68](https://github.com/cleverage/archive-process-bundle/issues/68) `UnzipTask` (`archive_unzip`): `max_size` (#55) is also checked on the bytes actually decompressed from the entries, before anything is extracted: an archive declaring wrong uncompressed sizes in its central directory (forged "zip bomb") no longer passes the limit. Update documentation, add tests.

v2.4
------

### Changes
* [#55](https://github.com/cleverage/archive-process-bundle/issues/55) `UnzipTask` (`archive_unzip`): new `max_files` and `max_size` options (default `null`, no limit) to protect the server against "zip bombs": the number of entries and their total uncompressed size are checked before anything is extracted, the task fails with a `RuntimeException` when a limit is exceeded. Update documentation, add tests.
* [#62](https://github.com/cleverage/archive-process-bundle/issues/62) Cookbook: task codes instead of the deprecated `service:`, broken link; exceptions of the bundle in the reference pages.

v2.3
------

### Changes
* Require `cleverage/process-bundle` `^5.4`.
* Please follow [UPGRADE.md v2.3](UPGRADE.md#v23)
* [#47](https://github.com/cleverage/archive-process-bundle/issues/47) The configuration key of the bundle (its extension alias) is `cleverage_archive_process`, instead of `clever_age_archive_process` (no option could be configured there). Configuring a key under `cleverage_archive_process` is deprecated: the bundle has no configuration and the keys were ignored without notice (new internal `Configuration`, empty; notice when the container is compiled). They will be rejected in 3.0. Require `symfony/deprecation-contracts`, used directly. Update documentation, add tests.
* [#45](https://github.com/cleverage/archive-process-bundle/issues/45) The bundle throws exceptions implementing `ProcessExceptionInterface` of the process bundle instead of raw SPL exceptions (as [cleverage/process-bundle#317](https://github.com/cleverage/process-bundle/issues/317)): new `Exception\UnexpectedValueException` and `Exception\RuntimeException`, extending the SPL exceptions thrown before (same messages, the existing `catch` keep working). Add tests.
* [#43](https://github.com/cleverage/archive-process-bundle/issues/43) Composer: require PHP `^8.2` instead of `>=8.2` (PHP 9 is no longer accepted before being tested), remove the authorization of the `symfony/flex` plugin, which is not required (the CI installs it globally), as [cleverage/process-bundle#319](https://github.com/cleverage/process-bundle/issues/319).
* [#38](https://github.com/cleverage/archive-process-bundle/issues/38) Define the public API (Symfony BC promise, as [cleverage/process-bundle#279](https://github.com/cleverage/process-bundle/issues/279)): `ZipTask`, `UnzipTask` and `CleverAgeArchiveProcessBundle` are marked `@final since 2.3`, they will be `final` in 3.0: extending them triggers a deprecation with the Symfony `DebugClassLoader`. `CleverAgeArchiveProcessExtension` is marked `@internal`.
* [#37](https://github.com/cleverage/archive-process-bundle/issues/37) `CleverAgeArchiveProcessExtension::findServices()` loads the service definition files with a glob pattern instead of a `Finder` (same files, as [cleverage/process-bundle#271](https://github.com/cleverage/process-bundle/issues/271)), `symfony/finder` is no longer required. Add tests.
* [#35](https://github.com/cleverage/archive-process-bundle/issues/35) Require `symfony/polyfill-php83`, `symfony/polyfill-php84` and `symfony/polyfill-php85` ([cleverage/process-bundle#299](https://github.com/cleverage/process-bundle/issues/299)): the functions of PHP 8.3 to 8.5 can be used while supporting PHP 8.2. Rector targets PHP 8.2 (`withPhpVersion()`, `withPhpSets()` read from `composer.json`) and applies the rules using a newer function when its polyfill is required (no change in the current code).
* [#31](https://github.com/cleverage/archive-process-bundle/issues/31) Give a code to the tasks ([cleverage/process-bundle#91](https://github.com/cleverage/process-bundle/issues/91)): `archive_zip` and `archive_unzip` (`task: archive_zip`, with `cleverage/process-bundle` 5.4 or later, referencing them by `service` being deprecated there). The tasks have their class name as service id; fetching them directly from the service container is deprecated (`container.private`), they will be private in 3.0. The former ids `cleverage_archive_process.task.zip` / `cleverage_archive_process.task.unzip` are deprecated aliases, removed in 3.0. Update documentation, add tests.
* [#29](https://github.com/cleverage/archive-process-bundle/issues/29) CI: test the lowest versions allowed by `composer.json` (`--prefer-lowest`, PHP 8.2).
* [#27](https://github.com/cleverage/archive-process-bundle/issues/27) Add a `.gitattributes`: the development files (`.docker/`, `.github/`, `tests/`, quality tools and PHPUnit configurations, `Makefile`) are no longer part of the archive installed by Composer (`dist`).

v2.2
------

### Changes
* [#13](https://github.com/cleverage/archive-process-bundle/issues/13) Add missing tests: ZipTask and UnzipTask (options precedence and validation, missing or unreadable files, overwriting, open failures), bundle and DI extension.

### Fixes
* [#15](https://github.com/cleverage/archive-process-bundle/issues/15) Fix ZipTask and UnzipTask: resolve the options on every execution, so that each input is used (the options of the first input were reused for the following ones). Update documentation, add tests.
* [#16](https://github.com/cleverage/archive-process-bundle/issues/16) Fix ZipTask: only remove the leading `files_base_path` from the file paths (every occurrence was removed), and read the files at the given path when `files_base_path` is empty (relative paths were resolved from the filesystem root). Update documentation, add tests.
* [#17](https://github.com/cleverage/archive-process-bundle/issues/17) Fix ZipTask and UnzipTask: throw a `\RuntimeException` when the archive cannot be written (ZipTask) or extracted (UnzipTask), instead of outputting the path anyway; add the `ZipArchive` error code to the UnzipTask open failure message. Update documentation, add tests.
* [#18](https://github.com/cleverage/archive-process-bundle/issues/18) Fix ZipTask and UnzipTask: throw an explicit `\UnexpectedValueException` on a non-array input (e.g. a `string` path) instead of an unrelated warning or `TypeError`. Update documentation, add tests.

v2.1
------

### Changes
* [#10](https://github.com/cleverage/archive-process-bundle/issues/10) Update quality stack: use Rector `withComposerBased()` sets (removed `SYMFONY_64` / `PHPUNIT_100` sets), declare used Symfony packages and PHPUnit range in composer.json, apply quality tools fixes
* [#12](https://github.com/cleverage/archive-process-bundle/issues/12) Add missing documentations: complete reference pages for every Task, complete index and cookbooks. Harmonize and fix existing documentation.

v2.0
------

### Changes
* [#4](https://github.com/cleverage/archive-process-bundle/issues/4) Add support for PHP 8.5 and Symfony 8.* Update phpunit/phpunit to version >10.0 Bump version to cleverage/process-bundle ^5.0

### BC breaks
* [#4](https://github.com/cleverage/archive-process-bundle/issues/4) Remove support for PHP 8.1 and Symfony 7.3



v1.1
------

### Changes
* [#2](https://github.com/cleverage/archive-process-bundle/issues/2) Upgrade to Symfony 7.3 & PHP 8.4

v1.0.0
------

* Initial release with ZipTask and UnzipTask.
