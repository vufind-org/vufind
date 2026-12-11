<?php

/**
 * RecordDataFormatter Test Class.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2016.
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

use Laminas\View\Helper\EscapeHtml;
use Laminas\View\Helper\EscapeHtmlAttr;
use Laminas\View\HelperPluginManager;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Renderer\RendererInterface;
use Laminas\View\Resolver\ResolverInterface;
use Laminas\View\Resolver\TemplatePathStack;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Container\ContainerInterface;
use VuFind\ActionHelper\LoginHelper;
use VuFind\Escaper\Escaper;
use VuFind\Http\RouteHelper;
use VuFind\Http\ServerUrlHelper;
use VuFind\RecordDataFormatter\Specs\DefaultRecord as DefaultRecordSpec;
use VuFind\RecordDriver\AbstractBase;
use VuFind\RecordDriver\Response\PublicationDetails;
use VuFind\Tags\TagsService;
use VuFind\View\GlobalsContainer;
use VuFind\View\Helper\Root\RecordDataFormatter;
use VuFind\View\Helper\Root\SchemaOrg;
use VuFind\View\Helper\Root\Url;

use function count;

/**
 * RecordDataFormatter Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class RecordDataFormatterTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\FixtureTrait;
    use \VuFindTest\Feature\ViewTrait;
    use \VuFindTest\Feature\ConfigRelatedServicesTrait;

    /**
     * Get a mock record router.
     *
     * @return MockObject&\VuFind\Record\Router
     */
    protected function getMockRecordRouter(): MockObject&\VuFind\Record\Router
    {
        $mock = $this->getMockBuilder(\VuFind\Record\Router::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getActionRouteDetails'])
            ->getMock();
        $mock->method('getActionRouteDetails')->willReturn(['route' => 'home', 'params' => []]);
        return $mock;
    }

    /**
     * Get view helpers needed by test.
     *
     * @param ContainerInterface  $container           Mock service container
     * @param SchemaOrg           $schemaOrgHelper     schema.org helper
     * @param RendererInterface   $renderer            View renderer
     * @param HelperPluginManager $helperPluginManager View helper plugin manager
     * @param ResolverInterface   $resolver            View resolver
     * @param Url                 $url                 Url view helper
     *
     * @return array
     */
    protected function getViewHelpers(
        ContainerInterface $container,
        SchemaOrg $schemaOrgHelper,
        RendererInterface $renderer,
        HelperPluginManager $helperPluginManager,
        ResolverInterface $resolver,
        Url $url
    ): array {
        $escapeHtml = new EscapeHtml(new Escaper());
        $serverUrlHelper = new ServerUrlHelper(false);

        $configManager = $container->get(\VuFind\Config\ConfigManagerInterface::class);
        $configHelper = new \VuFind\View\Helper\Root\Config($configManager, $this->createMock(LoginHelper::class));
        $configEntity = $configManager->getConfigArray('config');

        $translate = new \VuFind\View\Helper\Root\Translate();

        $transEsc = new \VuFind\View\Helper\Root\TransEsc($translate, $escapeHtml);
        $truncate = new \VuFind\View\Helper\Root\Truncate();

        $memory = $this->createMock(\VuFind\Search\Memory::class);
        $memory->method('getLastSearchId')->willReturn(-123);

        $pluginManager = new \VuFind\Search\Options\PluginManager(
            $container,
            [
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                'aliases' => [
                    'Solr' => \VuFind\Search\Solr\Options::class,
                ],
            ]
        );
        $searchOptions = new \VuFind\View\Helper\Root\SearchOptions($pluginManager);
        $recordLinker = new \VuFind\View\Helper\Root\RecordLinker(
            $this->getMockRecordRouter(),
            $memory,
            $this->createMock(RouteHelper::class),
            $pluginManager,
            $translate,
            $truncate,
            $escapeHtml
        );

        $templateRenderer = $this->getTemplateRenderer($helperPluginManager, renderer: $renderer);

        $context = new \VuFind\View\Helper\Root\Context($this->getPhpRenderer($helperPluginManager), $templateRenderer);

        $authManager = $this->createMock(\VuFind\Auth\Manager::class);
        $authManager->method('loginEnabled')->willReturn(true);
        $authManager->method('inPrivacyMode')->willReturn(false);
        $auth = new \VuFind\View\Helper\Root\Auth(
            $authManager,
            $this->createMock(\VuFind\Auth\ILSAuthenticator::class),
            $templateRenderer,
            $resolver,
            $context
        );

        $coverRouter = $this->createMock(\VuFind\Cover\Router::class);

        $highlight = new \VuFind\View\Helper\Root\Highlight();
        $addEllipsis = new \VuFind\View\Helper\Root\AddEllipsis();
        $escapeOrCleanHtml = $this->createMock(\VuFind\View\Helper\Root\EscapeOrCleanHtml::class);
        $record = new \VuFind\View\Helper\Root\Record(
            $this->createMock(TagsService::class),
            $coverRouter,
            $memory,
            $context,
            $templateRenderer,
            $resolver,
            $this->createMock(\VuFind\View\Helper\Root\SearchTabs::class),
            $transEsc,
            $highlight,
            $addEllipsis,
            $escapeOrCleanHtml,
            $truncate,
            $auth,
            new RouteHelper(fn () => $url),
            $serverUrlHelper,
            new GlobalsContainer(),
            $configEntity
        );

        $serviceManager = $this->createMock(\VuFind\Db\Service\PluginManager::class);
        $serviceManager->method('get')
            ->willReturnCallback(function (string $service) {
                return $this->createMock($service);
            });
        $record->setDbServiceManager($serviceManager);

        $escapeHtmlAttr = new EscapeHtmlAttr(new Escaper());

        return [
            'assetManager' => $this->getAssetManager($helperPluginManager),
            'auth' => $auth,
            'context' => $context,
            'config' => $configHelper,
            'escapeHtmlAttr' => $escapeHtmlAttr,
            'identifierLinker' => new \VuFind\View\Helper\Root\IdentifierLinker($templateRenderer),
            'htmlSafeJsonEncode' => new \VuFind\View\Helper\Root\HtmlSafeJsonEncode($helperPluginManager),
            'icon' => new \VuFind\View\Helper\Root\Icon(
                [],
                new \Laminas\Cache\Storage\Adapter\BlackHole(),
                $escapeHtmlAttr,
                $templateRenderer
            ),
            'openUrl' => new \VuFind\View\Helper\Root\OpenUrl(
                $context,
                [],
                $this->createMock(\VuFind\Resolver\Driver\PluginManager::class)
            ),
            'proxyUrl' => new \VuFind\View\Helper\Root\ProxyUrl(),
            'record' => $record,
            'recordLinker' => $recordLinker,
            'schemaOrg' => $schemaOrgHelper,
            'searchMemory' => $this->getSearchMemoryViewHelper($memory),
            'searchOptions' => $searchOptions,
            'searchTabs' => $this->createMock(\VuFind\View\Helper\Root\SearchTabs::class),
            'transEsc' => $transEsc,
            'translate' => $translate,
            'escapeHtml' => $escapeHtml,
            'url' => $url,
            'usertags' => new \VuFind\View\Helper\Root\UserTags(
                new \VuFind\Config\AccountCapabilities(
                    [],
                    fn () => $authManager
                )
            ),
        ];
    }

    /**
     * Get a record driver with fake data.
     *
     * @param array $overrides Fixture fields to override.
     *
     * @return AbstractBase
     */
    protected function getDriver($overrides = []): AbstractBase
    {
        $record = new class () extends \VuFind\RecordDriver\SolrDefault {
            /**
             * Override getBuildings to force a return value of zero so we can test this edge case value (even
             * though in the context of "building" it makes no sense).
             *
             * @return array
             */
            public function getBuildings()
            {
                return ['0'];
            }

            /**
             * Override getContainerTitle to force a return value of zero so we can test this edge case value (even
             * though in the context of "container title" it makes no sense).
             *
             * @return array
             */
            public function getContainerTitle()
            {
                return '0';
            }

            /**
             * Override getDeduplicatedAuthors to return test data.
             *
             * @param array $dataFields An array of extra data fields to retrieve (see
             * getAuthorDataFields)
             *
             * @return array
             */
            #[\PHPMD\Attribute\SuppressWarnings(\PHPMD\Rule\UnusedFormalParameter::class)]
            public function getDeduplicatedAuthors($dataFields = [])
            {
                return [
                    'primary' => ['Vico, Giambattista, 1668-1744.' => []],
                    'secondary' => ['Pandolfi, Claudia.' => []],
                ];
            }

            /**
             * Override getNewerTitles to return test data.
             *
             * @return array
             */
            public function getNewerTitles()
            {
                return ['New Title', 'Second New Title'];
            }

            /**
             * Magic method for undefined methods; use this to define some test methods that
             * otherwise would not exist.
             *
             * @param mixed $method Method being called
             * @param mixed $args   Method arguments
             *
             * @return mixed
             */
            public function __call($method, $args)
            {
                switch ($method) {
                    case 'getFullTitle':
                        return ['Standard Title'];
                    case 'getFullTitleAltScript':
                        return 'Alternative Title';
                    case 'getAltFullTitle':
                        return 'Other Alternative Title';
                    case 'getBuildingsAltScript':
                        return null;
                    case 'getNotExistingAltScript':
                        return 'Alternative Value';
                    case 'getSummary':
                        return null;
                    case 'getSummaryAltScript':
                        return 'Alternative Summary';
                    case 'getPublicationDetailsAltScript':
                        return [
                            new PublicationDetails('Alt Place', 'Alt Name', 'Alt Date'),
                        ];
                    case 'getNewerTitlesAltScript':
                        return ['Alt New Title', 'Second Alt New Title'];
                    case 'getFunctionWithParams':
                        return implode(' ', $args);
                }
            }
        };

        // Load record data from fixture file:
        $fixture = $this->getJsonFixture('misc/testbug2.json');
        $record->setRawData($overrides + $fixture['response']['docs'][0]);
        return $record;
    }

    /**
     * Build a formatter, including necessary mock view w/ helpers.
     *
     * @param array $additionalConfig Additional RecordDataFormatter config
     * @param array $additionalSpecs  Additional specs
     *
     * @return RecordDataFormatter
     */
    protected function getFormatter(array $additionalConfig = [], array $additionalSpecs = []): RecordDataFormatter
    {
        $container = new \VuFindTest\Container\MockContainer($this);
        $recordDataFormatterConfig = array_merge($additionalConfig, [
            'Defaults' => [
                'core' => ['Extra'],
            ],
            'Field_ConfiguredOptions' => [
                'separator' => ';',
            ],
            'Field_ConfiguredOverwriteOptions' => [
                'separator' => ';',
            ],
            'Field_Extra' => [
                'dataMethod' => 'getContainerTitle',
                'pos' => 6000,
                'enabled' => true,
            ],
            'Field_ContextSensitive' => [
                'enabled' => false,
                'overrideContext' => [
                    'core' => 'Core_ContextSensitive',
                ],
            ],
            'Core_ContextSensitive' => [
                'enabled' => true,
            ],
        ]);
        $schemaOrgHelper = new \VuFind\View\Helper\Root\SchemaOrg(
            new \Laminas\View\Helper\HtmlAttributes(new Escaper())
        );
        $specManager = $this->createMock(\VuFind\RecordDataFormatter\Specs\PluginManager::class);
        $specs = new DefaultRecordSpec($recordDataFormatterConfig, $schemaOrgHelper);
        foreach ($additionalSpecs as $context => $additionalContextSpec) {
            $contextSpec = $specs->getDefaults($context);
            $specs->setDefaults($context, array_merge($additionalContextSpec, $contextSpec));
        }
        $specManager->method('get')->with($this->isString())->willReturn($specs);
        $container->set(
            \VuFind\RecordDataFormatter\Specs\PluginManager::class,
            $specManager
        );
        $this->addConfigRelatedServicesToContainer($container);

        $match = new \Laminas\Router\RouteMatch([]);
        $match->setMatchedRouteName('foo');

        $url = new Url();
        $url->setRouter($this->createMock(\Laminas\Router\RouteStackInterface::class));
        $url->setRouteMatch($match);

        // Create resolver and view
        $resolver = new TemplatePathStack();
        $resolver->setPaths([
            $this->getPathForTheme('root'),
            $this->getPathForTheme('bootstrap5'),
        ]);

        $helperPluginManager = $this->getHelperPluginManager(container: $container);
        $view = new PhpRenderer();
        $view->setHelperPluginManager($helperPluginManager);
        $view->setResolver($resolver);
        $container->set(PhpRenderer::class, $view);
        $container->set('config', []);

        $helpers = $this->getViewHelpers($container, $schemaOrgHelper, $view, $helperPluginManager, $resolver, $url);

        foreach ($helpers as $helper) {
            if (method_exists($helper, 'setView')) {
                $helper->setView($view);
            }
        }

        $pluginManager = $view->getHelperPluginManager();
        $pluginManager->setAllowOverride(true);
        foreach ($helpers as $key => $value) {
            $pluginManager->setService($key, $value);
        }

        $formatter = new RecordDataFormatter(
            $specManager,
            $helpers['record'],
            $helpers['transEsc'],
            $helpers['escapeHtml'],
        );

        return $formatter;
    }

    /**
     * Find a result in the results array.
     *
     * @param string $needle   Result to look up.
     * @param array  $haystack Result set.
     *
     * @return mixed
     */
    protected function findResult(string $needle, array $haystack): mixed
    {
        foreach ($haystack as $current) {
            if ($current['label'] == $needle) {
                return $current;
            }
        }
        return null;
    }

    /**
     * Extract labels from a results array.
     *
     * @param array $results Results to process.
     *
     * @return array
     */
    protected function getLabels(array $results): array
    {
        $callback = function ($c) {
            return $c['label'];
        };
        return array_map($callback, $results);
    }

    /**
     * Data Provider for testFormatting().
     *
     * @return array
     */
    public static function getFormattingData(): array
    {
        return [
            [
                'getInvokedSpecs',
            ],
            [
                'getOldSpecs',
            ],
        ];
    }

    /**
     * Test formatting.
     *
     * @param string $function Function to test the formatting with.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('getFormattingData')]
    public function testFormatting(string $function): void
    {
        $spec = [];
        $spec['Building'] = [
            'dataMethod' => 'getBuildings', 'pos' => 0, 'context' => ['foo' => 1],
            'translationTextDomain' => 'prefix_',
        ];
        $spec['MultiTest'] = [
            'dataMethod' => 'getFormats',
            'renderType' => 'Multi',
            'pos' => 1000,
            'multiFunction' => function ($data) {
                return [
                    [
                        'label' => 'Multi Data',
                        'values' => $data,
                    ],
                    [
                        'label' => 'Multi Count',
                        'values' => count($data),
                    ],
                ];
            },
        ];
        $spec['MultiEmptyArrayTest'] = [
            'dataMethod' => true,
            'renderType' => 'Multi',
            'pos' => 2000,
            'multiFunction' => function () {
                return [];
            },
        ];
        $spec['MultiNullTest'] = [
            'dataMethod' => true,
            'renderType' => 'Multi',
            'pos' => 2000,
            'multiFunction' => function () {
                return null;
            },
        ];
        $spec['MultiNullInArrayWithZeroTest'] = [
            'dataMethod' => true,
            'renderType' => 'Multi',
            'pos' => 2000,
            'allowZero' => false,
            'multiFunction' => function () {
                return [
                    [
                        'label' => 'Null',
                        'values' => null,
                    ],
                    [
                        'label' => 'ZeroBlocked',
                        'values' => 0,
                    ],
                ];
            },
        ];
        $spec['MultiNullInArrayWithZeroAllowedTest'] = [
            'dataMethod' => true,
            'renderType' => 'Multi',
            'pos' => 2000,
            'allowZero' => true,
            'multiFunction' => function () {
                return [
                    [
                        'label' => 'Null',
                        'values' => null,
                    ],
                    [
                        'label' => 'ZeroAllowed',
                        'values' => 0,
                    ],
                ];
            },
        ];
        $spec['MultiWithSortPos'] = [
            'dataMethod' => true,
            'renderType' => 'Multi',
            'pos' => 0,
            'multiFunction' => function () {
                return [
                    [
                        'label' => 'f',
                        'values' => 'f',
                        'options' => ['pos' => 3000],
                    ],
                    [
                        'label' => 'e',
                        'values' => 'e',
                        'options' => ['pos' => 3000],
                    ],
                    [
                        'label' => 'd',
                        'values' => 'd',
                        'options' => ['pos' => 3000, 'multiPos' => 0],
                    ],
                    [
                        'label' => 'b',
                        'values' => 'b',
                        'options' => ['pos' => 3000, 'multiPos' => 10],
                    ],
                    [
                        'label' => 'a',
                        'values' => 'a',
                        'options' => ['pos' => 3000, 'multiPos' => 10],
                    ],
                    [
                        'label' => 'c',
                        'values' => 'c',
                        'options' => ['pos' => 2999],
                    ],
                ];
            },
        ];
        $spec['CombineAlt'] = [
            'dataMethod' => 'getFullTitle',
            'renderType' => 'CombineAlt',
            'pos' => 4000,
        ];
        $spec['CombineAltPrioritizeAlt'] = [
            'dataMethod' => 'getFullTitle',
            'renderType' => 'CombineAlt',
            'pos' => 4001,
            'prioritizeAlt' => true,
        ];
        $spec['CombineAltDataMethod'] = [
            'dataMethod' => 'getFullTitle',
            'renderType' => 'CombineAlt',
            'pos' => 4002,
            'altDataMethod' => 'getAltFullTitle',
        ];
        $spec['CombineAltNoAltFunction'] = [
            'dataMethod' => 'getFormats',
            'renderType' => 'CombineAlt',
            'pos' => 4003,
        ];
        $spec['CombineAltNoAltValue'] = [
            'dataMethod' => 'getBuildings',
            'renderType' => 'CombineAlt',
            'pos' => 4004,
        ];
        $spec['CombineAltNoStdFunction'] = [
            'dataMethod' => 'getNotExisting',
            'renderType' => 'CombineAlt',
            'pos' => 4005,
        ];
        $spec['CombineAltNoStdValue'] = [
            'dataMethod' => 'getSummary',
            'renderType' => 'CombineAlt',
            'pos' => 4006,
        ];
        $spec['CombineAltArray'] = [
            'dataMethod' => 'getNewerTitles',
            'renderType' => 'CombineAlt',
            'pos' => 4007,
        ];
        $spec['CombineAltRenderTemplate'] = [
            'dataMethod' => 'getPublicationDetails',
            'renderType' => 'CombineAlt',
            'combineAltRenderType' => 'RecordDriverTemplate',
            'template' => 'data-publicationDetails.phtml',
            'pos' => 4008,
        ];
        $spec['EnabledField'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'enabled' => true,
            'pos' => 5000,
        ];
        $spec['DisabledField'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'enabled' => false,
            'pos' => 5001,
        ];
        $spec['FunctionWithParams'] = [
            'dataMethod' => 'getFunctionWithParams',
            'renderType' => 'Simple',
            'dataMethodParams' => ['test', 'test2'],
            'pos' => 5002,
        ];
        $spec['ConfiguredOptions'] = [
            'dataMethod' => 'getNewerTitles',
            'renderType' => 'Simple',
            'pos' => 6003,
        ];
        $spec['ConfiguredOverwriteOptions'] = [
            'dataMethod' => 'getNewerTitles',
            'renderType' => 'Simple',
            'separator' => '/',
            'pos' => 6004,
        ];
        $spec['ContextSensitive'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'pos' => 7000,
        ];

        $driver = $this->getDriver();
        $formatter = $this->getFormatter([], ['core' => $spec]);
        $spec = $formatter->getDefaults('core');

        $expected = [
            'Building' => 'prefix_0',
            'Published in' => '0',
            'New Title' => 'New TitleSecond New Title',
            'Main Author' => 'Vico, Giambattista, 1668-1744.',
            'Other Authors' => 'Pandolfi, Claudia.',
            'Format' => 'Book',
            'Language' => 'ItalianLatin',
            'Published' => 'Centro di Studi Vichiani, 1992',
            'Edition' => 'Fictional edition.',
            'Series' => 'Vico, Giambattista, 1668-1744. Works. 1982 ;',
            'Multi Data' => 'Book',
            'Multi Count' => 1,
            'Subjects' => 'Naples (Kingdom) History Spanish rule, 1442-1707 Sources',
            'Online Access' => 'http://fictional.com/sample/url',
            // Double slash at the end comes from inline javascript
            'Tags' => 'Add Tag No Tags, Be the first to tag this record! //',
            'ZeroAllowed' => 0,
            'c' => 'c',
            'd' => 'd',
            'a' => 'a',
            'b' => 'b',
            'f' => 'f',
            'e' => 'e',
            'CombineAlt' => 'Standard Title Alternative Title',
            'CombineAltPrioritizeAlt' => 'Alternative Title Standard Title',
            'CombineAltDataMethod' => 'Standard Title Other Alternative Title',
            'CombineAltNoAltFunction' => 'Book',
            'CombineAltNoAltValue' => '0',
            'CombineAltNoStdFunction' => 'Alternative Value',
            'CombineAltNoStdValue' => 'Alternative Summary',
            'CombineAltArray' => 'New TitleSecond New Title Alt New TitleSecond Alt New Title',
            'CombineAltRenderTemplate' => 'Centro di Studi Vichiani, 1992 Alt Place Alt Name Alt Date',
            'EnabledField' => '0',
            'FunctionWithParams' => 'test test2',
            'Extra' => '0',
            'ConfiguredOptions' => 'New Title;Second New Title',
            'ConfiguredOverwriteOptions' => 'New Title;Second New Title',
            'ContextSensitive' => '0',
        ];

        // Call the method specified by the data provider
        $results = $this->$function($driver, $spec);
        // Check for expected array keys
        $this->assertEquals(array_keys($expected), $this->getLabels($results));

        // Check for expected text (with markup stripped)
        foreach ($expected as $key => $value) {
            $this->assertEquals(
                $value,
                trim(
                    preg_replace(
                        '/\s+/',
                        ' ',
                        strip_tags($this->findResult($key, $results)['value'])
                    )
                )
            );
        }
        // Check for exact markup in representative example:
        $this->assertEquals(
            '<span property="availableLanguage" typeof="Language"><span property="name">Italian</span></span><br>'
            . '<span property="availableLanguage" typeof="Language"><span property="name">Latin</span></span>',
            $this->findResult('Language', $results)['value']
        );

        // Check for context in Building:
        $this->assertEquals(
            ['foo' => 1],
            $this->findResult('Building', $results)['context']
        );
    }

    /**
     * Data Provider for testFormattingWithGlobalOptions().
     *
     * @return array
     */
    public static function getFormattingDataWithGlobalOptions(): array
    {
        return [
            [
                'getInvokedSpecsWithGlobalOptions',
            ],
            [
                'getOldSpecsWithGlobalOptions',
            ],
        ];
    }

    /**
     * Get global options for testFormattingWithGlobalOptions.
     *
     * @return array
     */
    public function getGlobalTestConfig(): array
    {
        return [
            'Global' => [
                'enabled' => false,
                'separator' => '-',
            ],
            'Field_EnabledFieldByConfig' => [
                'enabled' => true,
            ],
            'Field_DisabledFieldByConfig' => [
                'enabled' => false,
            ],
            'Field_SeparatorByConfig' => [
                'separator' => ';',
                'enabled' => true,
            ],
        ];
    }

    /**
     * Test formatting with global options.
     *
     * @param string $function Function to test the formatting with.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('getFormattingDataWithGlobalOptions')]
    public function testFormattingWithGlobalOptions(string $function): void
    {
        $spec = [];
        $spec['NormalField'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'pos' => 1000,
        ];
        $spec['EnabledField'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'enabled' => true,
            'pos' => 1001,
        ];
        $spec['DisabledField'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'enabled' => false,
            'pos' => 1002,
        ];
        $spec['EnabledFieldByConfig'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'pos' => 1003,
        ];
        $spec['DisabledFieldByConfig'] = [
            'dataMethod' => 'getContainerTitle',
            'renderType' => 'Simple',
            'enabled' => true,
            'pos' => 1004,
        ];
        $spec['SeparatorGlobal'] = [
            'dataMethod' => 'getNewerTitles',
            'renderType' => 'Simple',
            'enabled' => true,
            'pos' => 2000,
        ];
        $spec['SeparatorFactory'] = [
            'dataMethod' => 'getNewerTitles',
            'renderType' => 'Simple',
            'separator' => '/',
            'enabled' => true,
            'pos' => 2001,
        ];
        $spec['SeparatorByConfig'] = [
            'dataMethod' => 'getNewerTitles',
            'renderType' => 'Simple',
            'separator' => '/',
            'enabled' => true,
            'pos' => 2002,
        ];

        $driver = $this->getDriver();
        $formatter = $this->getFormatter($this->getGlobalTestConfig(), ['core' => $spec]);
        $spec = $formatter->getDefaults('core');

        $expected = [
            'EnabledField' => '0',
            'EnabledFieldByConfig' => '0',
            'SeparatorGlobal' => 'New Title-Second New Title',
            'SeparatorFactory' => 'New Title/Second New Title',
            'SeparatorByConfig' => 'New Title;Second New Title',
            'Extra' => '0',
        ];

        // Call the method specified by the data provider
        $results = $this->$function($driver, $spec);
        // Check for expected array keys
        $this->assertEquals(array_keys($expected), $this->getLabels($results));

        // Check for expected text (with markup stripped)
        foreach ($expected as $key => $value) {
            $this->assertEquals(
                $value,
                trim(
                    preg_replace(
                        '/\s+/',
                        ' ',
                        strip_tags($this->findResult($key, $results)['value'])
                    )
                )
            );
        }
    }

    /**
     * Invokes a RecordDataFormatter with a driver and returns getData results.
     *
     * @param AbstractBase $driver        Driver to invoke with.
     * @param array        $spec          Specifications to test with.
     * @param array        $globalOptions Optional global options.
     *
     * @return array Results from RecordDataFormatter::getData
     */
    protected function getInvokedSpecs(AbstractBase $driver, array $spec, array $globalOptions = []): array
    {
        $formatter = ($this->getFormatter($globalOptions))($driver);
        return $formatter->getData($spec);
    }

    /**
     * Calls RecordDataFormatter::getData with a driver as parameter and returns the results.
     *
     * @param AbstractBase $driver        Driver to call with.
     * @param array        $spec          Specifications to test with.
     * @param array        $globalOptions Optional global options.
     *
     * @return array Results from RecordDataFormatter::getData
     */
    protected function getOldSpecs(AbstractBase $driver, array $spec, array $globalOptions = []): array
    {
        $formatter = $this->getFormatter($globalOptions);
        return $formatter->getData($driver, $spec);
    }

    /**
     * Invokes a RecordDataFormatter with global options and with a driver and returns getData results.
     *
     * @param AbstractBase $driver Driver to invoke with.
     * @param array        $spec   Specifications to test with.
     *
     * @return array Results from RecordDataFormatter::getData
     */
    protected function getInvokedSpecsWithGlobalOptions(AbstractBase $driver, array $spec): array
    {
        return $this->getInvokedSpecs($driver, $spec, $this->getGlobalTestConfig());
    }

    /**
     * Calls RecordDataFormatter::getData with global options with a driver as parameter and returns the results.
     *
     * @param AbstractBase $driver Driver to call with.
     * @param array        $spec   Specifications to test with.
     *
     * @return array Results from RecordDataFormatter::getData
     */
    protected function getOldSpecsWithGlobalOptions(AbstractBase $driver, array $spec): array
    {
        return $this->getOldSpecs($driver, $spec, $this->getGlobalTestConfig());
    }
}
