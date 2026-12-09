<?php

/**
 * Service Manager helper methods for unit tests.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2026.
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
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest\Feature;

use Laminas\ServiceManager\ServiceManager;

/**
 * Service Manager helper methods for unit tests.
 *
 * @category VuFind
 * @package  Tests
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
trait ServiceManagerTrait
{
    /**
     * Get a functional Service Manager.
     *
     * @param array $services Overridden services
     *
     * @return ServiceManager
     */
    protected function getServiceManager(array $services = []): ServiceManager
    {
        $config = include __DIR__ . '/../../../config/module.config.php';
        $serviceManager = new ServiceManager($config['service_manager']);
        $services['Config'] ??= $config;
        foreach ($services as $name => $service) {
            $serviceManager->setService($name, $service);
        }
        $serviceManager->setAlias('config', 'Config');
        return $serviceManager;
    }
}
