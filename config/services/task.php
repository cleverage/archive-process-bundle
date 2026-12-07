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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use CleverAge\ArchiveProcessBundle\Task\UnzipTask;
use CleverAge\ArchiveProcessBundle\Task\ZipTask;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(UnzipTask::class)
        ->share(false)
        ->tag('cleverage.task', ['code' => 'archive_unzip']);

    $services->set(ZipTask::class)
        ->share(false)
        ->tag('cleverage.task', ['code' => 'archive_zip']);
};
