<?php

/**
 * A utility class for normalization of the character case of settings.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2026.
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
 * @package  Config
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */

namespace VuFind\Config;

use VuFind\ServiceManager\Factory\Autowire;

use function is_array;
use function is_string;

/**
 * A utility class for normalization of the character case in settings.
 *
 * @category VuFind
 * @package  Config
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
class ConfigSettingCaseChecker
{
    /**
     * Mappings for case normalization of config.ini.
     *
     * Top-level keys are:
     *
     *   'settings'  An array of section filters as keys containing setting filters and their rules.
     *   'sections'  An array of section filters as keys containing rules for updating them.
     *
     * Each filter can be a name, '*' for all or a regex surrounded by slashes.
     *
     * The following rules are available:
     *   string pluginManager         Plugin manager class
     *   string pluginManagerSection  Plugin manager configuration section to use for getting aliases
     *   array  special               Any special cases (currently supported: 'BackendRegistry')
     *   array  valueMap              Additional mappings not included in plugin manager configuration (lowercase key
     *                                to value in correct case)
     *   string delimiter             Delimiter character if the setting is a multi-valued string
     *   string split                 Character to use for splitting a setting into the plugin name and any parameters
     *   int    index                 Array index to process with split settings
     *   bool   key                   Process the key of multivalued setting instead of value?
     */
    protected array $configSettingCaseMap = [
        'settings' => [
            'Authentication' => [
                'method' => [
                    [
                        'pluginManager' => \VuFind\Auth\PluginManager::class,
                        'pluginManagerSection' => 'auth',
                        'valueMap' => [
                            // Legacy 1.x mappings:
                            'db' => 'Database',
                            'sip' => 'SIP2',
                        ],
                    ],
                ],
            ],
            'Captcha' => [
                'types' => [
                    [
                        'pluginManager' => \VuFind\Captcha\PluginManager::class,
                        'pluginManagerSection' => 'captcha',
                    ],
                ],
            ],
            'Catalog' => [
                'driver' => [
                    [
                        'pluginManager' => \VuFind\ILS\Driver\PluginManager::class,
                        'pluginManagerSection' => 'ils_driver',
                    ],
                ],
            ],
            'ChoiceAuth' => [
                'choice_order' => [
                    [
                        'pluginManager' => \VuFind\Auth\PluginManager::class,
                        'pluginManagerSection' => 'auth',
                        'valueMap' => [
                            // Legacy 1.x mappings:
                            'db' => 'Database',
                            'sip' => 'SIP2',
                        ],
                    ],
                ],
            ],
            'Content' => [
                'authorNotes' => [
                    [
                        'delimiter' => ',',
                        'split' => ':',
                        'pluginManager' => \VuFind\Content\PluginManager::class,
                        'pluginManagerSection' => 'content_authornotes',
                        'valueMap' => [
                            'demo' => 'Demo',
                            'syndetics' => 'Syndetics',
                            'syndeticsplus' => 'Syndetics',
                        ],
                    ],
                ],
                'coverimages' => [
                    [
                        'delimiter' => ',',
                        'split' => ':',
                        'pluginManager' => \VuFind\Content\Covers\PluginManager::class,
                        'pluginManagerSection' => 'content_covers',
                    ],
                ],
                'excerpts' => [
                    [
                        'delimiter' => ',',
                        'split' => ':',
                        'pluginManager' => \VuFind\Content\Excerpts\PluginManager::class,
                        'pluginManagerSection' => 'content_excerpts',
                        'valueMap' => [
                            'syndeticsplus' => 'Syndetics',
                        ],
                    ],
                ],
                'previews' => [
                    [
                        'delimiter' => ',',
                        'split' => ':',
                        'valueMap' => [
                            'google' => 'Google',
                            'openlibrary' => 'OpenLibrary',
                            'hathitrust' => 'HathiTrust',
                        ],
                    ],
                ],
                'reviews' => [
                    [
                        'delimiter' => ',',
                        'split' => ':',
                        'pluginManager' => \VuFind\Content\Reviews\PluginManager::class,
                        'pluginManagerSection' => 'content_reviews',
                        'valueMap' => [
                            'syndeticsplus' => 'Syndetics',
                        ],
                    ],
                ],
                'summaries' => [
                    [
                        'delimiter' => ',',
                        'split' => ':',
                        'pluginManager' => \VuFind\Content\Summaries\PluginManager::class,
                        'pluginManagerSection' => 'content_summaries',
                        'valueMap' => [
                            'syndeticsplus' => 'Syndetics',
                        ],
                    ],
                ],
                'toc' => [
                    [
                        'delimiter' => ',',
                        'split' => ':',
                        'pluginManager' => \VuFind\Content\TOC\PluginManager::class,
                        'pluginManagerSection' => 'content_toc',
                        'valueMap' => [
                            'syndeticsplus' => 'Syndetics',
                        ],
                    ],
                ],
            ],
            'IdentifierLinks' => [
                'resolver' => [
                    [
                        'pluginManager' => \VuFind\IdentifierLinker\PluginManager::class,
                        'pluginManagerSection' => 'identifierlinker',
                    ],
                ],
            ],
            'Mail' => [
                'url_shortener' => [
                    [
                        'pluginManager' => \VuFind\UrlShortener\PluginManager::class,
                        'pluginManagerSection' => 'urlshortener',
                    ],
                ],
            ],
            'MultiAuth' => [
                'method_order' => [
                    [
                        'pluginManager' => \VuFind\Auth\PluginManager::class,
                        'pluginManagerSection' => 'auth',
                        'valueMap' => [
                            // Legacy 1.x mappings:
                            'db' => 'Database',
                            'sip' => 'SIP2',
                        ],
                    ],
                ],
            ],
            'OpenURL' => [
                'resolver' => [
                    [
                        'pluginManager' => \VuFind\Resolver\Driver\PluginManager::class,
                        'pluginManagerSection' => 'resolver_driver',
                        'valueMap' => [
                            'threesixtylink' => '360link',
                            'generic' => 'generic',
                            'other' => 'other',
                        ],
                    ],
                ],
            ],
            'Record' => [
                'related' => [
                    [
                        'pluginManager' => \VuFind\Related\PluginManager::class,
                        'pluginManagerSection' => 'related',
                    ],
                ],
            ],
            'Session' => [
                'type' => [
                    [
                        'pluginManager' => \VuFind\Session\PluginManager::class,
                        'pluginManagerSection' => 'session',
                        'valueMap' => [
                            // Legacy mappings:
                            'filesession' => 'File',
                            'memcachesession' => 'Memcache',
                            'mysqlsession' => 'Database',
                        ],
                    ],
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of content block settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $contentBlockSettingCaseMap = [
        'settings' => [
            'HomePage' => [
                'content' => [
                    [
                        'split' => ':',
                        'pluginManager' => \VuFind\ContentBlock\PluginManager::class,
                        'pluginManagerSection' => 'contentblock',
                    ],
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of record tabs settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $recordTabsSettingCaseMap = [
        'settings' => [
            '*' => [
                'tabs' => [
                    [
                        'pluginManager' => \VuFind\RecordTab\PluginManager::class,
                        'pluginManagerSection' => 'recordtab',
                        'valueMap' => [
                            // Legacy mapping:
                            'similaritemscarousel' => 'Channels',
                        ],
                    ],
                ],
                'defaultTab' => [
                    [
                        'pluginManager' => \VuFind\RecordTab\PluginManager::class,
                        'pluginManagerSection' => 'recordtab',
                        'valueMap' => [
                            // Legacy mapping:
                            'similaritemscarousel' => 'Channels',
                        ],
                    ],
                ],
                'backgroundLoadedTabs' => [
                    [
                        'pluginManager' => \VuFind\RecordTab\PluginManager::class,
                        'pluginManagerSection' => 'recordtab',
                        'valueMap' => [
                            // Legacy mapping:
                            'similaritemscarousel' => 'Channels',
                        ],
                    ],
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of hierarchy settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $hierarchySettingCaseMap = [
        'settings' => [
            'HierarchyTree' => [
                'treeSource' => [
                    [
                        'pluginManager' => \VuFind\Hierarchy\TreeDataSource\PluginManager::class,
                        'pluginManagerSection' => 'hierarchy_treedatasource',
                    ],
                ],
                'treeRenderer' => [
                    [
                        'pluginManager' => \VuFind\Hierarchy\TreeRenderer\PluginManager::class,
                        'pluginManagerSection' => 'hierarchy_treerenderer',
                        'valueMap' => [
                            // Legacy mapping:
                            'jstree' => 'HTMLTree',
                        ],
                    ],
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of search settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $searchSettingCaseMap = [
        'settings' => [
            'General' => [
                'default_bottom_recommend' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
                'default_noresults_recommend' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
                'default_side_recommend' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
                'default_top_recommend' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
            ],
            'BottomRecommendations' => [
                '*' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
            ],
            'NoResultsRecommendations' => [
                '*' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
            ],
            'SideRecommendations' => [
                '*' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
            ],
            'TopRecommendations' => [
                '*' => [
                    [
                        'pluginManager' => \VuFind\Recommend\PluginManager::class,
                        'pluginManagerSection' => 'recommend',
                        'split' => ':',
                    ],
                ],
            ],
            'Autocomplete' => [
                'default_handler' => [
                    [
                        'pluginManager' => \VuFind\Autocomplete\PluginManager::class,
                        'pluginManagerSection' => 'autocomplete',
                        'valueMap' => [
                            // Legacy mappings:
                            'noautocomplete' => 'None',
                            'oclcidentitiesautocomplete' => 'None',
                            'solrautocomplete' => 'None',
                            'solrauthautocomplete' => 'None',
                            'solrcnautocomplete' => 'None',
                            'aolrreservesautocomplete' => 'None',
                            'tagautocomplete' => 'None',
                        ],
                    ],
                ],
            ],
            'Autocomplete_Types' => [
                '*' => [
                    [
                        'pluginManager' => \VuFind\Autocomplete\PluginManager::class,
                        'pluginManagerSection' => 'autocomplete',
                        'split' => ':',
                        'valueMap' => [
                            // Legacy mappings:
                            'noautocomplete' => 'None',
                            'oclcidentitiesautocomplete' => 'None',
                            'solrautocomplete' => 'None',
                            'solrauthautocomplete' => 'None',
                            'solrcnautocomplete' => 'None',
                            'aolrreservesautocomplete' => 'None',
                            'tagautocomplete' => 'None',
                        ],
                    ],
                ],
            ],
            'Record' => [
                'related' => [
                    [
                        'pluginManager' => \VuFind\Related\PluginManager::class,
                        'pluginManagerSection' => 'related',
                    ],
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of sitemap settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $sitemapSettingCaseMap = [
        'settings' => [
            'Sitemap' => [
                'plugins' => [
                    [
                        'pluginManager' => \VuFind\Sitemap\PluginManager::class,
                        'pluginManagerSection' => 'sitemap',
                    ],
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of permission settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $permissionSettingCaseMap = [
        'settings' => [
            '*' => [
                '*' => [
                    [
                        'pluginManager' => \VuFind\Role\PermissionProvider\PluginManager::class,
                        'pluginManagerSection' => 'role_permissionprovider',
                        'key' => true,
                    ],
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of channels settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $channelsSettingCaseMap = [
        'settings' => [
            'General' => [
                'default_home_source' => [
                    [
                        'pluginManager' => \VuFind\Search\BackendRegistry::class,
                        'pluginManagerSection' => 'search_backend',
                        // A special flag indicating that the plugin manager needs to be created via the BackendManager:
                        'special' => ['BackendRegistry'],
                    ],
                ],
            ],
            '/^source\./' => [
                'home' => [
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => ':',
                    ],
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => '.',
                        'index' => 1,
                    ],
                ],
                'record' => [
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => ':',
                    ],
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => '.',
                        'index' => 1,
                    ],
                ],
                'recordTab' => [
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => ':',
                    ],
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => '.',
                        'index' => 1,
                    ],
                ],
                'search' => [
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => ':',
                    ],
                    [
                        'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                        'pluginManagerSection' => 'channelprovider',
                        'split' => '.',
                        'index' => 1,
                    ],
                ],
            ],
        ],
        'sections' => [
            '/^source\./' => [
                [
                    'pluginManager' => \VuFind\Search\BackendRegistry::class,
                    'pluginManagerSection' => 'search_backend',
                    // A special flag indicating that the plugin manager needs to be created via the BackendManager:
                    'special' => ['BackendRegistry'],
                    'split' => '.',
                    'index' => 1,
                ],
            ],
            '/^provider\./' => [
                [
                    'pluginManager' => \VuFind\ChannelProvider\PluginManager::class,
                    'pluginManagerSection' => 'channelprovider',
                    'split' => '.',
                    'index' => 1,
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of metadata settings.
     *
     * Structure follows $configSettingCaseMap above.
     */
    protected array $metadataSettingCaseMap = [
        'settings' => [
            'Vocabularies' => [
                '*' => [
                    [
                        'pluginManager' => \VuFind\MetadataVocabulary\PluginManager::class,
                        'pluginManagerSection' => 'metadatavocabulary',
                    ],
                ],
            ],
        ],
    ];

    /**
     * Constructor.
     *
     * @param array $appConfig Application configuration
     */
    public function __construct(
        #[Autowire(service: 'Config')]
        protected array $appConfig,
    ) {
    }

    /**
     * Get mappings for all configuration files.
     */
    public function getMappings(): array
    {
        return [
            'Blender' => $this->searchSettingCaseMap,
            'Blender2' => $this->searchSettingCaseMap,
            'channels' => $this->channelsSettingCaseMap,
            'combined' => $this->contentBlockSettingCaseMap,
            'config' => $this->configSettingCaseMap,
            'EDS' => $this->contentBlockSettingCaseMap + $this->searchSettingCaseMap,
            'EPF' => $this->contentBlockSettingCaseMap + $this->searchSettingCaseMap,
            'HierarchyDefault' => $this->hierarchySettingCaseMap,
            'HierarchyFlat' => $this->hierarchySettingCaseMap,
            'metadata' => $this->metadataSettingCaseMap,
            'permissions' => $this->permissionSettingCaseMap,
            'RecordTabs' => $this->recordTabsSettingCaseMap,
            'reserves' => $this->searchSettingCaseMap,
            'Search2' => $this->contentBlockSettingCaseMap + $this->searchSettingCaseMap,
            'searches' => $this->contentBlockSettingCaseMap + $this->searchSettingCaseMap,
            'sitemap' => $this->sitemapSettingCaseMap,
            'Summon' => $this->contentBlockSettingCaseMap + $this->searchSettingCaseMap,
            'website' => $this->searchSettingCaseMap,
        ];
    }

    /**
     * Update the case of config.ini settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeConfigSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->configSettingCaseMap);
    }

    /**
     * Update the case of search settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeSearchSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->searchSettingCaseMap);
    }

    /**
     * Update the case of content block settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeContentBlockSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->contentBlockSettingCaseMap);
    }

    /**
     * Update the case of record tabs settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeRecordTabsSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->recordTabsSettingCaseMap);
    }

    /**
     * Update the case of hierarchy settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeHierarchySettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->hierarchySettingCaseMap);
    }

    /**
     * Update the case of permission settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizePermissionSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->permissionSettingCaseMap);
    }

    /**
     * Update the case of sitemap settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeSitemapSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->sitemapSettingCaseMap);
    }

    /**
     * Update the case of channels settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeChannelsSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->channelsSettingCaseMap);
    }

    /**
     * Update the case of metadata settings.
     *
     * @param array $config Configuration
     *
     * @return array Modified configuration
     */
    public function normalizeMetadataSettingCase(array $config): array
    {
        return $this->normalizeSettingCase($config, $this->metadataSettingCaseMap);
    }

    /**
     * Update the case of settings according to the provided map.
     *
     * @param array $config     Configuration
     * @param array $settingMap Setting mappings from lowercase to correct case
     *
     * @return array Modified configuration
     */
    public function normalizeSettingCase(array $config, array $settingMap): array
    {
        // Process settings in sections:
        foreach ($settingMap['settings'] ?? [] as $sectionFilter => $entries) {
            foreach ($entries as $settingFilter => $rules) {
                foreach ($rules as $rule) {
                    $valueMap = $this->getValueMap($rule);
                    $delimiter = $rule['delimiter'] ?? null;
                    $split = $rule['split'] ?? null;
                    $index = $rule['index'] ?? null;
                    $processKeys = $rule['key'] ?? false;

                    foreach (array_keys($config) as $sectionName) {
                        if (!$this->nameMatchesFilter($sectionName, $sectionFilter)) {
                            // The current section is out of scope; skip it.
                            continue;
                        }
                        foreach (array_keys($config[$sectionName]) as $settingName) {
                            if (!$this->nameMatchesFilter($settingName, $settingFilter)) {
                                // The current setting is out of scope; skip it.
                                continue;
                            }
                            if ($processKeys) {
                                $newSettingName = $this->processValue($settingName, $valueMap, $split, $index);
                                if ($newSettingName !== $settingName) {
                                    $config[$sectionName][$newSettingName] = $config[$sectionName][$settingName];
                                    unset($config[$sectionName][$settingName]);
                                }
                            } elseif (is_array($config[$sectionName][$settingName])) {
                                $newValues = [];
                                foreach ($config[$sectionName][$settingName] as $settingKey => $settingValue) {
                                    $settingValue = $this->processValue($settingValue, $valueMap, $split, $index);
                                    $newValues[$settingKey] = $settingValue;
                                }
                                $config[$sectionName][$settingName] = $newValues;
                            } elseif ($delimiter) {
                                $newValues = [];
                                foreach (explode($delimiter, $config[$sectionName][$settingName]) as $oldValue) {
                                    $newValues[] = $this->processValue($oldValue, $valueMap, $split, $index);
                                }
                                $config[$sectionName][$settingName] = implode($delimiter, $newValues);
                            } else {
                                $config[$sectionName][$settingName] = $this->processValue(
                                    $config[$sectionName][$settingName],
                                    $valueMap,
                                    $split,
                                    $index
                                );
                            }
                        }
                    }
                }
            }
        }

        // Process section name changes:
        foreach ($settingMap['sections'] ?? [] as $sectionFilter => $rules) {
            foreach ($rules as $rule) {
                $valueMap = $this->getValueMap($rule);
                $split = $rule['split'] ?? null;
                $index = $rule['index'] ?? null;

                foreach (array_keys($config) as $sectionName) {
                    if (!$this->nameMatchesFilter($sectionName, $sectionFilter)) {
                        // The current section is out of scope; skip it.
                        continue;
                    }

                    $newSectionName = $this->processValue($sectionName, $valueMap, $split, $index);
                    if ($newSectionName !== $sectionName) {
                        $config[$newSectionName] = $config[$sectionName];
                        unset($config[$sectionName]);
                    }
                }
            }
        }

        return $config;
    }

    /**
     * Get a value map for a rule.
     *
     * @param array $rule Rule
     */
    protected function getValueMap(array $rule): array
    {
        $valueMap = $rule['valueMap'] ?? [];
        if ($pmSection = $rule['pluginManagerSection'] ?? null) {
            // Add lowercase variants of service names to value map:
            $aliases = array_keys($this->appConfig['vufind']['plugin_managers'][$pmSection]['aliases'] ?? []);
            $factories = array_keys($this->appConfig['vufind']['plugin_managers'][$pmSection]['factories'] ?? []);
            $valueMap += array_combine(array_map('strtolower', $aliases), $aliases)
                + array_combine(array_map('strtolower', $factories), $factories);
        }
        return $valueMap;
    }

    /**
     * Does the section or setting name match the filter?
     *
     * @param string $name   Section or setting name
     * @param string $filter Filter
     */
    protected function nameMatchesFilter(string $name, string $filter): bool
    {
        if ('*' === $filter || $name === $filter) {
            return true;
        }
        if (str_starts_with($filter, '/') && str_ends_with($filter, '/')) {
            return (bool)preg_match($filter, $name);
        }
        return false;
    }

    /**
     * Process a single value.
     *
     * @param mixed   $value    Value
     * @param array   $valueMap Value map
     * @param ?String $split    Character to split the value on, or null for no splitting
     * @param ?int    $index    Index to process with split value, or null for 0
     */
    protected function processValue(mixed $value, array $valueMap, ?string $split, ?int $index): mixed
    {
        if (!is_string($value)) {
            return $value;
        }
        $index ??= 0;
        $parts = $split ? explode($split, $value) : [$value];
        if (!isset($parts[$index])) {
            return $value;
        }
        $parts[$index] = $valueMap[strtolower(trim($parts[$index]))] ?? $parts[$index];
        return $split ? implode($split, $parts) : $parts[$index];
    }
}
