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

namespace CleverAge\ArchiveProcessBundle\Tests\DependencyInjection;

use CleverAge\ArchiveProcessBundle\CleverAgeArchiveProcessBundle;
use CleverAge\ArchiveProcessBundle\Task\UnzipTask;
use CleverAge\ArchiveProcessBundle\Task\ZipTask;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface as PsrContainerInterface;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

#[CoversClass(CleverAgeArchiveProcessBundle::class)]
class LoadExtensionTest extends TestCase
{
    public function testEveryServiceDefinitionFileIsLoaded(): void
    {
        $container = new ContainerBuilder();
        ExtensionLoader::load([], $container);

        $files = glob(\dirname(__DIR__, 2).'/config/services/*.php');
        self::assertIsArray($files);
        self::assertNotEmpty($files);
        foreach ($files as $file) {
            // The services of the file alone
            $fileContainer = new ContainerBuilder();
            (new PhpFileLoader($fileContainer, new FileLocator(\dirname($file))))->load(basename($file));
            $ids = [...array_keys($fileContainer->getDefinitions()), ...array_keys($fileContainer->getAliases())];
            $ids = array_diff($ids, ['service_container', ContainerInterface::class, PsrContainerInterface::class]);
            self::assertNotEmpty($ids, basename($file));
            foreach ($ids as $id) {
                self::assertTrue($container->has($id), \sprintf('Service "%s" of %s is not registered', $id, basename($file)));
            }
        }
    }

    /**
     * @return iterable<string, array{class-string, string}>
     */
    public static function provideTasks(): iterable
    {
        yield 'zip' => [ZipTask::class, 'archive_zip'];
        yield 'unzip' => [UnzipTask::class, 'archive_unzip'];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideTasks')]
    public function testTaskIsRegistered(string $class, string $code): void
    {
        $container = new ContainerBuilder();
        ExtensionLoader::load([], $container);

        // The class name is the service id
        $definition = $container->getDefinition($class);
        // Tasks are stateful: each process execution must get its own instance
        self::assertFalse($definition->isShared());
        // Referenced by its code in the process configurations (task: <code>)
        self::assertSame([['code' => $code]], $definition->getTag('cleverage.task'));
        // Private: fetched through the task registry only
        self::assertFalse($definition->isPublic());
        self::assertFalse($definition->hasTag('container.private'));
    }

    public function testEveryTaskIsTested(): void
    {
        $container = new ContainerBuilder();
        ExtensionLoader::load([], $container);

        $ids = array_filter(
            array_keys($container->getDefinitions()),
            static fn (string $id): bool => str_starts_with($id, 'CleverAge\\ArchiveProcessBundle\\Task\\')
        );
        self::assertEqualsCanonicalizing(array_column(iterator_to_array(self::provideTasks()), 0), array_values($ids));

        // Every task has its own code, prefixed by the bridge name
        $codes = array_column(iterator_to_array(self::provideTasks()), 1);
        self::assertSame($codes, array_unique($codes));
        foreach ($codes as $code) {
            self::assertStringStartsWith('archive_', $code);
        }

        // The former ids, removed in 3.0
        self::assertSame([], array_filter(
            array_keys($container->getAliases()),
            static fn (string $id): bool => str_starts_with($id, 'cleverage_archive_process.')
        ));
    }

    public function testConfigurationKeysAreRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unrecognized option "foo" under "cleverage_archive_process"');

        ExtensionLoader::load([[], ['foo' => true]], new ContainerBuilder());
    }

    public function testEmptyConfigurationIsAccepted(): void
    {
        $container = new ContainerBuilder();
        ExtensionLoader::load([[], []], $container);

        self::assertTrue($container->hasDefinition(ZipTask::class));
    }

    public function testConfigurationHasNoOption(): void
    {
        $configuration = ExtensionLoader::getConfiguration();

        $tree = $configuration->getConfigTreeBuilder()->buildTree();
        self::assertInstanceOf(ArrayNode::class, $tree);
        // No option, with or without a default value
        self::assertSame([], $tree->getChildren());
        self::assertSame('cleverage_archive_process', $configuration->getConfigTreeBuilder()->buildTree()->getName());
    }
}
