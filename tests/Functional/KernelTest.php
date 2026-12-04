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

namespace CleverAge\ArchiveProcessBundle\Tests\Functional;

use CleverAge\ArchiveProcessBundle\Task\UnzipTask;
use CleverAge\ArchiveProcessBundle\Task\ZipTask;
use CleverAge\ArchiveProcessBundle\Tests\App\TestKernel;
use CleverAge\ProcessBundle\Registry\ProcessConfigurationRegistry;
use CleverAge\ProcessBundle\Registry\TaskRegistry;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The bundle in an application with process-bundle (see TestKernel): the container compiles, the services of the
 * bundle are resolved with their dependencies.
 */
#[CoversNothing]
class KernelTest extends KernelTestCase
{
    public function testTasksAreRegistered(): void
    {
        $container = self::getContainer();

        self::assertTrue($container->has(ZipTask::class));
        self::assertTrue($container->has(UnzipTask::class));
    }

    public function testTasksAreResolvedByCode(): void
    {
        $processConfigurationRegistry = self::getContainer()->get('test.process_configuration_registry');
        self::assertInstanceOf(ProcessConfigurationRegistry::class, $processConfigurationRegistry);
        $taskRegistry = self::getContainer()->get('test.task_registry');
        self::assertInstanceOf(TaskRegistry::class, $taskRegistry);

        $processConfiguration = $processConfigurationRegistry->getProcessConfiguration('test.archive');
        self::assertInstanceOf(ZipTask::class, $taskRegistry->getTask($processConfiguration->getTaskConfiguration('zip')));
        self::assertInstanceOf(UnzipTask::class, $taskRegistry->getTask($processConfiguration->getTaskConfiguration('unzip')));
    }

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }
}
