<?php

/**
 * Entity manager factory.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2025.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License version 2,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see
 * <https://www.gnu.org/licenses/>.
 *
 * @category VuFind
 * @package  Db
 * @author   Aleksi Peebles <aleksi.peebles@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */

namespace VuFind\Db;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Proxy\ProxyFactory;
use Laminas\Cache\Psr\CacheItemPool\CacheItemPoolDecorator;
use Laminas\Cache\Storage\Adapter\BlackHole;
use Laminas\ServiceManager\Exception\ServiceNotCreatedException;
use Laminas\ServiceManager\Exception\ServiceNotFoundException;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerExceptionInterface as ContainerException;
use Psr\Container\ContainerInterface;
use VuFind\Db\Mapping\ClassMetadataFactory;
use VuFind\Db\Mapping\ClassMetadataMappingsInterface;

/**
 * Entity manager factory.
 *
 * Sets up the entity manager as described in the Doctrine ORM documentation
 * so that targetEntity resolution will occur reliably.
 *
 * @category VuFind
 * @package  Db
 * @author   Aleksi Peebles <aleksi.peebles@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
class EntityManagerFactory implements \Laminas\ServiceManager\Factory\FactoryInterface
{
    /**
     * Create an object.
     *
     * @param ContainerInterface $container     Service manager
     * @param string             $requestedName Service being created
     * @param null|array         $options       Extra options (optional)
     *
     * @return object
     *
     * @throws ServiceNotFoundException if unable to resolve the service.
     * @throws ServiceNotCreatedException if an exception is raised when
     * creating a service.
     * @throws ContainerException&\Throwable if any other error occurs
     */
    #[\PHPMD\Attribute\SuppressWarnings(\PHPMD\Rule\UnusedFormalParameter::class)]
    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): mixed
    {
        $connection = $container->get(Connection::class);
        $paths = [
            __DIR__ . '/Entity',
        ];

        $isDevMode = APPLICATION_ENV == 'development';
        $config = ORMSetup::createAttributeMetadataConfig($paths, $isDevMode, cache: $this->getCache($container));
        $config->setClassMetadataFactoryName(ClassMetadataFactory::class);
        $config->setProxyDir(LOCAL_CACHE_DIR . (PHP_SAPI === 'cli' ? '/cli' : '') . '/doctrine-proxies');
        $config->setProxyNamespace('DoctrineProxies');
        $config->setAutoGenerateProxyClasses(
            $isDevMode ? ProxyFactory::AUTOGENERATE_ALWAYS : ProxyFactory::AUTOGENERATE_FILE_NOT_EXISTS_OR_CHANGED
        );
        if (PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        }

        $entityAliases = $this->getEntityAliases($container);

        $entityManager = new EntityManager($connection, $config);

        // Add entity mappings to class metadata factory:
        $metadataFactory = $entityManager->getMetadataFactory();
        if ($metadataFactory instanceof ClassMetadataMappingsInterface) {
            $metadataFactory->setAliases($entityAliases);
        }

        // Add LoadClassMetadataListener:
        $entityManager->getEventManager()->addEventListener(
            Events::loadClassMetadata,
            new LoadClassMetadataListener($entityManager, $entityAliases)
        );

        return $entityManager;
    }

    /**
     * Get cache adapter.
     *
     * @param ContainerInterface $container Service manager
     *
     * @return CacheItemPoolInterface
     */
    protected function getCache(ContainerInterface $container): CacheItemPoolInterface
    {
        if ('cli' === PHP_SAPI) {
            return new CacheItemPoolDecorator(new BlackHole());
        }

        return new CacheItemPoolDecorator($container->get(\VuFind\Cache\Manager::class)->getCache('object'));
    }

    /**
     * Get list of entity aliases.
     *
     * @param ContainerInterface $container Service manager
     *
     * @return array
     */
    protected function getEntityAliases(ContainerInterface $container): array
    {
        $config = $container->get('Config');
        return $config['vufind']['plugin_managers']['db_entity']['aliases'] ?? [];
    }
}
