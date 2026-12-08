<?php

declare(strict_types=1);

/*
 * This file is part of the CleverAge/ArchiveProcessBundle package.
 *
 * Copyright (c) Clever-Age
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace CleverAge\ArchiveProcessBundle\Task;

use CleverAge\ArchiveProcessBundle\Exception\RuntimeException;
use CleverAge\ArchiveProcessBundle\Exception\UnexpectedValueException;
use CleverAge\ProcessBundle\Model\AbstractConfigurableTask;
use CleverAge\ProcessBundle\Model\ProcessState;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Zip files into a given file path.
 */
final class ZipTask extends AbstractConfigurableTask
{
    public function execute(ProcessState $state): void
    {
        if (null === $state->getInput()) {
            $state->setInput([]);
        }
        if (!\is_array($state->getInput())) {
            throw new UnexpectedValueException(\sprintf('ZipTask expects an array or null input, %s given', get_debug_type($state->getInput())));
        }
        /**
         * @var array{file_path: string, files: array<string>|string, base_path: string} $options
         */
        $options = $this->getOptions($state);

        $files = $this->getFiles($options);
        $filePath = $options['file_path'];
        // Written next to the archive, then renamed once complete: on a failure, the ZipArchive destructor writes the
        // files added so far, an existing archive was replaced by a partial one
        $temporaryFilename = \dirname($filePath).\DIRECTORY_SEPARATOR.'.'.basename($filePath).'.'.bin2hex(random_bytes(8)).'.tmp';

        if (is_dir($filePath)) {
            throw new RuntimeException("Fail to open file {$filePath}: it is a directory");
        }

        $zip = new \ZipArchive();
        $ret = $zip->open($temporaryFilename, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if (true !== $ret) {
            throw new RuntimeException("Fail to open file {$filePath} with code {$ret}");
        }

        try {
            foreach ($files as [$currentFilepath, $currentFilename]) {
                // The PHP warning is replaced by the exception below
                if (false === @$zip->addFile($currentFilepath, $currentFilename)) {
                    throw new RuntimeException("Unable to add file {$currentFilepath} to zip");
                }
            }

            // The archive is written on close: the PHP warning is replaced by the exception below
            if (!@$zip->close()) {
                throw new RuntimeException("Unable to write zip file {$filePath}: {$zip->getStatusString()}");
            }
        } catch (\Throwable $exception) {
            // Closed (written) now, not by the destructor once the temporary file is removed
            try {
                @$zip->close();
            } catch (\Throwable) {
                // Already closed
            }
            @unlink($temporaryFilename);

            throw $exception;
        }

        if (!is_file($temporaryFilename)) {
            // An archive without file is not written: an existing one is removed, as when written in place
            if (is_file($filePath) && !@unlink($filePath)) {
                throw new RuntimeException("Unable to remove the zip file {$filePath}");
            }
        } else {
            if (is_file($filePath)) {
                // Keep the permissions of the replaced archive
                @chmod($temporaryFilename, fileperms($filePath) & 0o7777);
            }
            if (!@rename($temporaryFilename, $filePath)) {
                @unlink($temporaryFilename);
                throw new RuntimeException("Unable to write zip file {$filePath}: cannot rename the temporary file");
            }
        }

        $state->setOutput($options['file_path']);
    }

    /**
     * The files to add (path and entry name), checked before the archive is opened.
     *
     * @param array{file_path: string, files: array<string>|string, base_path: string} $options
     *
     * @return list<array{string, string}>
     */
    protected function getFiles(array $options): array
    {
        $files = $options['files'];
        if (\is_string($files)) {
            $files = [$files];
        }
        $basePath = rtrim($options['base_path'], \DIRECTORY_SEPARATOR);
        $checkedFiles = [];
        foreach ($files as $file) {
            if ('' === $options['base_path']) {
                // No base path: the file is read at the given path (absolute or relative to the current directory)
                $currentFilename = ltrim($file, \DIRECTORY_SEPARATOR);
                $currentFilepath = $file;
            } else {
                // Only the leading base path is removed, other paths are relative to the base path
                if (str_starts_with($file, $basePath.\DIRECTORY_SEPARATOR)) {
                    $file = substr($file, \strlen($basePath) + 1);
                }
                $currentFilename = ltrim($file, \DIRECTORY_SEPARATOR);
                $currentFilepath = $basePath.\DIRECTORY_SEPARATOR.$currentFilename;
            }
            if (!file_exists($currentFilepath)) {
                throw new UnexpectedValueException("File does not exists: '{$currentFilepath}'");
            }
            if (!is_readable($currentFilepath)) {
                throw new UnexpectedValueException("File is not readable: '{$currentFilepath}'");
            }
            if (!is_file($currentFilepath)) {
                throw new UnexpectedValueException("Not a file: '{$currentFilepath}'");
            }
            $checkedFiles[] = [$currentFilepath, $currentFilename];
        }

        return $checkedFiles;
    }

    protected function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['file_path', 'files', 'base_path']);
        $resolver->setAllowedTypes('file_path', ['string']);
        $resolver->setAllowedTypes('files', ['string', 'string[]']);
        $resolver->setAllowedTypes('base_path', ['string']);
        $resolver->setDefaults([
            'base_path' => '',
        ]);
    }

    /**
     * Validates the configured options, so that an undefined option or a wrong value makes the process fail before it
     * runs. The required options that the input may provide (file_path, files) are checked on execution when they
     * are not configured: the options merged with the input are resolved on every execution.
     */
    #[\Override]
    public function initialize(ProcessState $state): void
    {
        $options = $state->getContextualizedOptions();
        $resolver = new OptionsResolver();
        $this->configureOptions($resolver);
        $resolver->remove(array_keys(array_diff_key(array_flip(['file_path', 'files']), $options)));
        // Not stored: the options depend on the input
        $resolver->resolve($options);
    }

    /**
     * @return array{file_path: string, files: array<string>|string, base_path: string}
     */
    #[\Override]
    protected function getOptions(ProcessState $state): array
    {
        // The options depend on the input: resolve them on every execution
        $input = $state->getInput();
        $resolver = new OptionsResolver();
        $this->configureOptions($resolver);
        /** @var array{file_path: string, files: array<string>|string, base_path: string} $options */
        $options = $resolver->resolve(array_merge($state->getContextualizedOptions(), \is_array($input) ? $input : []));
        $this->options = $options;

        return $options;
    }
}
