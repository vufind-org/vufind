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

use VuFind\Log\LoggerAwareTrait;

use function is_array;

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
    use LoggerAwareTrait;

    /**
     * Default full sections.
     *
     * @var array
     */
    protected array $defaultFullSections = [
        'Results', 'ResultsTop', 'Advanced', 'Author', 'CheckboxFacets',
        'HomePage', 'Facets', 'FacetsTop', 'Basic_Searches', 'Advanced_Searches',
        'Sort', 'Sorting', 'DefaultSortingByType',
    ];

    /**
     * Parsed old configurations.
     *
     * @var array
     */
    protected array $oldConfigs = [];

    /**
     * Processed new configurations.
     *
     * @var array
     */
    protected array $newConfigs = [];

    /**
     * Warnings generated during upgrade process.
     *
     * @var array
     */
    protected array $warnings = [];

    /**
     * Have we modified permissions.ini?
     *
     * @var bool
     */
    protected bool $permissionsModified = false;

    /**
     * If writing of configuration is enabled (disabled in tests).
     *
     * @var bool
     */
    protected bool $writeMode = true;

    /**
     * Track which configs have already been written.
     *
     * @var array
     */
    protected array $writtenConfig = [];

    /**
     * Mappings for case normalization of config.ini.
     *
     * @var array
     */
    protected array $configSettingCaseMap = [
        'Authentication' => [
            'method' => [
                'valueMap' => [
                    'almadatabase' => 'AlmaDatabase',
                    'choiceauth' => 'ChoiceAuth',
                    'database' => 'Database',
                    'email' => 'Email',
                    'facebook' => 'Facebook',
                    'ils' => 'ILS',
                    'ldap' => 'LDAP',
                    'multiauth' => 'MultiAuth',
                    'multiils' => 'MultiILS',
                    'openidconnect' => 'OpenIDConnect',
                    'shibboleth' => 'Shibboleth',
                    'simulatedsso' => 'SimulatedSSO',
                    'sip2' => 'SIP2',
                    // for legacy 1.x compatibility
                    'db' => 'Database',
                    'sip' => 'SIP2',
                ],
            ],
        ],
        'Captcha' => [
            'types' => [
                'valueMap' => [
                    'demo' => 'demo',
                    'dumb' => 'dumb',
                    'image' => 'image',
                    'interval' => 'interval',
                    'recaptcha' => 'recaptcha',
                ],
            ],
        ],
        'Catalog' => [
            'driver' => [
                'valueMap' => [
                    'aleph' => 'Aleph',
                    'alma' => 'Alma',
                    'amicus' => 'Amicus',
                    'composeddriver' => 'ComposedDriver',
                    'daia' => 'DAIA',
                    'Demo' => 'Demo',
                    'demo' => 'Demo',
                    'evergreen' => 'Evergreen',
                    'folio' => 'Folio',
                    'genieplus' => 'GeniePlus',
                    'horizon' => 'Horizon',
                    'horizonxmlapi' => 'HorizonXMLAPI',
                    'innovative' => 'Innovative',
                    'koha' => 'Koha',
                    'kohailsdi' => 'KohaILSDI',
                    'koharest' => 'KohaRest',
                    'multibackend' => 'MultiBackend',
                    'newgenlib' => 'NewGenLib',
                    'noils' => 'NoILS',
                    'paia' => 'PAIA',
                    'polaris' => 'Polaris',
                    'sample' => 'Sample',
                    'sierrarest' => 'SierraRest',
                    'symphony' => 'Symphony',
                    'unicorn' => 'Unicorn',
                    'virtua' => 'Virtua',
                    'voyager' => 'Voyager',
                    'voyagerrestful' => 'VoyagerRestful',
                    'xcncip2' => 'XCNCIP2',
                ],
            ],
        ],
        'Content' => [
            'authorNotes' => [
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
                'valueMap' => [
                    'amazon' => 'Amazon',
                    'bokinfo' => 'Bokinfo',
                    'booksite' => 'Booksite',
                    'buchhandel' => 'Buchhandel',
                    'browzine' => 'BrowZine',
                    'contentcafe' => 'Contentcafe',
                    'demo' => 'Demo',
                    'eds' =>  'EDS',
                    'google' => 'Google',
                    'koha' => 'Koha',
                    'librarything' => 'LibraryThing',
                    'localfile' =>  'LocalFile',
                    'obalkyknih' => 'ObalkyKnih',
                    'openlibrary' => 'OpenLibrary',
                    'orb' =>  'Orb',
                    'summon' => 'Summon',
                    'syndetics' => 'Syndetics',
                ],
            ],
            'excerpts' => [
                'delimiter' => ',',
                'split' => ':',
                'valueMap' => [
                    'demo' => 'Demo',
                    'syndetics' => 'Syndetics',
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
                'valueMap' => [
                    'amazon' => 'Amazon',
                    'amazoneditorial' => 'AmazonEditorial',
                    'booksite' => 'Booksite',
                    'demo' => 'Demo',
                    'guardian' => 'Guardian',
                    'syndetics' => 'Syndetics',
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
            'summaries' => [
                'delimiter' => ',',
                'split' => ':',
                'valueMap' => [
                    'demo' => 'Demo',
                    'syndetics' => 'Syndetics',
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
            'toc' => [
                'delimiter' => ',',
                'split' => ':',
                'valueMap' => [
                    'demo' => 'Demo',
                    'obalkyknih' => 'ObalkyKnih',
                    'syndetics' => 'Syndetics',
                    'syndeticsplus' => 'Syndetics',
                ],
            ],
        ],
        'IdentifierLinks' => [
            'resolver' => [
                'valueMap' => [
                    'browzine' => 'BrowZine',
                    'demo' => 'Demo',
                    'unpaywall' => 'Unpaywall',
                ],
            ],
        ],
        'OpenURL' => [
            'resolver' => [
                'valueMap' => [
                    '360link' => '360link',
                    'alma' => 'Alma',
                    'demo' => 'demo',
                    'ezb' => 'ezb',
                    'jop' => 'JOP',
                    'linkiq' => 'linkiq',
                    'sfx' => 'sfx',
                    'redi' => 'Redi',
                    'threesixtylink' => '360link',
                    'generic' => 'generic',
                    'other' => 'other',
                ],
            ],
        ],
    ];

    /**
     * Mappings for case normalization of content block settings.
     *
     * @var array
     */
    protected array $contentBlockSettingCaseMap = [
        'HomePage' => [
            'content' => [
                'split' => ':',
                'valueMap' => [
                    'channels' => 'Channels',
                    'facetlist' => 'FacetList',
                    'ilsstatusmonitor' => 'IlsStatusMonitor',
                    'recommend' => 'Recommend',
                    'templatebased' => 'TemplateBased',
                ],
            ],
        ],
    ];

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
     * Update the case of settings according to the provided map.
     *
     * @param array $config     Configuration
     * @param array $settingMap Setting mappings from lowercase to correct case
     *
     * @return array Modified configuration
     */
    public function normalizeSettingCase(array $config, array $settingMap): array
    {
        foreach ($settingMap as $section => $entries) {
            foreach ($entries as $key => $rules) {
                $valueMap = $rules['valueMap'];
                $split = $rules['split'] ?? null;
                if (isset($config[$section][$key])) {
                    if (is_array($config[$section][$key])) {
                        $newValues = [];
                        foreach ($config[$section][$key] as $oldValue) {
                            $newValues[] = $this->processValue($oldValue, $valueMap, $split);
                        }
                        $config[$section][$key] = $newValues;
                    } elseif ($delimiter = $rules['delimiter'] ?? null) {
                        $newValues = [];
                        foreach (explode($delimiter, $config[$section][$key]) as $oldValue) {
                            $newValues[] = $this->processValue($oldValue, $valueMap, $split);
                        }
                        $config[$section][$key] = implode($delimiter, $newValues);
                    } else {
                        $config[$section][$key] = $this->processValue($config[$section][$key], $valueMap, $split);
                    }
                }
            }
        }
        return $config;
    }

    /**
     * Process a single value.
     *
     * @param string  $value    Value
     * @param array   $valueMap Value map
     * @param ?String $split    Character to split the value on, or null for no splitting
     *
     * @return array
     */
    protected function processValue(string $value, array $valueMap, ?string $split): string
    {
        $parts = $split ? explode($split, $value) : [$value];
        $parts[0] = $valueMap[strtolower(trim($parts[0]))] ?? $parts[0];
        return $split ? implode($split, $parts) : $parts[0];
    }
}
