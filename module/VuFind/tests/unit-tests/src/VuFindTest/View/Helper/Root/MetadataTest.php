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

use Laminas\View\Helper\Doctype;
use Laminas\View\Helper\HeadMeta;
use PHPUnit\Framework\MockObject\MockObject;
use VuFind\Escaper\Escaper;
use VuFind\MetadataVocabulary\PluginManager;
use VuFind\MetadataVocabulary\PRISM;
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
     * Get a mock HeadMeta helper.
     */
    protected function getMetaHelper(): MockObject&HeadMeta
    {
        $mock = $this->createMock(HeadMeta::class);
        $mock->expects($this->once())->method('__call')
            ->willReturnCallback(
                function ($method, $args) use ($mock) {
                    if ($method === 'appendName') {
                        $this->assertEquals('prism.title', $args[0]);
                        $this->assertEquals('Fake Title', $args[1]);
                        return $mock;
                    }
                    return null;
                }
            );
        return $mock;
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
        $metaHelper = new HeadMeta(new Escaper(), new Doctype());
        $helper = new Metadata(
            $this->getPluginManager(),
            ['Vocabularies' => [TestHarness::class => ['PRISM']]],
            $metaHelper,
        );
        $helper->generateMetatags(
            $this->getDriver(['Title' => 'Fake Title'])
        );

        $this->assertSame(
            '<meta content="Fake Title" name="prism.title">',
            $metaHelper->toString()
        );
    }
}
