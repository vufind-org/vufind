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
     * Main key is configuration section to process, or * for all.
     * Second level is the setting to process.
     * For a setting the following rules are available:
     *   string pluginManager         Plugin manager class
     *   string pluginManagerSection  Plugin manager configuration section to use for getting aliases
     *   array  valueMap              Additional mappings not included in plugin manager configuration (lowercase key
     *                                to value in correct case)
     *   string delimiter             Delimiter character if the setting is a multi-valued string
     *   string split                 Character to use for splitting a setting into the plugin name and any parameters
     *   bool   key                   Process the key of multivalued setting instead of value?
     *
     * @var array
     */
    protected array $configSettingCaseMap = [
        'Authentication' => [
            'method' => [
                'pluginManager' => \VuFind\Auth\PluginManager::class,
                'pluginManagerSection' => 'auth',
                'valueMap' => [
                    // Legacy 1.x mappings:
                    'db' => 'Database',
                    'sip' => 'SIP2',
                ],
            ],
        ],
        'Captcha' => [
            'types' => [
                'pluginManager' => \VuFind\Captcha\PluginManager::class,
                'pluginManagerSection' => 'captcha',
            ],
        ],
        'Catalog' => [
            'driver' => [
                'pluginManager' => \VuFind\ILS\Driver\PluginManager::class,
                'pluginManagerSection' => 'ils_driver',
            ],
        ],
        'Content' => [
            'authorNotes' => [
                'pluginManager' => \VuFind\Content\PluginManager::class,
                'pluginManagerSection' => 'content_authornotes',
                'delimiter' => ',',
                'split' => ':',
                'valueMap' => [
                    'demo' => 'Demo',
                    'syndetics' => 'Syndetics',
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
            'coverimages' => [
                'delimiter' => ',',
                'split' => ':',
                'pluginManager' => \VuFind\Content\Covers\PluginManager::class,
                'pluginManagerSection' => 'content_covers',
            ],
            'excerpts' => [
                'delimiter' => ',',
                'split' => ':',
                'pluginManagerSection' => 'content_excerpts',
                'valueMap' => [
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
            'previews' => [
                'delimiter' => ',',
                'split' => ':',
                'valueMap' => [
                    'google' => 'Google',
                    'openlibrary' => 'OpenLibrary',
                    'hathitrust' => 'HathiTrust',
                ],
            ],
            'reviews' => [
                'delimiter' => ',',
                'split' => ':',
                'pluginManager' => \VuFind\Content\Reviews\PluginManager::class,
                'pluginManagerSection' => 'content_reviews',
                'valueMap' => [
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
            'summaries' => [
                'delimiter' => ',',
                'split' => ':',
                'pluginManager' => \VuFind\Content\Summaries\PluginManager::class,
                'pluginManagerSection' => 'content_summaries',
                'valueMap' => [
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
            'toc' => [
                'delimiter' => ',',
                'split' => ':',
                'pluginManager' => \VuFind\Content\TOC\PluginManager::class,
                'pluginManagerSection' => 'content_toc',
                'valueMap' => [
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
        ],
        'IdentifierLinks' => [
            'resolver' => [
                'pluginManager' => \VuFind\IdentifierLinker\PluginManager::class,
                'pluginManagerSection' => 'identifierlinker',
            ],
        ],
        'Mail' => [
            'url_shortener' => [
                'pluginManager' => \VuFind\UrlShortener\PluginManager::class,
                'pluginManagerSection' => 'urlshortener',
            ],
        ],
        'OpenURL' => [
            'resolver' => [
                'pluginManager' => \VuFind\Resolver\Driver\PluginManager::class,
                'pluginManagerSection' => 'resolver_driver',
                'valueMap' => [
                    'threesixtylink' => '360link',
                    'generic' => 'generic',
                    'other' => 'other',
                ],
            ],
        ],
        'Record' => [
            'related' => [
                'pluginManager' => \VuFind\Related\PluginManager::class,
                'pluginManagerSection' => 'related',
            ],
        ],
        'Session' => [
            'type' => [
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
    ];

    /**
     * Mappings for case normalization of content block settings.
     *
     * Structure follows $configSettingCaseMap above.
     *
     * @var array
     */
    protected array $contentBlockSettingCaseMap = [
        'HomePage' => [
            'content' => [
                'split' => ':',
                'pluginManager' => \VuFind\ContentBlock\PluginManager::class,
                'pluginManagerSection' => 'contentblock',
            ],
        ],
    ];

    /**
     * Mappings for case normalization of record tabs settings.
     *
     * Structure follows $configSettingCaseMap above.
     *
     * @var array
     */
    protected array $recordTabsSettingCaseMap = [
        '*' => [
            'tabs' => [
                'pluginManager' => \VuFind\RecordTab\PluginManager::class,
                'pluginManagerSection' => 'recordtab',
                'valueMap' => [
                    // Legacy mapping:
                    'similaritemscarousel' => 'Channels',
                ],
            ],
            'defaultTab' => [
                'pluginManager' => \VuFind\RecordTab\PluginManager::class,
                'pluginManagerSection' => 'recordtab',
                'valueMap' => [
                    // Legacy mapping:
                    'similaritemscarousel' => 'Channels',
                ],
            ],
            'backgroundLoadedTabs' => [
                'pluginManager' => \VuFind\RecordTab\PluginManager::class,
                'pluginManagerSection' => 'recordtab',
                'valueMap' => [
                    // Legacy mapping:
                    'similaritemscarousel' => 'Channels',
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of hierarchy settings.
     *
     * Structure follows $configSettingCaseMap above.
     *
     * @var array
     */
    protected array $hierarchySettingCaseMap = [
        'HierarchyTree' => [
            'treeRenderer' => [
                'pluginManager' => \VuFind\Hierarchy\TreeRenderer\PluginManager::class,
                'pluginManagerSection' => 'hierarchy_treerenderer',
                'valueMap' => [
                    // Legacy mapping:
                    'jstree' => 'HTMLTree',
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of search settings.
     *
     * Structure follows $configSettingCaseMap above.
     *
     * @var array
     */
    protected array $searchSettingCaseMap = [
        'General' => [
            'default_bottom_recommend' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
            'default_noresults_recommend' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
            'default_side_recommend' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
            'default_top_recommend' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
        ],
        'BottomRecommendations' => [
            '*' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
        ],
        'NoResultsRecommendations' => [
            '*' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
        ],
        'SideRecommendations' => [
            '*' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
        ],
        'TopRecommendations' => [
            '*' => [
                'pluginManager' => \VuFind\Recommend\PluginManager::class,
                'pluginManagerSection' => 'recommend',
                'split' => ':',
            ],
        ],
        'Autocomplete' => [
            'default_handler' => [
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
        'Autocomplete_Types' => [
            '*' => [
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
        'Record' => [
            'related' => [
                'pluginManager' => \VuFind\Related\PluginManager::class,
                'pluginManagerSection' => 'related',
            ],
        ],
    ];

    /**
     * Mappings for case normalization of sitemap settings.
     *
     * Structure follows $configSettingCaseMap above.
     *
     * @var array
     */
    protected array $sitemapSettingCaseMap = [
        'Sitemap' => [
            'plugins' => [
                'pluginManager' => \VuFind\Sitemap\PluginManager::class,
                'pluginManagerSection' => 'sitemap',
            ],
        ],
    ];

    /**
     * Mappings for case normalization of permission settings.
     *
     * Structure follows $configSettingCaseMap above.
     *
     * @var array
     */
    protected array $permissionSettingCaseMap = [
        '*' => [
            '*' => [
                'pluginManager' => \VuFind\Role\PermissionProvider\PluginManager::class,
                'pluginManagerSection' => 'role_permissionprovider',
                'key' => true,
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
     *
     * @return array
     */
    public function getMappings(): array
    {
        return [
            'Blender' => $this->searchSettingCaseMap,
            'Blender2' => $this->searchSettingCaseMap,
            'combined' => $this->contentBlockSettingCaseMap,
            'config' => $this->configSettingCaseMap,
            'EDS' => $this->contentBlockSettingCaseMap + $this->searchSettingCaseMap,
            'EPF' => $this->contentBlockSettingCaseMap + $this->searchSettingCaseMap,
            'HierarchyDefault' => $this->hierarchySettingCaseMap,
            'HierarchyFlat' => $this->hierarchySettingCaseMap,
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
     * Update the case of settings according to the provided map.
     *
     * @param array $config     Configuration
     * @param array $settingMap Setting mappings from lowercase to correct case
     *
     * @return array Modified configuration
     */
    public function normalizeSettingCase(array $config, array $settingMap): array
    {
        foreach ($settingMap as $sectionFilter => $entries) {
            foreach ($entries as $settingFilter => $rules) {
                $valueMap = $rules['valueMap'] ?? [];
                if (
                    ($pmSection = $rules['pluginManagerSection'] ?? null)
                    && ($aliases = $this->appConfig['vufind']['plugin_managers'][$pmSection]['aliases'] ?? [])
                ) {
                    // Add lowercase variants of service names to value map:
                    $valueMap += array_combine(array_map('strtolower', array_keys($aliases)), array_keys($aliases));
                }
                $split = $rules['split'] ?? null;
                $processKeys = $rules['key'] ?? false;

                foreach (array_keys($config) as $sectionName) {
                    if ('*' !== $sectionFilter && $sectionName !== $sectionFilter) {
                        // The current section is out of scope; skip it.
                        continue;
                    }
                    foreach (array_keys($config[$sectionName]) as $settingName) {
                        if ('*' !== $settingFilter && $settingName !== $settingFilter) {
                            // The current setting is out of scope; skip it.
                            continue;
                        }
                        if ($processKeys) {
                            $newSettingName = $this->processValue($settingName, $valueMap, $split);
                            if ($newSettingName !== $settingName) {
                                $config[$sectionName][$newSettingName] = $config[$sectionName][$settingName];
                                unset($config[$sectionName][$settingName]);
                            }
                        } elseif (is_array($config[$sectionName][$settingName])) {
                            $newValues = [];
                            foreach ($config[$sectionName][$settingName] as $settingKey => $settingValue) {
                                $settingValue = $this->processValue($settingValue, $valueMap, $split);
                                $newValues[$settingKey] = $settingValue;
                            }
                            $config[$sectionName][$settingName] = $newValues;
                        } elseif ($delimiter = $rules['delimiter'] ?? null) {
                            $newValues = [];
                            foreach (explode($delimiter, $config[$sectionName][$settingName]) as $oldValue) {
                                $newValues[] = $this->processValue($oldValue, $valueMap, $split);
                            }
                            $config[$sectionName][$settingName] = implode($delimiter, $newValues);
                        } else {
                            $config[$sectionName][$settingName]
                                = $this->processValue($config[$sectionName][$settingName], $valueMap, $split);
                        }
                    }
                }
            }
        }
        return $config;
    }

    /**
     * Process a single value.
     *
     * @param mixed   $value    Value
     * @param array   $valueMap Value map
     * @param ?String $split    Character to split the value on, or null for no splitting
     *
     * @return mixed
     */
    protected function processValue(mixed $value, array $valueMap, ?string $split): mixed
    {
        if (!is_string($value)) {
            return $value;
        }
        $parts = $split ? explode($split, $value) : [$value];
        $parts[0] = $valueMap[strtolower(trim($parts[0]))] ?? $parts[0];
        return $split ? implode($split, $parts) : $parts[0];
    }
}
