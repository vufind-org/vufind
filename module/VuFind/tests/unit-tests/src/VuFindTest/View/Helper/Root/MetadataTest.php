<?php

/**
 * Metadata Test Class.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2020.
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

namespace VuFindTest\View\Helper\Root;

use PHPUnit\Framework\MockObject\MockObject;
use VuFind\MetadataVocabulary\PluginManager;
use VuFind\MetadataVocabulary\PRISM;
use VuFind\View\GlobalsContainer;
use VuFind\View\Helper\Root\Metadata;
use VuFindTest\RecordDriver\TestHarness;

/**
 * Metadata Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class MetadataTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Get a fake record driver.
     *
     * @param array $data Test data
     *
     * @return TestHarness
     */
    protected function getDriver($data)
    {
        $driver = new TestHarness();
        $driver->setRawData($data);
        return $driver;
    }

    /**
     * Get a mock plugin manager.
     */
    protected function getPluginManager(): MockObject&PluginManager
    {
        $mock = $this->getMockBuilder(PluginManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $mock->expects($this->once())->method('get')
            ->with('PRISM')
            ->willReturn(new PRISM());
        return $mock;
    }

    /**
     * Test basic functionality of the helper.
     *
     * @return void
     */
    public function testMetadata()
    {
        $globalsContainer = new GlobalsContainer();
        $helper = new Metadata(
            $this->getPluginManager(),
            ['Vocabularies' => [TestHarness::class => ['PRISM']]],
            $globalsContainer,
        );
        $helper->generateMetatags(
            $this->getDriver(['Title' => 'Fake Title'])
        );

        $this->assertSame(
            [
                'prism.title' => ['Fake Title'],
            ],
            $globalsContainer['metaTags'] ?? []
        );
    }
}
