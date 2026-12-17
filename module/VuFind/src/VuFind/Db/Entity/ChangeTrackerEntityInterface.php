<?php

/**
 * Entity model interface for change_tracker table.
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
 * Entity model interface for change_tracker table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface ChangeTrackerEntityInterface extends EntityInterface
{
    /**
     * Setter for identifier.
     *
     * @param string $id Id
     */
    public function setId(string $id): static;

    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?string;

    /**
     * Setter for index name (formerly core).
     *
     * @param string $name Index name
     */
    public function setIndexName(string $name): static;

    /**
     * Getter for index name (formerly core).
     */
    public function getIndexName(): string;

    /**
     * FirstIndexed setter.
     *
     * @param ?DateTime $dateTime Time first added to index.
     */
    public function setFirstIndexed(?DateTime $dateTime): static;

    /**
     * FirstIndexed getter.
     */
    public function getFirstIndexed(): ?DateTime;

    /**
     * LastIndexed setter.
     *
     * @param ?DateTime $dateTime Last time changed in index.
     */
    public function setLastIndexed(?DateTime $dateTime): static;

    /**
     * LastIndexed getter.
     */
    public function getLastIndexed(): ?DateTime;

    /**
     * LastRecordChange setter.
     *
     * @param ?DateTime $dateTime Last time original record was edited
     */
    public function setLastRecordChange(?DateTime $dateTime): static;

    /**
     * LastRecordChange getter.
     */
    public function getLastRecordChange(): ?DateTime;

    /**
     * Deleted setter.
     *
     * @param ?DateTime $dateTime Time record was removed from index
     */
    public function setDeleted(?DateTime $dateTime): static;

    /**
     * Deleted getter.
     */
    public function getDeleted(): ?DateTime;
}
