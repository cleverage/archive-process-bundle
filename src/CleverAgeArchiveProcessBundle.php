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

namespace CleverAge\ArchiveProcessBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class CleverAgeArchiveProcessBundle extends AbstractBundle
{
    /**
     * The root of the configuration, "cleverage_archive_process", is not the one guessed from the bundle name.
     */
    protected string $extensionAlias = 'cleverage_archive_process';

    /**
     * Never null: the extension built by AbstractBundle from configure() and loadExtension().
     */
    #[\Override]
    public function getContainerExtension(): ExtensionInterface
    {
        $extension = parent::getContainerExtension();
        \assert($extension instanceof ExtensionInterface);

        return $extension;
    }

    /**
     * The root directory of the bundle (AbstractBundle guesses it from the class file).
     */
    #[\Override]
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    /**
     * The bundle has no option: any key under "cleverage_archive_process" is rejected.
     */
    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
    }

    /**
     * @param array<string, mixed> $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import(__DIR__.'/../config/services/*.php');
    }
}
