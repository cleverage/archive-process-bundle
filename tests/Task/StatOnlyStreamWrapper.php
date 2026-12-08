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

namespace CleverAge\ArchiveProcessBundle\Tests\Task;

/**
 * A stream wrapper whose files exist, are readable and regular for file_exists(), is_readable() and is_file(), but
 * cannot be read by ZipArchive::addFile(), which only reads local files.
 */
final class StatOnlyStreamWrapper
{
    /** @var resource|null */
    public $context;

    /**
     * @return array{mode: int, size: int}
     */
    public function url_stat(): array
    {
        return ['mode' => 0o100644, 'size' => 6];
    }
}
