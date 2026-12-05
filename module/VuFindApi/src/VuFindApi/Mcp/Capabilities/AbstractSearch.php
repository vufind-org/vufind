<?php

/**
 * Abstract search capability provider for Model Context Protocol (MCP).
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2025.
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
 * @package  Mcp
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindApi\Mcp\Capabilities;

use Exception;
use Mcp\Server\Exception\InvalidArgumentException;
use Mcp\Server\Exception\ResourceNotFoundException;
use Mcp\Server\Exception\ResourceReadException;
use Mcp\Server\Exception\ToolCallException;
use VuFind\Config\ConfigManagerInterface;
use VuFind\Exception\RecordMissing;
use VuFind\Http\RouteHelper;
use VuFind\Http\ServerUrlHelper;
use VuFind\Record\Loader;
use VuFind\Search\SearchRunner;
use VuFindApi\Formatter\RecordFormatter;

/**
 * Abstract search capability provider for Model Context Protocol (MCP).
 *
 * @category VuFind
 * @package  Mcp
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
abstract class AbstractSearch extends AbstractCapabilities
{
    /**
     * Record fields to return.
     */
    protected array $responseFields = ['recordPageAbsoluteLink', 'title', 'authors'];

    /**
     * Limit for searches.
     */
    protected int $limit = 20;

    /**
     * Record field configuration file name.
     */
    protected string $recordFieldConfigFile = 'SearchApiRecordFields';

    /**
     * Constructor.
     *
     * @param ConfigManagerInterface $configManager   Config manager
     * @param Loader                 $recordLoader    Record loader
     * @param RecordFormatter        $recordFormatter Record formatter
     * @param SearchRunner           $searchRunner    Search runner
     * @param RouteHelper            $routeHelper     Route helper
     * @param ServerUrlHelper        $serverUrlHelper Server URL helper
     */
    public function __construct(
        protected ConfigManagerInterface $configManager,
        protected Loader $recordLoader,
        protected RecordFormatter $recordFormatter,
        protected SearchRunner $searchRunner,
        protected RouteHelper $routeHelper,
        protected ServerUrlHelper $serverUrlHelper
    ) {
        parent::__construct($configManager, $recordLoader, $recordFormatter, $searchRunner);
        $this->responseFields = $this->config['ResponseFields'] ?? $this->responseFields;
    }

    /**
     * Get the search class ID.
     *
     * @return string
     */
    abstract protected function getSearchClassId(): string;

    /**
     * Get the route name to perform a search.
     *
     * @return string
     */
    abstract protected function getSearchActionRoute(): string;

    /**
     * Return the request parameter name.
     *
     * @return string
     */
    protected function getRequestParam(): string
    {
        return 'lookfor';
    }

    /**
     * Get the record field configuration.
     *
     * @return array
     */
    protected function getRecordFieldConfig(): array
    {
        return $this->configManager->getConfigArray($this->recordFieldConfigFile);
    }

    /**
     * Search records by keywords and content type. Input schema and response fields are defined
     * in config file.
     *
     * @param string  $keywords    Keywords to search for
     * @param ?string $contentType A content type from the resources defined in the schema.
     *
     * @return array The records found for this search, and a URL to the search results page
     */
    public function searchRecords(string $keywords, ?string $contentType = null): array
    {
        $rawRequest = [$this->getRequestParam() => $keywords];
        if ($contentType) {
            if ($filter = $this->config['ContentTypes'][$contentType]['filter'] ?? null) {
                $rawRequest['filter'] = $filter;
            } else {
                throw new ToolCallException('Unknown content type: ' . $contentType);
            }
        }

        $results = $this->searchRunner->run(
            $rawRequest,
            $this->getSearchClassId(),
            function (
                $runner,
                $params,
                $searchId,
                $results
            ): void {
                $results->overrideStartRecord(1);
                $params->setLimit($this->limit);
            }
        );
        if ($results instanceof \VuFind\Search\EmptySet\Results) {
            // EmptySet\Results is only substituted by SearchRunner when the backend could not even
            // parse the query (see SearchRunner::run()) -- not for a well-formed search that simply
            // matched nothing, which is a normal, non-error outcome handled below.
            throw new ToolCallException(
                'Search could not be performed; check for invalid search syntax in the keywords.'
            );
        }

        $records = $this->recordFormatter->format(
            $results->getResults(),
            $this->responseFields,
            $this->getRecordFieldConfig()
        );
        $resultsPage = $this->serverUrlHelper->getBaseUrl()
            . $this->routeHelper->getUrlFromRoute(
                $this->getSearchActionRoute(),
                [],
                [$this->getRequestParam() => $keywords]
            );
        return [
            'search_results' => $records,
            'search_results_page' => $resultsPage,
        ];
    }

    /**
     * Retrieve a record by record ID. Uri and other parameters are defined in config.
     *
     * @param string $recordId The record ID
     *
     * @return array The record
     */
    public function getRecord(string $recordId): array
    {
        if (!$recordId) {
            throw new InvalidArgumentException('Record ID required.');
        }

        try {
            $record = $this->recordLoader->load($recordId, $this->getSearchClassId());
        } catch (RecordMissing $e) {
            // The record genuinely does not exist -- a "not found" error, not a read failure.
            throw new ResourceNotFoundException($recordId);
        } catch (Exception $e) {
            throw new ResourceReadException(message: "Failed to load record for ID: {$recordId}", previous: $e);
        }

        $formattedRecord = $this->recordFormatter->format(
            [$record],
            $this->responseFields,
            $this->getRecordFieldConfig()
        )[0];
        return $formattedRecord;
    }
}
