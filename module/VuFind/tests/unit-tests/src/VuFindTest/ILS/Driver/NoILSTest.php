<?php

/**
 * ILS driver test.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2011.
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
 * @link     https://vufind.org Main Page
 */

namespace VuFindTest\ILS\Driver;

use PHPUnit\Framework\MockObject\MockObject;
use VuFind\ILS\Driver\NoILS;

/**
 * ILS driver test.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */
class NoILSTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Mock record loader.
     */
    protected MockObject&\VuFind\Record\Loader $loader;

    /**
     * Driver object.
     *
     * @var NoILS
     */
    protected $driver;

    /**
     * Standard setup method.
     */
    public function setUp(): void
    {
        $this->loader = $this->getMockBuilder(\VuFind\Record\Loader::class)
            ->setConstructorArgs(
                [
                    $this->createMock(\VuFindSearch\Service::class),
                    $this->createMock(\VuFind\RecordDriver\PluginManager::class),
                ]
            )->getMock();
        $this->driver = new NoILS($this->loader);
        $this->driver->init();
    }

    /**
     * Test that driver defaults to 'ils-offline' mode when no config is provided.
     *
     * @return void
     */
    public function testDefaultOfflineMode(): void
    {
        $this->assertEquals('ils-offline', $this->driver->getOfflineMode());
    }

    /**
     * Test that driver defaults to visible login mode when no config is provided.
     *
     * @return void
     */
    public function testDefaultLoginVisibility(): void
    {
        $this->assertFalse($this->driver->loginIsHidden());
    }

    /**
     * Test that driver defaults to hidden holdings mode when no config is provided.
     *
     * @return void
     */
    public function testDefaultHoldingsVisibility(): void
    {
        $this->assertFalse($this->driver->hasHoldings('foo'));
    }

    /**
     * Test that driver makes holdings visible when in custom mode.
     *
     * @return void
     */
    public function testCustomHoldingsVisibility(): void
    {
        $this->driver->setConfig(
            [
                'settings' => ['useHoldings' => 'custom'],
                'Holdings' => [
                    'number' => 0,
                    'availability' => false,
                    'status' => 'foo',
                    'use_unknown_message' => true,
                    'location' => 'bar',
                    'reserve' => 'N',
                    'callnumber' => 'xyzzy',
                    'barcode' => null,
                ],
            ]
        );
        $this->assertTrue($this->driver->hasHoldings('foo'));
    }

    /**
     * Test various methods that aren't expected to actually do anything.
     *
     * @return void
     */
    public function testUnsupportedFunctions(): void
    {
        $this->assertEquals([], $this->driver->getPurchaseHistory('foo'));
        $this->assertEquals(null, $this->driver->patronLogin('foo', 'bar'));
        $this->assertEmpty($this->driver->getConfig('Holds'));
    }
}
