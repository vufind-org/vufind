<?php

/**
 * ServerUrl View Helper Test Class.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2026.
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

use VuFind\Http\ServerUrlHelper;
use VuFind\View\Helper\Root\ServerUrl;

/**
 * ServerUrl View Helper Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class ServerUrlTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\ViewTrait;

    /**
     * Test that the helper appropriately proxies the ServerUrlHelper.
     *
     * @return void
     */
    public function testProxyBehavior(): void
    {
        $serverHelper = $this->createMock(ServerUrlHelper::class);
        $serverHelper->expects($this->once())->method('getCurrentUrl')->willReturn('current');
        $serverHelper->expects($this->exactly(2))->method('getBaseUrl')->willReturn('base');
        $serverHelper->expects($this->once())->method('getUrlForPath')->with('/test')->willReturn('url');
        $viewHelper = new ServerUrl($serverHelper);
        $this->assertSame('current', $viewHelper(true));
        $this->assertSame('base', $viewHelper());
        $this->assertSame('base', $viewHelper(null));
        $this->assertSame('url', $viewHelper('/test'));
    }
}
