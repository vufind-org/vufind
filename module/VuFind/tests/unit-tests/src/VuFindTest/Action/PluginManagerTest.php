<?php

/**
 * Action PluginManager Test Class.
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
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest\Action;

use PHPUnit\Framework\Attributes\DataProvider;
use VuFind\Action\PluginManager;
use VuFindTest\Container\MockContainer;

/**
 * Action PluginManager Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class PluginManagerTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Create a plugin manager using VuFind's default action configuration.
     *
     * @return PluginManager
     */
    protected function getPluginManager(): PluginManager
    {
        $config = include __DIR__ . '/../../../../../config/pluginmanager.config.php';
        return new PluginManager(new MockContainer($this), $config['action']);
    }

    /**
     * Data provider for testGetActionHandlerName.
     *
     * @return \Iterator<(int | string), mixed>
     */
    public static function getActionHandlerNameProvider(): \Iterator
    {
        // Resolved by auto-discovery:
        yield 'exact case' => ['Search', 'Results', 'search/results'];
        yield 'lower case' => ['search', 'results', 'search/results'];
        yield 'upper case' => ['SEARCH', 'RESULTS', 'search/results'];
        yield 'mixed case' => ['sEaRcH', 'ReSuLtS', 'search/results'];
        // Resolved by alias:
        yield 'exact case alias' => ['AJAX', 'JSON', 'ajax/json'];
        yield 'lower case alias' => ['ajax', 'json', 'ajax/json'];
        // Unlike laminas-mvc's AbstractController::getMethodFromAction(), separators
        // are not stripped. RateLimiterManager relies on this when matching policy
        // filters, so if this changes, it must change too.
        yield 'hyphen in action' => ['Search', 'Re-Sults', null];
        yield 'underscore in action' => ['search', 're_sults', null];
        yield 'period in action' => ['search', 're.sults', null];
        yield 'separators in alias action' => ['ajax', 'j-s_on', null];
        yield 'unknown action' => ['Search', 'NoSuchAction', null];
    }

    /**
     * Test that controller and action names are resolved case-insensitively, and
     * that separators are not ignored.
     *
     * @param string  $category Category (controller) name
     * @param string  $action   Action name
     * @param ?string $expected Expected action handler name
     *
     * @return void
     */
    #[DataProvider('getActionHandlerNameProvider')]
    public function testGetActionHandlerName(string $category, string $action, ?string $expected): void
    {
        $this->assertSame($expected, $this->getPluginManager()->getActionHandlerName($category, $action));
    }
}
