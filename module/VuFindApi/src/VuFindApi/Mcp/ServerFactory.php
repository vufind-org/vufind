<?php

/**
 * Server factory for Model Context Protocol (MCP).
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2025.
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
 * @package  Mcp
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindApi\Mcp;

use Laminas\ServiceManager\Exception\ServiceNotCreatedException;
use Laminas\ServiceManager\Exception\ServiceNotFoundException;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Mcp\Server\Builder;
use Mcp\Server\Server;
use Mcp\Server\Session\FileSessionStore;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use VuFind\Config\ConfigManagerInterface;
use VuFind\Config\Version;
use VuFind\Exception\ConfigException;
use VuFind\Http\RouteHelper;
use VuFind\Http\ServerUrlHelper;
use VuFind\Record\Loader;
use VuFind\Search\SearchRunner;
use VuFindApi\Formatter\RecordFormatter;

/**
 * Server factory for Model Context Protocol (MCP).
 *
 * @category VuFind
 * @package  Mcp
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class ServerFactory implements FactoryInterface
{
    /**
     * Directory to store MCP session files in.
     */
    protected string $sessionDir = 'mcp/session';

    /**
     * FQCNs of services core capability classes need. Always allowed, regardless of config; see
     * buildContainer().
     */
    protected array $coreAllowedServices = [
        ConfigManagerInterface::class,
        Loader::class,
        RecordFormatter::class,
        SearchRunner::class,
        RouteHelper::class,
        ServerUrlHelper::class,
    ];

    /**
     * Namespace prefixes (each including a trailing backslash) that core capability classes live
     * under. Always allowed, regardless of config; see buildContainer().
     */
    protected array $coreCapabilityNamespaces = [
        __NAMESPACE__ . '\Capabilities\\',
    ];

    /**
     * Create an object.
     *
     * @param ContainerInterface $container     Service manager
     * @param string             $requestedName Service being created
     * @param null|array         $options       Extra options (optional)
     *
     * @return object
     *
     * @throws ServiceNotFoundException If unable to resolve the service.
     * @throws ServiceNotCreatedException If an exception is raised when creating a service.
     * @throws ContainerExceptionInterface If any other error occurs.
     */
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null)
    {
        if (Server::class !== $requestedName) {
            throw new \Exception('Unexpected $requestedName passed to this factory: ' . $requestedName);
        }
        if (!empty($options)) {
            throw new \Exception('Unexpected options passed to factory.');
        }

        $configManager = $container->get(ConfigManagerInterface::class);
        $mcpConfig = $configManager->getConfigArray('ModelContextProtocol');
        $topConfig = $configManager->getConfigArray('config');

        $logger = $container->get(\VuFind\Log\Logger::class);
        $cacheManager = $container->get(\VuFind\Cache\Manager::class);
        $cacheDir = $cacheManager->getCacheDir() . $this->sessionDir;

        $builder = Server::builder()
            ->setSession(new FileSessionStore($cacheDir))
            // Capability classes only ever see the service container through the FirewallContainer
            // built here, never the unfiltered $container.
            ->setContainer($this->buildContainer($container, $mcpConfig))
            ->setLogger($logger);
        $this->setServerInfo($builder, $mcpConfig, $topConfig);
        $this->addResourceTemplates($builder, $mcpConfig);
        $this->addTools($builder, $mcpConfig);
        $this->addAutoDiscovery($builder, $mcpConfig);
        return $builder->build();
    }

    /**
     * Build the container the MCP SDK will use to auto-wire capability class constructors.
     *
     * @param ContainerInterface $serviceManager Application service container
     * @param array              $mcpConfig      MCP Server configuration
     *
     * @return ContainerInterface
     */
    protected function buildContainer(ContainerInterface $serviceManager, array $mcpConfig): ContainerInterface
    {
        $allowedServices = array_unique([
            ...$this->coreAllowedServices,
            ...($mcpConfig['AllowedServices'] ?? []),
        ]);
        $capabilityNamespaces = array_unique([
            ...$this->coreCapabilityNamespaces,
            ...($mcpConfig['CapabilityNamespaces'] ?? []),
        ]);
        return new FirewallContainer($serviceManager, $allowedServices, $capabilityNamespaces);
    }

    /**
     * Add server info metadata to the Server Builder.
     *
     * @param Builder $builder   The server builder
     * @param array   $mcpConfig MCP Server configuration
     * @param array   $topConfig Main VuFind configuration
     *
     * @return void
     */
    protected function setServerInfo(Builder $builder, array $mcpConfig, array $topConfig): void
    {
        $name = $mcpConfig['General']['name'] ?? 'VuFind® Server';
        $version = Version::getBuildVersion();
        $description = $mcpConfig['General']['description'] ?? $topConfig['Site']['title'];
        $builder->setServerInfo(name: $name, version: $version, description: $description);
    }

    /**
     * Add resource templates from config to the Server Builder.
     *
     * @param Builder $builder   The server builder
     * @param array   $mcpConfig MCP Server configuration
     *
     * @return void
     */
    protected function addResourceTemplates(Builder $builder, array $mcpConfig): void
    {
        foreach (($mcpConfig['ResourceTemplates'] ?? []) as $name => $resourceTemplate) {
            $className = $this->getRequiredSetting($resourceTemplate, 'class', $name);
            $functionName = $this->getRequiredSetting($resourceTemplate, 'function', $name);
            $uriTemplate = $this->getRequiredSetting($resourceTemplate, 'uriTemplate', $name);
            $title = $resourceTemplate['title'] ?? null;
            $description = $resourceTemplate['description'] ?? null;
            $builder->addResourceTemplate(
                [$className, $functionName],
                uriTemplate: $uriTemplate,
                name: $name,
                title: $title,
                description: $description,
            );
        }
    }

    /**
     * Add tools from config to the Server Builder.
     *
     * @param Builder $builder   The server builder
     * @param array   $mcpConfig MCP Server configuration
     *
     * @return void
     */
    protected function addTools(Builder $builder, array $mcpConfig): void
    {
        foreach (($mcpConfig['Tools'] ?? []) as $name => $tool) {
            $className = $this->getRequiredSetting($tool, 'class', $name);
            $functionName = $this->getRequiredSetting($tool, 'function', $name);
            $title = $tool['title'] ?? null;
            $description = $tool['description'] ?? null;
            $inputSchema = $tool['inputSchema'] ?? null;
            $builder->addTool(
                [$className, $functionName],
                name: $name,
                title: $title,
                description: $description,
                inputSchema: $inputSchema
            );
        }
    }

    /**
     * Get a required setting from an MCP capability config entry (a Tool or ResourceTemplate
     * definition), or throw a clear configuration error if it is missing.
     *
     * @param array  $entry     Config entry
     * @param string $key       Required setting name
     * @param string $entryName Name of the entry (its heading in ModelContextProtocol.yaml), for the
     * error message
     *
     * @return mixed
     *
     * @throws ConfigException
     */
    protected function getRequiredSetting(array $entry, string $key, string $entryName): mixed
    {
        if (!($entry[$key] ?? null)) {
            throw new ConfigException(
                "ModelContextProtocol.yaml: '$entryName' is missing required setting '$key'."
            );
        }
        return $entry[$key];
    }

    /**
     * Set the server builder to auto-discover capabilities in configured folders.
     *
     * @param Builder $builder   The server builder
     * @param array   $mcpConfig MCP Server configuration
     *
     * @return void
     */
    protected function addAutoDiscovery(Builder $builder, array $mcpConfig): void
    {
        if ($discovery = ($mcpConfig['AutoDiscovery'] ?? [])) {
            $params = [$discovery['basePath'] ?? __DIR__];
            if ($scanDirs = $discovery['scanDirs'] ?? []) {
                $params['scanDirs'] = $scanDirs;
            }
            if ($excludeDirs = $discovery['excludeDirs'] ?? []) {
                $params['excludeDirs'] = $excludeDirs;
            }
            $builder->setDiscovery(...$params);
        }
    }
}
