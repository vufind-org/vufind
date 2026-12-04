<?php

/**
 * SwitchQuery recommendation module Test Class.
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

namespace VuFindTest\Recommend;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use VuFind\Recommend\SwitchQuery;
use VuFind\Search\BackendManager;
use VuFind\Search\Solr\Params;
use VuFind\Search\Solr\Results;

/**
 * SwitchQuery recommendation module Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class SwitchQueryTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\SearchServiceTrait;

    /**
     * Test "getResults".
     *
     * @return void
     */
    public function testGetResults(): void
    {
        $results = $this->getMockResults();
        $sq = $this->getSwitchQuery($results);
        $this->assertEquals($results, $sq->getResults());
    }

    /**
     * Data provider for testQuerySwitching().
     *
     * @return Generator
     */
    public static function queryProvider(): Generator
    {
        yield 'lowercase Booleans' => [
            'query' => 'a or b',
            'expected' => [
                'switchquery_lowercasebools' => 'a OR b',
                'switchquery_wildcard' => 'a or b*',
            ],
        ];
        yield 'lowercase Booleans with case insensitivity (should be skipped)' => [
            'query' => 'a or b',
            'expected' => [],
            'queryType' => 'basic',
            'settings' => ':unwantedbools,wildcard',
            'csBools' => false,
        ];
        yield 'id query' => [
            'query' => 'id:foo',
            'expected' => [],
        ];
        yield 'advanced query' => [
            'query' => '',
            'expected' => [],
            'queryType' => 'advanced',
        ];
        yield 'unwanted Booleans' => [
            'query' => 'AND NOT OR',
            'expected' => [
                'switchquery_unwantedbools' => '"AND NOT OR"',
                'switchquery_wildcard' => 'AND NOT OR*',
            ],
        ];
        yield 'unwanted quotes' => [
            'query' => '"my phrase"',
            'expected' => [
                'switchquery_unwantedquotes' => 'my phrase',
            ],
        ];
        yield 'transform unwanted character' => [
            'query' => 'abcd',
            'expected' => [
                'switchquery_truncatechar' => 'abc',
            ],
            'queryType' => 'basic',
            'settings' => ':wildcard:truncatechar',
        ];
        yield 'transform unwanted character on phrase (should omit suggestions)' => [
            'query' => '"my phrase"',
            'expected' => [],
            'queryType' => 'basic',
            'settings' => ':unwantedquotes:truncatechar',
        ];
        yield 'query with trailing space' => [
            'query' => 'foo ',
            'expected' => [
                'switchquery_wildcard' => 'foo*',
            ],
        ];
    }

    /**
     * Test query switching.
     *
     * @param string      $query     Query to evaluate
     * @param array       $expected  Expected result
     * @param string      $queryType Query type ('basic' or 'advanced')
     * @param string      $settings  SwitchQuery module configuration settings
     * @param bool|string $csBools   Case sensitive Booleans setting
     * @param bool        $csRanges  Case sensitive ranges setting
     *
     * @return void
     */
    #[DataProvider('queryProvider')]
    public function testQuerySwitching(
        string $query,
        array $expected,
        string $queryType = 'basic',
        string $settings = '',
        bool|string $csBools = true,
        bool $csRanges = true
    ): void {
        $results = $this->getMockResults($query, $queryType);
        $bm = $this->getMockBackendManager($csBools, $csRanges);
        $sq = $this->getSwitchQuery($results, $settings, $bm);
        $this->assertEquals($expected, $sq->getSuggestions());
    }

    /**
     * Get a fully configured module.
     *
     * @param ?Results        $results  results object
     * @param string          $settings settings
     * @param ?BackendManager $bm       backend manager
     *
     * @return SwitchQuery
     */
    protected function getSwitchQuery(
        ?Results $results = null,
        string $settings = '',
        ?BackendManager $bm = null
    ): SwitchQuery {
        $results ??= $this->getMockResults();
        $sq = new SwitchQuery(
            $this->getSearchService($bm ?? $this->getMockBackendManager())
        );
        $sq->setConfig($settings);
        $sq->init($results->getParams(), new \Laminas\Stdlib\Parameters([]));
        $sq->process($results);
        return $sq;
    }

    /**
     * Get a mock backend manager.
     *
     * @param bool|string $csBools  Case sensitive Booleans setting
     * @param bool        $csRanges Case sensitive ranges setting
     *
     * @return BackendManager
     */
    protected function getMockBackendManager(bool|string $csBools = true, bool $csRanges = true): BackendManager
    {
        $helper = new \VuFindSearch\Backend\Solr\LuceneSyntaxHelper($csBools, $csRanges);
        $queryBuilder = $this->createMock(\VuFindSearch\Backend\Solr\QueryBuilder::class);
        $queryBuilder->method('getLuceneHelper')->willReturn($helper);
        $backend = $this->createMock(\VuFindSearch\Backend\Solr\Backend::class);
        $backend->method('getIdentifier')->willReturn('Solr');
        $backend->method('getQueryBuilder')->willReturn($queryBuilder);
        $container = new \VuFindTest\Container\MockContainer($this);
        $container->set('Solr', $backend);
        return new BackendManager($container);
    }

    /**
     * Get a mock results object.
     *
     * @param string $query Query to include
     * @param string $type  Query type ('basic' or 'advanced')
     *
     * @return Results
     */
    protected function getMockResults(string $query = '', string $type = 'basic'): Results
    {
        $params = $this->getMockParams($query, $type);
        $results = $this->createMock(Results::class);
        $results->method('getParams')->willReturn($params);
        return $results;
    }

    /**
     * Get a mock params object.
     *
     * @param string $query Query to include
     * @param string $type  Query type ('basic' or 'advanced')
     *
     * @return Params
     */
    protected function getMockParams($query = '', $type = 'basic'): Params
    {
        $params = $this->createMock(Params::class);
        $params->method('getDisplayQuery')->willReturn($query);
        $params->method('getSearchType')->willReturn($type);
        return $params;
    }
}
