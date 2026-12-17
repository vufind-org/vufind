<?php

/**
 * Entity model interface for login_token table.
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
 * Entity model interface for login_token table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface LoginTokenEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Setter for User.
     *
     * @param UserEntityInterface $user User to set
     */
    public function setUser(UserEntityInterface $user): static;

    /**
     * User getter (only null if entity has not been populated yet).
     */
    public function getUser(): ?UserEntityInterface;

    /**
     * Set token string.
     *
     * @param string $token Token
     */
    public function setToken(string $token): static;

    /**
     * Get token string.
     */
    public function getToken(): string;

    /**
     * Set series string.
     *
     * @param string $series Series
     */
    public function setSeries(string $series): static;

    /**
     * Get series string.
     */
    public function getSeries(): string;

    /**
     * Set last login date/time.
     *
     * @param DateTime $dateTime Last login date/time
     */
    public function setLastLogin(DateTime $dateTime): static;

    /**
     * Get last login date/time.
     */
    public function getLastLogin(): DateTime;

    /**
     * Set browser details (or null for none).
     *
     * @param ?string $browser Browser details (or null for none)
     */
    public function setBrowser(?string $browser): static;

    /**
     * Get browser details (or null for none).
     */
    public function getBrowser(): ?string;

    /**
     * Set platform details (or null for none).
     *
     * @param ?string $platform Platform details (or null for none)
     */
    public function setPlatform(?string $platform): static;

    /**
     * Get platform details (or null for none).
     */
    public function getPlatform(): ?string;

    /**
     * Set expiration timestamp.
     *
     * @param int $expires Expiration timestamp
     */
    public function setExpires(int $expires): static;

    /**
     * Get expiration timestamp.
     */
    public function getExpires(): int;

    /**
     * Set last session ID (or null for none).
     *
     * @param ?string $sid Last session ID (or null for none)
     */
    public function setLastSessionId(?string $sid): static;

    /**
     * Get last session ID (or null for none).
     */
    public function getLastSessionId(): ?string;
}
