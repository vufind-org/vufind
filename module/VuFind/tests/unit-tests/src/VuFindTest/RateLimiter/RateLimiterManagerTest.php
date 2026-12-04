<?php

/**
 * RateLimiterManager Test Class.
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

namespace VuFindTest\RateLimiter;

use Laminas\Http\PhpEnvironment\Request;
use Laminas\Mvc\MvcEvent;
use Laminas\Router\RouteMatch;
use PHPUnit\Framework\Attributes\DataProvider;
use VuFind\Net\IpAddressUtils;
use VuFind\RateLimiter\RateLimiterManager;

/**
 * RateLimiterManager Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class RateLimiterManagerTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Create a rate limiter manager with the given policies.
     *
     * @param array $policies Policy configuration
     *
     * @return RateLimiterManager
     */
    protected function getManager(array $policies): RateLimiterManager
    {
        return new RateLimiterManager(
            ['General' => ['enabled' => true], 'Policies' => $policies],
            '127.0.0.1',
            null,
            fn () => null,
            new IpAddressUtils()
        );
    }

    /**
     * Create an MVC event for the given route parameters.
     *
     * @param array $routeParams Route match parameters
     * @param array $query       Query parameters
     *
     * @return MvcEvent
     */
    protected function getEvent(array $routeParams, array $query = []): MvcEvent
    {
        $request = new Request();
        $request->getQuery()->fromArray($query);
        $event = new MvcEvent();
        $event->setRequest($request);
        $event->setRouteMatch(new RouteMatch($routeParams));
        return $event;
    }

    /**
     * Data provider for testGetPolicyIdForEventIgnoresControllerAndActionCase.
     *
     * @return array
     */
    public static function controllerActionCaseProvider(): array
    {
        return [
            'exact case' => ['Search', 'Results', 'search'],
            'lower case' => ['search', 'results', 'search'],
            'upper case' => ['SEARCH', 'RESULTS', 'search'],
            'mixed case' => ['sEaRcH', 'ReSuLtS', 'search'],
            'hyphen in action' => ['Search', 'Re-Sults', 'search'],
            'underscore in action' => ['search', 're_sults', 'search'],
            'separators in AJAX action' => ['ajax', 'j-s_on', 'search', ['method' => 'getSearchResults']],
            'lower case AJAX' => ['ajax', 'json', 'search', ['method' => 'getSearchResults']],
            'different action' => ['search', 'home', 'general'],
            'different method' => ['ajax', 'json', 'general', ['method' => 'getItemStatuses']],
        ];
    }

    /**
     * Test that controller and action filters match regardless of case, since
     * controllers and actions are dispatched case-insensitively.
     *
     * @param string $controller Controller in route match
     * @param string $action     Action in route match
     * @param string $expected   Expected policy
     * @param array  $query      Query parameters
     *
     * @return void
     */
    #[DataProvider('controllerActionCaseProvider')]
    public function testGetPolicyIdForEventIgnoresControllerAndActionCase(
        string $controller,
        string $action,
        string $expected,
        array $query = []
    ): void {
        $manager = $this->getManager(
            [
                'search' => [
                    'filters' => [
                        ['controller' => 'Search', 'action' => 'Results'],
                        [
                            'controller' => 'AJAX',
                            'action' => 'JSON',
                            'params' => ['method' => 'getSearchResults'],
                        ],
                    ],
                ],
                'general' => [],
            ]
        );
        $event = $this->getEvent(compact('controller', 'action'), $query);
        $this->assertEquals($expected, $manager->getPolicyIdForEvent($event));
    }

    /**
     * Data provider for testGetPolicyIdForEventExemptsTurnstileIgnoringCase.
     *
     * @return array
     */
    public static function turnstileCaseProvider(): array
    {
        return [
            'exact case' => ['Turnstile'],
            'lower case' => ['turnstile'],
        ];
    }

    /**
     * Test that the Turnstile controller is exempt regardless of case.
     *
     * @param string $controller Controller in route match
     *
     * @return void
     */
    #[DataProvider('turnstileCaseProvider')]
    public function testGetPolicyIdForEventExemptsTurnstileIgnoringCase(string $controller): void
    {
        $manager = $this->getManager(['general' => []]);
        $event = $this->getEvent(['controller' => $controller, 'action' => 'Challenge']);
        $this->assertNull($manager->getPolicyIdForEvent($event));
    }
}
