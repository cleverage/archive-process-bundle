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
 * Unzip a file, requires the destination path in options.
 */
final class UnzipTask extends AbstractConfigurableTask
{
    public function execute(ProcessState $state): void
    {
        if (null === $state->getInput()) {
            $state->setInput([]);
        }
        if (!\is_array($state->getInput())) {
            throw new UnexpectedValueException(\sprintf('UnzipTask expects an array or null input, %s given', get_debug_type($state->getInput())));
        }
        /**
         * @var array{file_path: string, destination: string, max_files: ?int, max_size: ?int} $options
         */
        $options = $this->getOptions($state);
        $filePath = $options['file_path'];

        if (!file_exists($filePath)) {
            throw new UnexpectedValueException("File does not exists: '{$filePath}'");
        }

        if (!is_readable($filePath)) {
            throw new UnexpectedValueException("File is not readable: '{$filePath}'");
        }

        $dest = $options['destination'];

        $zipArchive = new \ZipArchive();
        $res = $zipArchive->open($filePath);
        if (true !== $res) {
            throw new RuntimeException("Unable to open file {$filePath} with code {$res}");
        }

        try {
            $this->checkLimits($zipArchive, $filePath, $options['max_files'], $options['max_size']);
        } catch (RuntimeException $e) {
            $zipArchive->close();

            throw $e;
        }

        // The PHP warning is replaced by the exception below
        error_clear_last();
        $extracted = @$zipArchive->extractTo($dest);
        $error = error_get_last()['message'] ?? $zipArchive->getStatusString();
        $zipArchive->close();
        if (!$extracted) {
            throw new RuntimeException("Unable to extract file {$filePath} to {$dest}: {$error}");
        }

        $state->setOutput($dest);
    }

    /**
     * Checks the archive against the limits before extracting anything (protection against zip bombs). The number of
     * entries and the uncompressed sizes declared in the central directory are checked first, then the bytes actually
     * decompressed from each entry are counted: the declared sizes are controlled by the author of the archive.
     */
    protected function checkLimits(\ZipArchive $zipArchive, string $filePath, ?int $maxFiles, ?int $maxSize): void
    {
        if (null !== $maxFiles && $zipArchive->numFiles > $maxFiles) {
            throw new RuntimeException("Unable to extract file {$filePath}: it contains {$zipArchive->numFiles} entries, more than the max_files option ({$maxFiles})");
        }
        if (null === $maxSize) {
            return;
        }
        $size = 0;
        for ($index = 0; $index < $zipArchive->numFiles; ++$index) {
            $stat = $zipArchive->statIndex($index);
            if (false === $stat) {
                throw new RuntimeException("Unable to extract file {$filePath}: the entry {$index} cannot be read");
            }
            $size += $stat['size'];
            if ($size > $maxSize) {
                throw $this->createMaxSizeException($filePath, $maxSize);
            }
        }
        $size = 0;
        for ($index = 0; $index < $zipArchive->numFiles; ++$index) {
            $size += $this->countEntryBytes($zipArchive, $filePath, $index, $maxSize, $maxSize - $size);
        }
    }

    /**
     * Decompresses the entry without writing it, up to the remaining size: more bytes exceed the max_size option.
     */
    private function countEntryBytes(\ZipArchive $zipArchive, string $filePath, int $index, int $maxSize, int $remainingSize): int
    {
        $stream = $zipArchive->getStreamIndex($index);
        if (false === $stream) {
            throw new RuntimeException("Unable to extract file {$filePath}: the entry {$index} cannot be read");
        }
        $size = 0;
        try {
            while (!feof($stream)) {
                $chunk = fread($stream, 65536);
                if (false === $chunk) {
                    throw new RuntimeException("Unable to extract file {$filePath}: the entry {$index} cannot be read");
                }
                $size += \strlen($chunk);
                if ($size > $remainingSize) {
                    throw $this->createMaxSizeException($filePath, $maxSize);
                }
            }
        } finally {
            fclose($stream);
        }

        return $size;
    }

    private function createMaxSizeException(string $filePath, int $maxSize): RuntimeException
    {
        return new RuntimeException("Unable to extract file {$filePath}: its uncompressed size is more than the max_size option ({$maxSize} bytes)");
    }

    protected function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['file_path', 'destination']);
        $resolver->setAllowedTypes('file_path', ['string']);
        $resolver->setAllowedTypes('destination', ['string']);
        $resolver->setDefaults([
            'max_files' => null,
            'max_size' => null,
        ]);
        $resolver->setAllowedTypes('max_files', ['null', 'int']);
        $resolver->setAllowedTypes('max_size', ['null', 'int']);
        $resolver->setAllowedValues('max_files', static fn (?int $value): bool => null === $value || $value >= 0);
        $resolver->setAllowedValues('max_size', static fn (?int $value): bool => null === $value || $value >= 0);
    }

    /**
     * Validates the configured options, so that an undefined option or a wrong value makes the process fail before it
     * runs. The required options that the input may provide (file_path, destination) are checked on execution when they
     * are not configured: the options merged with the input are resolved on every execution.
     */
    #[\Override]
    public function initialize(ProcessState $state): void
    {
        $options = $state->getContextualizedOptions();
        $resolver = new OptionsResolver();
        $this->configureOptions($resolver);
        $resolver->remove(array_keys(array_diff_key(array_flip(['file_path', 'destination']), $options)));
        // Not stored: the options depend on the input
        $resolver->resolve($options);
    }

    /**
     * @return array{file_path: string, destination: string, max_files: ?int, max_size: ?int}
     */
    #[\Override]
    protected function getOptions(ProcessState $state): array
    {
        // The options depend on the input: resolve them on every execution
        $input = $state->getInput();
        if (\is_array($input)) {
            // The limits are only set by the task options: an input coming from the processed data must not disable them
            unset($input['max_files'], $input['max_size']);
        }
        $resolver = new OptionsResolver();
        $this->configureOptions($resolver);
        /** @var array{file_path: string, destination: string, max_files: ?int, max_size: ?int} $options */
        $options = $resolver->resolve(array_merge($state->getContextualizedOptions(), \is_array($input) ? $input : []));
        $this->options = $options;

        return $options;
    }
}
