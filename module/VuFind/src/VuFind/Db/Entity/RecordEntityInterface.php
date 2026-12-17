<?php

/**
 * Entity model interface for record table.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2024.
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
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */

namespace VuFind\Db\Entity;

use DateTime;

/**
 * Entity model interface for record table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface RecordEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Get record id.
     */
    public function getRecordId(): ?string;

    /**
     * Set record id.
     *
     * @param ?string $recordId Record id
     */
    public function setRecordId(?string $recordId): static;

    /**
     * Get record source.
     */
    public function getSource(): ?string;

    /**
     * Set record source.
     *
     * @param ?string $recordSource Record source
     */
    public function setSource(?string $recordSource): static;

    /**
     * Get record version.
     */
    public function getVersion(): string;

    /**
     * Set record version.
     *
     * @param string $recordVersion Record version
     */
    public function setVersion(string $recordVersion): static;

    /**
     * Get record data.
     */
    public function getData(): ?string;

    /**
     * Set record data.
     *
     * @param ?string $recordData Record data
     */
    public function setData(?string $recordData): static;

    /**
     * Get updated date.
     */
    public function getUpdated(): DateTime;

    /**
     * Set updated date.
     *
     * @param DateTime $dateTime Updated date
     */
    public function setUpdated(DateTime $dateTime): static;
}
