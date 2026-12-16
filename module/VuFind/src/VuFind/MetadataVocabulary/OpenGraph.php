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

use VuFind\Http\RouteHelper;
use VuFind\Http\ServerUrlHelper;
use VuFind\ServiceManager\Factory\Autowire;
use VuFind\View\Helper\Root\RecordLinker;

use function in_array;
use function is_array;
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
     */
    protected array $allowedFormats = [
        'article', 'book', 'profile', 'website',
        'video.movie', 'video.episode', 'video.tv_show', 'video.other',
        'music.song', 'music.album', 'music.playlist', 'music.radio_station',
    ];

    /**
     * Mapping format strings from the index to legal OpenGraph formats.
     */
    protected array $mappedFormats = [];

    /**
     * Constructor.
     *
     * Make sure plugins are properly initialized.
     *
     * @param array           $config          Config
     * @param array           $openGraphConfig OpenGraph-specific config
     * @param RecordLinker    $recordLinker    Record Linker Helper
     * @param RouteHelper     $routeHelper     Route helper
     * @param ServerUrlHelper $serverUrlHelper Server Url helper
     * @param string          $absoluteBaseUrl Absolute Base Url
     */
    public function __construct(
        #[Autowire(config: 'config')]
        protected array $config,
        #[Autowire(config: 'OpenGraph')]
        array $openGraphConfig,
        #[Autowire(container: RecordLinker::class)]
        protected RecordLinker $recordLinker,
        #[Autowire(container: RouteHelper::class)]
        protected RouteHelper $routeHelper,
        #[Autowire(container: ServerUrlHelper::class)]
        protected ServerUrlHelper $serverUrlHelper,
        #[Autowire(container: \VuFind\Application\CurrentContext::class, service: 'AbsoluteBaseUrl')]
        protected string $absoluteBaseUrl
    ) {
        foreach ($openGraphConfig['MappedFormats'] as $key => $value) {
            $this->mappedFormats[strtolower($key)] = (array)$value;
        }
    }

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
        if ($formats = $driver->tryMethod('getFormats')) {
            $mappedFormats = [];
            foreach ($formats as $format) {
                $formatLower = strtolower($format);
                if (isset($this->mappedFormats[$formatLower])) {
                    $formatLower = $this->mappedFormats[$formatLower];
                }
                if (in_array($formatLower, $this->allowedFormats)) {
                    $mappedFormats[] = $formatLower;
                }
            }
            $genericData['type'] = $mappedFormats;
        }

        // Image (directly use URL if given, else generate URL to Cover/Show action)
        $thumbnail = $driver->tryMethod('getThumbnail');
        if (is_string($thumbnail)) {
            $genericData['thumbnail'] = $thumbnail;
        } elseif (is_array($thumbnail)) {
            $genericData['thumbnail'] = $this->serverUrlHelper->getUrlForPath(
                $this->routeHelper->getUrlFromRoute('cover/show', queryParams: $thumbnail)
            );
        }

        // Return the current canonical URL via View helper.
        $genericData['canonicalUrl'] =
            $this->serverUrlHelper->getUrlForPath(
                $this->recordLinker->getUrl($driver, ['excludeSearchId' => true])
            );

        // Add site_name from config
        $genericData['site_name'] = $this->config['Site']['title'];

        // Add summary (don't shorten it, platforms might do it themself based on their length limitations)
        $genericData['summary'] = $driver->tryMethod('getSummary');

        return $genericData;
    }
}
