<?php

/**
 * Mix-in for accessing a real Solr instance during testing.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2021.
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
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest\Feature;

use Laminas\EventManager\SharedEventManager;
use VuFind\Search\BackendManager;
use VuFind\Search\Factory\UrlQueryHelperFactory;
use VuFind\Search\Solr\HierarchicalFacetHelper;

/**
 * Mix-in for accessing a real Solr instance during testing.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
trait LiveSolrTrait
{
    use ConfigRelatedServicesTrait;

    /**
     * Container for services related to live Solr connectivity.
     *
     * @var \VuFindTest\Container\MockContainer
     */
    protected $liveSolrContainer = null;

    /**
     * Create and populate container for services related to live Solr connectivity.
     *
     * @return \VuFindTest\Container\MockContainer
     */
    protected function createLiveSolrContainer()
    {
        $container = new \VuFindTest\Container\MockContainer($this);
        $config = include APPLICATION_PATH . '/module/VuFind/config/module.config.php';
        $container->set(\VuFind\Log\Logger::class, $this->createMock(\Psr\Log\LoggerInterface::class));
        $this->addConfigRelatedServicesToContainer($container, moduleConfig: $config);
        $httpFactory = new \VuFind\Service\HttpServiceFactory();
        $container->set(
            \VuFindHttp\HttpService::class,
            $httpFactory($container, \VuFindHttp\HttpService::class)
        );
        $container->set('SharedEventManager', new SharedEventManager());
        $container->set(
            \VuFind\RecordDriver\PluginManager::class,
            new \VuFind\RecordDriver\PluginManager($container, $config['vufind']['plugin_managers']['recorddriver'])
        );
        $registry = new \VuFind\Search\BackendRegistry(
            $container,
            $config['vufind']['plugin_managers']['search_backend']
        );
        $backendManager = new BackendManager($registry);
        $container->set(BackendManager::class, $backendManager);
        $container->set(
            \VuFind\Search\Options\PluginManager::class,
            new \VuFind\Search\Options\PluginManager(
                $container,
                $config['vufind']['plugin_managers']['search_options']
            )
        );
        $container->set(
            \VuFind\Search\Params\PluginManager::class,
            new \VuFind\Search\Params\PluginManager(
                $container,
                $config['vufind']['plugin_managers']['search_params']
            )
        );
        $container->set(
            \VuFind\Search\Results\PluginManager::class,
            new \VuFind\Search\Results\PluginManager(
                $container,
                $config['vufind']['plugin_managers']['search_results']
            )
        );
        $container->set(UrlQueryHelperFactory::class, new UrlQueryHelperFactory());
        $container->set(HierarchicalFacetHelper::class, new HierarchicalFacetHelper());
        $searchService = new \VuFindSearch\Service();
        $container->set(\VuFindSearch\Service::class, $searchService);
        $events = $searchService->getEventManager();
        $events->attach('resolve', [$backendManager, 'onResolve']);
        return $container;
    }

    /**
     * Get container for services related to live Solr connectivity.
     *
     * @return \VuFindTest\Container\MockContainer
     */
    protected function getLiveSolrContainer()
    {
        if (null === $this->liveSolrContainer) {
            $this->liveSolrContainer = $this->createLiveSolrContainer();
        }
        return $this->liveSolrContainer;
    }

    /**
     * Get a search backend.
     *
     * @param string $name Backend name
     *
     * @return object
     */
    protected function getBackend($name = 'Solr')
    {
        return $this->getLiveSolrContainer()
            ->get(\VuFind\Search\BackendManager::class)->get($name);
    }

    /**
     * Get a search results object.
     *
     * @param string $name Backend name
     *
     * @return \VuFind\Search\Base\Results
     */
    protected function getResultsObject($name = 'Solr')
    {
        return $this->getLiveSolrContainer()
            ->get(\VuFind\Search\Results\PluginManager::class)->get($name);
    }
}
