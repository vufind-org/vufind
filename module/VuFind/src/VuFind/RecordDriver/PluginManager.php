<?php

/**
 * Record driver plugin manager.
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
 * @package  RecordDrivers
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:record_drivers Wiki
 */

namespace VuFind\RecordDriver;

/**
 * Record driver plugin manager.
 *
 * @category VuFind
 * @package  RecordDrivers
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:record_drivers Wiki
 */
class PluginManager extends \VuFind\ServiceManager\AbstractPluginManager
{
    /**
     * Return the name of the base class or interface that plug-ins must conform
     * to.
     *
     * @return string
     */
    protected function getExpectedInterface()
    {
        return AbstractBase::class;
    }

    /**
     * Convenience method to retrieve a populated GVI record driver.
     *
     * @param array  $data             Raw Solr data
     * @param string $defaultKeySuffix Default key suffix
     *
     * @return AbstractBase
     */
    public function getGVIRecord($data, $defaultKeySuffix = 'Default')
    {
        return $this->getSolrRecord($data, 'GVI', $defaultKeySuffix);
    }

    /**
     * Convenience method to retrieve a populated Solr record driver.
     *
     * @param array  $data             Raw Solr data
     * @param string $keyPrefix        Record class name prefix
     * @param string $defaultKeySuffix Default key suffix
     *
     * @return AbstractBase
     */
    public function getSolrRecord(
        $data,
        $keyPrefix = 'Solr',
        $defaultKeySuffix = 'Default'
    ) {
        $key = $keyPrefix . ucwords(
            $data['record_format'] ?? $data['recordtype'] ?? $defaultKeySuffix
        );
        $recordType = $this->has($key) ? $key : $keyPrefix . $defaultKeySuffix;

        // Extract highlighting details injected earlier by
        // \VuFindSearch\Backend\Solr\Response\Json\RecordCollectionFactory
        $hl = $data['__highlight_details'] ?? [];
        unset($data['__highlight_details']);
        // Build the object:
        $driver = $this->get($recordType);
        $driver->setRawData($data);
        $driver->setHighlightDetails($hl);
        return $driver;
    }

    /**
     * Convenience method to retrieve a populated Search2 record driver.
     *
     * @param array  $data             Raw Solr data
     * @param string $defaultKeySuffix Default key suffix
     *
     * @return AbstractBase
     */
    public function getSearch2Record($data, $defaultKeySuffix = 'Default')
    {
        return $this->getSolrRecord($data, 'Search2', $defaultKeySuffix);
    }

    /**
     * Convenience method to retrieve a populated Solr authority record driver.
     *
     * @param array $data Raw Solr data
     *
     * @return AbstractBase
     */
    public function getSolrAuthRecord($data)
    {
        return $this->getSolrRecord($data, 'SolrAuth');
    }
}
