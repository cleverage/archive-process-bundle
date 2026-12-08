UnzipTask
=========

Extracts the whole content of a zip archive into a destination directory, then outputs this directory path.
Typical use case: extract an archive received from a partner (upload, SFTP, ...) before browsing and reading its files.

Task reference
--------------

* **Service**: `CleverAge\ArchiveProcessBundle\Task\UnzipTask`
* **Code**: `archive_unzip` (`task: archive_unzip`)

Accepted inputs
---------------

`array` or `null`: the input array is merged with the task options, input values taking precedence over the
configured ones. It may only contain option keys (`file_path`, `destination`; any other key throws an `UndefinedOptionsException`).
`max_files` and `max_size` in the input are ignored: the limits are only set by the task options, an input coming from
the processed data must not disable them (a limit set only in the input is dropped). A `null` input is handled as an empty array, so the options come from the task
configuration only.

Any other input type (e.g. a `string` file path) is not supported and throws an `UnexpectedValueException`: convert it into an array first, for instance with a
[TransformerTask](https://github.com/cleverage/process-bundle/blob/main/docs/reference/tasks/transformer_task.md) and
the [wrapper](https://github.com/cleverage/process-bundle/blob/main/docs/reference/transformers/wrapper_transformer.md)
transformer (`wrapper_key: file_path`).

Possible outputs
----------------

`string`: the `destination` directory where the archive was extracted.

Options
-------

| Code          | Type     | Required | Default | Description                                                                                                                                                                                                                       |
|---------------|----------|:--------:|---------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `file_path`   | `string` |  **X**   |         | Path of the zip archive to extract. It must exist and be readable (`UnexpectedValueException`)                                                                                                                                    |
| `destination` | `string` |  **X**   |         | Directory where the archive content is extracted                                                                                                                                                                                  |
| `max_files`   | `?int`   |          | `null`  | Maximum number of entries of the archive (`null`: no limit, a negative value is rejected)                                                                                                                                         |
| `max_size`    | `?int`   |          | `null`  | Maximum total uncompressed size of the entries, in bytes (`null`: no limit, a negative value is rejected). Every entry is decompressed once more to count its bytes, which makes the extraction about 77 % slower (see the notes) |

`file_path` and `destination` are required, but they can be provided either in the task configuration or in the input.
The configured options are validated at process initialization: an undefined option or a wrong value makes the
process fail before any task is executed, whatever the `error_strategy`, even if the task never receives an item.
The options merged with the input are resolved on every execution: a required option that is not configured, and the
keys of the input (undefined, former or of a wrong type), are only checked when an item reaches the task, which is
skipped with `error_strategy: skip`. In a sub-process run by `process_executor`, the initialization error is thrown
on the execution of the sub-process, for each item of the parent process (skipped with `error_strategy: skip` on the
`process_executor` task).

Examples
--------

* Extract an archive whose paths are set in the options

```yaml
# Task configuration level
unzip:
  task: archive_unzip
  options:
    file_path: '%kernel.project_dir%/var/data/archive.zip'
    destination: '%kernel.project_dir%/var/data/unzip_archive'
  outputs: [browse]
```

* Provide the paths through the input (e.g. from a previous task), then browse the extracted files

```yaml
# Task configuration level
entry:
  task: constant_output
  options:
    output:
      file_path: '%kernel.project_dir%/var/data/archive.zip'
      destination: '%kernel.project_dir%/var/data/unzip_archive'
  outputs: [unzip]
unzip:
  task: archive_unzip
  outputs: [browse]
browse:
  task: input_folder_browser
```

Notes
-----

* Underlying method is [ZipArchive::extractTo()](https://www.php.net/manual/en/ziparchive.extractto.php): the whole
  archive is extracted, existing files with the same name are overwritten and other files already present in the
  destination directory are kept.
* A `RuntimeException` is thrown if the file cannot be opened as a zip archive (with the `ZipArchive` error code,
  e.g. `19` for `ZipArchive::ER_NOZIP`), or cannot be extracted (e.g. `destination` is not writable or is a file). In
  the latter case, the files extracted before the failure are kept.
* Options are resolved on each execution of the task: when the task receives several inputs (e.g. after an iterable
  task), each input is extracted with its own `file_path` and `destination`.
* See the [Import the CSV files of an uploaded archive](../../cookbooks/import_archive.md) cookbook.
* With an archive that is not trusted (received from a partner, uploaded by a user...), set `max_files` and `max_size`
  to protect the server against "zip bombs": they are checked before anything is extracted, and the task fails with a
  `RuntimeException` when a limit is exceeded. `max_size` is checked on the sizes declared in the central directory of
  the archive, then on the bytes actually decompressed from its entries (the declared sizes can be forged): the
  archive is decompressed twice, up to `max_size` bytes, without writing anything before the extraction. This extra
  pass has a cost: the decompression time measured with `max_size` is about 77 % higher than without it. Set it for
  untrusted archives only, and leave it to `null` (or rely on `max_files` alone) for archives you trust. An extraction failing
  for another reason (e.g. a write error) may leave the entries already extracted in the destination directory.
