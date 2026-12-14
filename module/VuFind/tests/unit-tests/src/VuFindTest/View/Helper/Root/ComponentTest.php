<?php

/**
 * Class ComponentTest.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2022.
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
 * @author   Chris Hallberg <challber@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindTest\View\Helper\Root;

use VuFind\View\GlobalsContainer;
use VuFind\View\Helper\Root\Component;
use VuFind\View\Renderer\TemplateRendererInterface;

/**
 * Component Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Chris Hallberg <challber@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class ComponentTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Get view helper to test.
     *
     * @return Component
     */
    protected function getHelper()
    {
        $renderer = $this->createMock(TemplateRendererInterface::class);
        $renderer->method('renderTemplateAsString')->willReturnArgument(1);

        $helper = new Component($renderer, $this->createMock(GlobalsContainer::class));

        return $helper;
    }

    /**
     * Test basic Component conversion.
     *
     * @return void
     */
    public function testComponent(): void
    {
        $helper = $this->getHelper();

        $this->assertEquals('_ui/components/menu', $helper('menu'));
        $this->assertEquals('_ui/components/menu/sub/sub', $helper('menu/sub/sub'));
        $this->assertEquals('_ui/atoms/menu', $helper('@atoms/menu'));
        $this->assertEquals('_ui/atoms/menu/login', $helper('@atoms/menu/login'));
    }
}
