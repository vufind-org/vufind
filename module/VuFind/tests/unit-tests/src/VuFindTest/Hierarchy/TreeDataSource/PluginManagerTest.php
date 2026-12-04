<?php

/**
 * Hierarchy Tree Data Source Plugin Manager Test Class.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2010.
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

namespace VuFindTest\Hierarchy\TreeDataSource;

use VuFind\Hierarchy\TreeDataSource\PluginManager;

/**
 * Hierarchy Tree Data Source Plugin Manager Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class PluginManagerTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\ReflectionTrait;
    use \VuFindTest\Feature\ServiceManagerTrait;

    /**
     * Test that the "shared by default" setting is correctly configured.
     *
     * @return void
     */
    public function testSharedByDefault(): void
    {
        $pm = $this->getServiceManager()->get(PluginManager::class);
        $this->assertTrue($this->getProperty($this->findClosestProperty($pm, 'plugins'), 'sharedByDefault'));
    }

    /**
     * Test expected interface.
     *
     * @return void
     */
    public function testExpectedInterface()
    {
        $this->expectException(\Laminas\ServiceManager\Exception\InvalidServiceException::class);
        $this->expectExceptionMessage(
            'Plugin ArrayObject does not belong to VuFind\\Hierarchy\\TreeDataSource\\AbstractBase'
        );

        $pm = new PluginManager(new \VuFindTest\Container\MockContainer($this));
        $pm->validate(new \ArrayObject());
    }
}
