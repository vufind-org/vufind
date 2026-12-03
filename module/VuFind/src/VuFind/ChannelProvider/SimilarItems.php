<?php

/**
 * "Similar items" channel provider.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2016, 2022.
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
 * @package  Channels
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFind\ChannelProvider;

use VuFind\Http\RouteHelper;
use VuFind\I18n\Translator\TranslatorAwareInterface;
use VuFind\RecordDriver\AbstractBase as RecordDriver;
use VuFind\Search\Base\Results;
use VuFindSearch\Command\RetrieveCommand;
use VuFindSearch\Command\SimilarCommand;
use VuFind\ServiceManager\Factory\Autowire;

use function count;
use function is_object;

/**
 * "Similar items" channel provider.
 *
 * @category VuFind
 * @package  Channels
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class SimilarItems extends AbstractChannelProvider implements TranslatorAwareInterface
{
    use \VuFind\I18n\Translator\TranslatorAwareTrait;
    use BatchTrait;

    /**
     * Maximum number of records to examine for similar results.
     *
     * @var int
     */
    protected $maxRecordsToExamine;

    /**
     * Constructor.
     *
     * @param \VuFindSearch\Service $searchService Search service
     * @param RouteHelper           $routeHelper   Route helper
     * @param array                 $options       Settings (optional)
     */
    #[Autowire]
    public function __construct(
        protected \VuFindSearch\Service $searchService,
        protected RouteHelper $routeHelper,
        array $options = []
    ) {
        $this->setOptions($options);
    }

    /**
     * Set the options for the provider.
     *
     * @param array $options Options
     *
     * @return void
     */
    public function setOptions(array $options)
    {
        $this->maxRecordsToExamine = $options['maxRecordsToExamine'] ?? 2;
        $this->setBatchSizeFromOptions($options);
    }

    /**
     * Return channel information derived from a record driver object.
     *
     * @param RecordDriver $driver       Record driver
     * @param ?string      $channelToken Token identifying a single specific channel
     * to load (if omitted, all channels will be loaded) -- not used in this provider
     * @param string       $context      Context of channel load ('default' for normal
     * Channels page, 'tab' for record tab)
     *
     * @return array
     */
    public function getFromRecord(
        RecordDriver $driver,
        ?string $channelToken = null,
        string $context = 'default'
    ): array {
        // If we have a token and it doesn't match the record driver, we can't
        // fetch any results!
        if ($channelToken !== null && urldecode($channelToken) !== $driver->getUniqueID()) {
            return [];
        }
        $channel = $this->buildChannelFromRecord($driver, context: $context);
        return (count($channel['contents']) > 0) ? [$channel] : [];
    }

    /**
     * Return channel information derived from a search results object.
     *
     * @param Results $results      Search results
     * @param ?string $channelToken Token identifying a single specific channel
     * to load (if omitted, all channels will be loaded)
     *
     * @return array
     */
    public function getFromSearch(Results $results, ?string $channelToken = null): array
    {
        $driver = null;
        $channels = [];
        $decodedChannelToken = $channelToken === null ? null : urldecode($channelToken);
        foreach ($results->getResults() as $driver) {
            // If we have a token and it doesn't match the current driver, skip
            // that driver.
            if ($channelToken !== null && $decodedChannelToken !== $driver->getUniqueID()) {
                continue;
            }
            if (count($channels) < $this->maxRecordsToExamine) {
                $channel = $this->buildChannelFromRecord($driver);
                if (count($channel['contents']) > 0) {
                    $channels[] = $channel;
                }
            } else {
                $channels[] = $this->buildChannelFromRecord($driver, true);
            }
        }
        // If the search results did not include the object we were looking for,
        // we need to fetch it from the search service:
        if (
            empty($channels)
            && is_object($driver ?? null)
            && $channelToken !== null
        ) {
            $command = new RetrieveCommand(
                $driver->getSourceIdentifier(),
                $decodedChannelToken
            );
            $driver = $this->searchService->invoke(
                $command
            )->getResult()->first();
            if ($driver) {
                $channels[] = $this->buildChannelFromRecord($driver);
            }
        }
        return $channels;
    }

    /**
     * Add a new filter to an existing search results object to populate a
     * channel.
     *
     * @param RecordDriver $driver    Record driver
     * @param bool         $tokenOnly Create full channel (false) or return a
     * token for future loading (true)?
     * @param string       $context   Context of channel load ('default' for normal
     * Channels page, 'tab' for record tab)
     *
     * @return array
     */
    protected function buildChannelFromRecord(
        RecordDriver $driver,
        bool $tokenOnly = false,
        string $context = 'default'
    ): array {
        $heading = $this->translate('Similar Items');
        $retVal = [
            'title' => "{$heading}: {$driver->getBreadcrumb()}",
            'providerId' => $this->providerId,
            'links' => [],
        ];

        if ($tokenOnly) {
            $retVal['token'] = urlencode($driver->getUniqueID());
            return $retVal;
        }

        $retVal['limit'] = $limit = $this->limit ?? $this->batchSize;
        $params = new \VuFindSearch\ParamBag(['rows' => $limit, 'start' => ($this->page - 1) * $limit]);
        $command = new SimilarCommand(
            $driver->getSourceIdentifier(),
            $driver->getUniqueID(),
            $params
        );
        $similar = $this->searchService->invoke($command)->getResult();
        $retVal['contents'] = $this->summarizeRecordDrivers($similar);

        $route = $this->recordRouter->getRouteDetails($driver);
        // If we're in a tab, we're already on the record page, so no need for this link:
        if ($context !== 'tab') {
            $retVal['links'][] = [
                'label' => 'View Record',
                'icon' => 'format-default',
                'url' => $this->routeHelper->getUrlFromRoute($route['route'], $route['params']),
            ];
        }

        $retVal['links'][] = [
            'label' => 'channel_expand',
            'icon' => 'ui-add',
            'url' => $this->routeHelper->getUrlFromRoute(
                'channels-record',
                queryParams: [
                    'id' => $driver->getUniqueID(),
                    'source' => $driver->getSourceIdentifier(),
                ]
            ),
        ];

        return $retVal;
    }
}
