<?php

/**
 * Metadata vocabulary implementation for OpenGraph.
 *
 * PHP version 8
 *
 * Copyright (C) University of Tübingen 2026.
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
 * @package  Metadata_Vocabularies
 * @author   Mario Trojan <mario.trojan@uni-tuebingen.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFind\MetadataVocabulary;

use Laminas\View\HelperPluginManager;
use VuFind\ServiceManager\Factory\Autowire;

use function array_key_exists;
use function in_array;
use function is_string;

/**
 * Metadata vocabulary implementation for OpenGraph.
 *
 * @category VuFind
 * @package  Metadata_Vocabularies
 * @author   Mario Trojan <mario.trojan@uni-tuebingen.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class OpenGraph extends \VuFind\MetadataVocabulary\AbstractBase
{
    /**
     * Constructor.
     *
     * Make sure plugins are properly initialized.
     *
     * @param array               $config            Config
     * @param HelperPluginManager $viewHelperManager View Helper Manager
     * @param string              $absoluteBaseUrl   Absolute Base Url
     */
    public function __construct(
        #[Autowire(config: 'config')]
        protected array $config,
        #[Autowire(container: HelperPluginManager::class)]
        protected HelperPluginManager $viewHelperManager,
        #[Autowire(container: \VuFind\Application\CurrentContext::class, service: 'AbsoluteBaseUrl')]
        protected string $absoluteBaseUrl
    ) {
    }

    /**
     * Mapping from OpenGraph to VuFind fields.
     *
     * @var array
     */
    protected $vocabFieldToGenericFieldsMap = [
        'og:image' => 'thumbnail',
        'og:site_name' => 'site_name',
        'og:summary' => 'summary',
        'og:title' => 'title',
        'og:type' => 'type',
        'og:url' => 'canonicalUrl',
    ];

    /**
     * List of allowed formats in OpenGraph.
     *
     * @var array
     */
    protected array $allowedFormats = ['article', 'book', 'profile', 'website',
                           'video.movie', 'video.episode', 'video.tv_show', 'video.other',
                           'music.song', 'music.album', 'music.playlist', 'music.radio_station'];

    /**
     * Mapping format strings from the index to legal OpenGraph formats.
     *
     * @var array
     */
    protected array $mappedFormats = [
        'eBook'         => 'book',

        'Blu-ray Disc'  => 'video.other',
        'DVD'           => 'video.other',
        'Video'         => 'video.other',
        'VHS'           => 'video.other',
        'Videodisc'     => 'video.other',

        'Cassette'      => 'music.album',
        'CD'            => 'music.album',
    ];

    /**
     * Generate standardized data from available RecordDriver methods.
     *
     * @param \VuFind\RecordDriver\AbstractBase $driver Record driver
     *
     * @return array
     */
    protected function getGenericData(\VuFind\RecordDriver\AbstractBase $driver)
    {
        $genericData = parent::getGenericData($driver);

        // Types, see https://ogp.me/#types
        // For now, we just check for allowed types instead of doing a full mapping.
        $formats = $driver->tryMethod('getFormats');
        if (!empty($formats)) {
            $mappedFormats = [];
            $mappedFormatsLower = array_change_key_case($this->mappedFormats);
            foreach ($formats as $format) {
                $formatLower = strtolower($format);
                if (array_key_exists($mappedFormatsLower, $formatLower)) {
                    $formatLower = $mappedFormatsLower[$formatLower];
                }
                if (in_array($formatLower, $this->allowedFormats)) {
                    $mappedFormats[] = $formatLower;
                }
            }
            $genericData['type'] = $mappedFormats;
        }

        // Image (based on thumbnail):
        // Pass URL only if the RecordDriver returns a string.
        // TODO: Pass to CoverGenerator if an array is returned?
        $thumbnail = $driver->tryMethod('getThumbnail');
        if (is_string($thumbnail)) {
            $genericData['thumbnail'] = $thumbnail;
        }

        // Return the current canonical URL via View helper.
        $recordLinker = $this->viewHelperManager->get('recordLinker');
        $genericData['canonicalUrl'] =
            $this->absoluteBaseUrl . $recordLinker->getUrl($driver, ['excludeSearchId' => true]);

        // Add site_name from config
        $genericData['site_name'] = $this->config['Site']['title'];

        // Add summary (don't shorten it, platforms might do it themself based on their length limitations)
        $genericData['summary'] = $driver->tryMethod('getSummary');

        return $genericData;
    }
}
