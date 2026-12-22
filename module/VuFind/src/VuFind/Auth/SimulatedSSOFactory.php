<?php

/**
 * Factory for SimulatedSSO authentication module.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2023.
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
 * @package  Authentication
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFind\Auth;

use Laminas\ServiceManager\Exception\ServiceNotCreatedException;
use Laminas\ServiceManager\Exception\ServiceNotFoundException;
use Psr\Container\ContainerExceptionInterface as ContainerException;
use Psr\Container\ContainerInterface;
use VuFind\Application\CurrentContext;
use VuFind\Http\RouteHelper;
use VuFind\Http\ServerUrlHelper;

/**
 * Factory for SimulatedSSO authentication module.
 *
 * @category VuFind
 * @package  Authentication
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class SimulatedSSOFactory implements \Laminas\ServiceManager\Factory\FactoryInterface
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
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null
    ): mixed {
        if (!empty($options)) {
            throw new \Exception('Unexpected options passed to factory.');
        }
        // The services aren't set up yet when this factory runs, so we need to wrap the functionality in a callback
        // function to ensure everything is ready when it is called.
        $getUrl = function ($target) use ($container) {
            $serverUrlHelper = $container->get(ServerUrlHelper::class);
            $routeHelper = $container->get(RouteHelper::class);
            return $serverUrlHelper->getUrlForPath(
                $routeHelper->getUrlFromRoute('simulatedsso-login', queryParams: ['return' => $target])
            );
        };
        $config = $container->get(\VuFind\Config\ConfigManagerInterface::class)->getConfigArray('SimulatedSSO');
        return new $requestedName(
            $getUrl,
            $config,
            $container->get(\VuFind\Auth\ILSAuthenticator::class),
            $container->get(CurrentContext::class)->get('SessionId')
        );
    }
}
