ZipTask
=======

Creates a zip archive containing the given files, then outputs the archive path.
Typical use case: archive exported files before sending them to a partner or storing them.

Task reference
--------------

* **Service**: `CleverAge\ArchiveProcessBundle\Task\ZipTask`
* **Code**: `archive_zip` (`task: archive_zip`)

Accepted inputs
---------------

`array` or `null`: the input array is merged with the task options, input values taking precedence over the
configured ones. It may only contain the `file_path`, `files` and/or `base_path` keys (any other key throws an
`UndefinedOptionsException`). A `null` input is handled as an empty array, so the options come from the task
configuration only.

Any other input type (e.g. a `string` file path) is not supported and throws an `UnexpectedValueException`: convert it into an array first, for instance with a
[TransformerTask](https://github.com/cleverage/process-bundle/blob/main/docs/reference/tasks/transformer_task.md) and
the [wrapper](https://github.com/cleverage/process-bundle/blob/main/docs/reference/transformers/wrapper_transformer.md)
transformer (`wrapper_key: files`).

Possible outputs
----------------

`string`: the `file_path` of the created archive.

Options
-------

| Code        | Type               | Required | Default | Description                                                                                                                                                                               |
|-------------|--------------------|:--------:|---------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `file_path` | `string`           |  **X**   |         | Path of the zip archive to create. An existing archive is overwritten                                                                                                                     |
| `files`     | `string\|string[]` |  **X**   |         | Path of the file, or list of paths of the files, to add to the archive. Paths are relative to `base_path`, or absolute and starting with `base_path` (any path when `base_path` is empty) |
| `base_path` | `string`           |          | `''`    | Base directory of the files to add. It is removed from the file paths to build the names of the archive entries                                                                           |

Options can be provided either in the task configuration or in the input.
The configured options are validated at process initialization: an undefined option or a wrong value makes the
process fail before any task is executed, whatever the `error_strategy`, even if the task never receives an item.
The options merged with the input are resolved on every execution: a required option that is not configured, and the
keys of the input (undefined, former or of a wrong type), are only checked when an item reaches the task, which is
skipped with `error_strategy: skip`. In a sub-process run by `process_executor`, the initialization error is thrown
on the execution of the sub-process, for each item of the parent process (skipped with `error_strategy: skip` on the
`process_executor` task).

Examples
--------

* Archive files whose paths are set in the options: the archive contains `sample.txt` and `exports/books.csv`

```yaml
# Task configuration level
zip:
  task: archive_zip
  options:
    file_path: '%kernel.project_dir%/var/data/zip_archive.zip'
    files:
      - '%kernel.project_dir%/var/data/sample.txt' # Absolute path, starting with base_path
      - 'exports/books.csv'                         # Path relative to base_path
    base_path: '%kernel.project_dir%/var/data'
  outputs: [next_task]
```

* Archive the file written by a previous task (e.g. a
  [CsvWriterTask](https://github.com/cleverage/process-bundle/blob/main/docs/reference/tasks/csv_writer_task.md),
  which outputs the path of the written file)

```yaml
# Task configuration level
write:
  task: csv_writer
  options:
    file_path: '%kernel.project_dir%/var/exports/books_{date}.csv'
  outputs: [to_zip_input]
to_zip_input:
  task: transformer
  options:
    transformers:
      wrapper:
        wrapper_key: files # 'path/to/books_20260930.csv' => { files: 'path/to/books_20260930.csv' }
  outputs: [zip]
zip:
  task: archive_zip
  options:
    file_path: '%kernel.project_dir%/var/exports/books.zip'
    base_path: '%kernel.project_dir%/var/exports'
```

Notes
-----

* Underlying class is [ZipArchive](https://www.php.net/manual/en/class.ziparchive.php). The files are checked first
  (see below), then the archive is written to a temporary file next to `file_path` (`.<file name>.<random>.tmp`), renamed
  to `file_path` once complete: on a failure, an existing archive is left unchanged and the temporary file is removed.
  The permissions of a replaced archive are kept. A `RuntimeException` is thrown if the archive cannot be opened (with
  the `ZipArchive` error code; `file_path` is a directory), or written once all files are added (e.g. when the parent
  directory of `file_path` does not exist, the directory is not created).
* Without any file, no archive is written, and an existing archive at `file_path` is removed.
* For each file, the entry name is the file path with the leading `base_path` removed (only when the path starts
  with it, followed by a directory separator) and leading directory separators trimmed; the file actually read is
  `base_path` + directory separator + entry name. Hence all files must be located under `base_path`.
* With the default empty `base_path`, the file is read at the given path (absolute, or relative to the current
  directory), and the entries keep this path (without the leading `/`) inside the archive.
* Each file must exist, be readable and be a file (directories are not browsed), otherwise an
  `UnexpectedValueException` is thrown, before the archive is opened.
* Options are resolved on each execution of the task: when the task receives several inputs (e.g. after an iterable
  task), each input creates its own archive. To archive a list of files in a single archive, aggregate them first (e.g.
  with an
  [AggregateIterableTask](https://github.com/cleverage/process-bundle/blob/main/docs/reference/tasks/aggregate_iterable_task.md))
  and send them all at once in the `files` key.
* See the [Export, archive and upload a file](../../cookbooks/export_archive_upload.md) cookbook.
