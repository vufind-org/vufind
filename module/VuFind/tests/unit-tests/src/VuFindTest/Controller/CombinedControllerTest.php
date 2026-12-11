<?php

/**
 * CombinedController Test Class.
 *
 * PHP version 8
 *
 * Copyright (C) Lehigh University 2026.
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
 * @license  https://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

declare(strict_types=1);

namespace VuFindTest\Controller;

use Laminas\Http\Response;
use Laminas\Mvc\Controller\Plugin\Url;
use Laminas\Stdlib\Parameters;
use PHPUnit\Framework\Attributes\DataProvider;
use VuFind\Config\ConfigManagerInterface;
use VuFind\Controller\CombinedController;
use VuFind\Search\Base\Options;
use VuFind\Search\Options\PluginManager as OptionsManager;
use VuFindTest\Container\MockContainer;

/**
 * CombinedController Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  https://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class CombinedControllerTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Data provider for testSearchboxActionHiddenFilters().
     *
     * @return \Iterator<(int | string), mixed>
     */
    public static function searchboxHiddenFiltersProvider(): \Iterator
    {
        $plainSolr = ['type' => ['VuFind'], 'target' => ['Solr'], 'label' => ['Catalog']];
        $withBooks = [
            'type' => ['VuFind', 'VuFind', 'VuFind'],
            'target' => ['Solr', 'Solr:books', 'Summon'],
            'label' => ['Catalog', 'Books', 'Articles'],
        ];
        $booksFilter = ['format:"Book"'];
        $ebooksFilter = ['format:"eBook"'];
        yield 'tab filter with no matching drop-down option is retained' => [
            $plainSolr, 'VuFind:Solr|AllFields', 'Solr', $booksFilter, $booksFilter,
        ];
        yield 'choosing unfiltered option over matching filtered option clears filter' => [
            $withBooks, 'VuFind:Solr|AllFields', 'Solr', $booksFilter, null,
        ];
        yield 'unmatched tab filter is retained even when other filtered options exist' => [
            $withBooks, 'VuFind:Solr|AllFields', 'Solr', $ebooksFilter, $ebooksFilter,
        ];
        yield 'choosing filtered option applies its configured filter' => [
            $withBooks, 'VuFind:Solr:books|AllFields', 'Solr', $ebooksFilter, ['format:Book'],
        ];
        yield 'switching backends clears filter' => [
            $withBooks, 'VuFind:Summon|AllFields', 'Solr', $booksFilter, null,
        ];
        yield 'no hidden filters submitted' => [
            $plainSolr, 'VuFind:Solr|AllFields', 'Solr', null, null,
        ];
    }

    /**
     * Test handling of hidden filters when redirecting from the combined search box.
     *
     * @param array  $combinedHandlers [CombinedHandlers] configuration
     * @param string $type             Submitted type parameter
     * @param string $activeClass      Submitted activeSearchClassId parameter
     * @param ?array $hiddenFilters    Submitted hiddenFilters parameter
     * @param ?array $expectedFilters  Expected hiddenFilters in the redirect URL
     *
     * @return void
     */
    #[DataProvider('searchboxHiddenFiltersProvider')]
    public function testSearchboxActionHiddenFilters(
        array $combinedHandlers,
        string $type,
        string $activeClass,
        ?array $hiddenFilters,
        ?array $expectedFilters
    ): void {
        $configs = [
            'config' => ['SearchTabsFilters' => ['Solr:books' => ['format:Book']]],
            'combined' => [],
            'searchbox' => ['General' => ['combinedHandlers' => true], 'CombinedHandlers' => $combinedHandlers],
        ];
        $container = new MockContainer($this);
        $configManager = $this->createMock(ConfigManagerInterface::class);
        $configManager->method('getConfigArray')->willReturnCallback(fn (string $id): array => $configs[$id] ?? []);
        $container->set(ConfigManagerInterface::class, $configManager);
        $options = $this->createMock(Options::class);
        $options->method('getSearchAction')->willReturn('search-results');
        $optionsManager = $this->createMock(OptionsManager::class);
        $optionsManager->method('get')->willReturn($options);
        $container->set(OptionsManager::class, $optionsManager);

        $controller = new CombinedController($container);
        $url = $this->createMock(Url::class);
        $url->method('fromRoute')->willReturn('/Search/Results');
        $controller->getPluginManager()->setService('url', $url);
        $controller->getEvent()->setResponse(new Response());
        $query = ['lookfor' => 'foo', 'type' => $type, 'activeSearchClassId' => $activeClass];
        if (null !== $hiddenFilters) {
            $query['hiddenFilters'] = $hiddenFilters;
        }
        $controller->getRequest()->setQuery(new Parameters($query));

        $response = $controller->searchboxAction();
        $location = $response->getHeaders()->get('Location')->getUri();
        parse_str(parse_url($location, PHP_URL_QUERY), $redirectParams);
        $this->assertEquals('/Search/Results', parse_url($location, PHP_URL_PATH));
        $this->assertEquals('AllFields', $redirectParams['type']);
        $this->assertArrayNotHasKey('activeSearchClassId', $redirectParams);
        $this->assertEquals($expectedFilters, $redirectParams['hiddenFilters'] ?? null);
    }
}
