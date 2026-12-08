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
use CleverAge\ProcessBundle\Exception\ProcessFailedException;
use CleverAge\ProcessBundle\Manager\ProcessManagerInterface;
use CleverAge\ProcessBundle\Registry\ProcessConfigurationRegistry;
use CleverAge\ProcessBundle\Registry\TaskRegistry;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;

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

    /**
     * The configured options are validated at initialization: the process fails before running, whatever the
     * error_strategy (the item would only be skipped on execution).
     */
    public function testFormerOptionNameFailsAtInitialization(): void
    {
        $processManager = self::getContainer()->get('test.process_manager');
        self::assertInstanceOf(ProcessManagerInterface::class, $processManager);

        try {
            $processManager->execute('test.former_option_name');
            self::fail('A ProcessFailedException should have been thrown');
        } catch (ProcessFailedException $e) {
            self::assertStringContainsString('has failed during process zip', $e->getMessage());
            self::assertInstanceOf(UndefinedOptionsException::class, $e->getPrevious());
            self::assertStringContainsString('The option "filename" does not exist.', $e->getPrevious()->getMessage());
        }
    }

    /**
     * Every task is initialized: a task that never receives an item fails too.
     */
    public function testUnreachedTaskFailsAtInitialization(): void
    {
        $processManager = self::getContainer()->get('test.process_manager');
        self::assertInstanceOf(ProcessManagerInterface::class, $processManager);

        try {
            $processManager->execute('test.unreached_task');
            self::fail('A ProcessFailedException should have been thrown');
        } catch (ProcessFailedException $e) {
            self::assertStringContainsString('has failed during process unzip', $e->getMessage());
            self::assertInstanceOf(UndefinedOptionsException::class, $e->getPrevious());
        }
    }

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }
}
