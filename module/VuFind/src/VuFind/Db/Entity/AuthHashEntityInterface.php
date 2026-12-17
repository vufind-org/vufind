<?php

/**
 * Entity model interface for auth_hash table.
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
 * Entity model interface for auth_hash table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface AuthHashEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Get PHP session id string.
     */
    public function getSessionId(): ?string;

    /**
     * Set PHP session id string.
     *
     * @param ?string $sessionId PHP Session id string
     */
    public function setSessionId(?string $sessionId): static;

    /**
     * Get hash value.
     */
    public function getHash(): string;

    /**
     * Set hash value.
     *
     * @param string $hash Hash Value
     */
    public function setHash(string $hash): static;

    /**
     * Get type of hash.
     */
    public function getHashType(): ?string;

    /**
     * Set type of hash.
     *
     * @param ?string $type Hash Type
     */
    public function setHashType(?string $type): static;

    /**
     * Get data.
     */
    public function getData(): ?string;

    /**
     * Set data.
     *
     * @param ?string $data Data
     */
    public function setData(?string $data): static;

    /**
     * Get created date.
     */
    public function getCreated(): DateTime;

    /**
     * Set created date.
     *
     * @param DateTime $dateTime Created date
     */
    public function setCreated(DateTime $dateTime): static;
}
