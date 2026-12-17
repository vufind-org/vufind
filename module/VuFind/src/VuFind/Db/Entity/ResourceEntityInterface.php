<?php

/**
 * Entity model interface for resource table.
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
 * Entity model interface for resource table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface ResourceEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Record Id setter.
     *
     * @param string $recordId recordId
     */
    public function setRecordId(string $recordId): static;

    /**
     * Record Id getter.
     */
    public function getRecordId(): string;

    /**
     * Title setter.
     *
     * @param string $title Title of the record.
     */
    public function setTitle(string $title): static;

    /**
     * Title getter.
     */
    public function getTitle(): string;

    /**
     * Display title setter.
     *
     * @param string $title Display title of the record.
     */
    public function setDisplayTitle(string $title): static;

    /**
     * Display title getter.
     */
    public function getDisplayTitle(): ?string;

    /**
     * Author setter.
     *
     * @param ?string $author Author of the title.
     */
    public function setAuthor(?string $author): static;

    /**
     * Author getter.
     */
    public function getAuthor(): ?string;

    /**
     * Year setter.
     *
     * @param ?int $year Year title is published.
     */
    public function setYear(?int $year): static;

    /**
     * Year getter.
     */
    public function getYear(): ?int;

    /**
     * Source setter.
     *
     * @param string $source Source (a search backend ID).
     */
    public function setSource(string $source): static;

    /**
     * Source getter.
     */
    public function getSource(): string;

    /**
     * Extra Metadata setter.
     *
     * @param ?string $extraMetadata ExtraMetadata.
     */
    public function setExtraMetadata(?string $extraMetadata): static;

    /**
     * Extra Metadata getter.
     */
    public function getExtraMetadata(): ?string;

    /**
     * Set last update date.
     *
     * @param DateTime $date Update date
     */
    public function setUpdated(DateTime $date): static;

    /**
     * Get last update date.
     */
    public function getUpdated(): ?DateTime;
}
