<?php

/**
 * Entity model interface for search table.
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
 * Entity model interface for search table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface SearchEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Get user.
     */
    public function getUser(): ?UserEntityInterface;

    /**
     * Set user.
     *
     * @param ?UserEntityInterface $user User
     */
    public function setUser(?UserEntityInterface $user): static;

    /**
     * Get session identifier.
     */
    public function getSessionId(): ?string;

    /**
     * Set session identifier.
     *
     * @param ?string $sessionId Session id
     */
    public function setSessionId(?string $sessionId): static;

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

    /**
     * Get title.
     */
    public function getTitle(): ?string;

    /**
     * Set title.
     *
     * @param ?string $title Title
     */
    public function setTitle(?string $title): static;

    /**
     * Get saved.
     */
    public function getSaved(): bool;

    /**
     * Set saved.
     *
     * @param bool $saved Saved
     */
    public function setSaved(bool $saved): static;

    /**
     * Get the search object from the row.
     */
    public function getSearchObject(): ?\VuFind\Search\Minified;

    /**
     * Set search object.
     *
     * @param ?\VuFind\Search\Minified $searchObject Search object
     */
    public function setSearchObject(?\VuFind\Search\Minified $searchObject): static;

    /**
     * Get checksum.
     */
    public function getChecksum(): ?int;

    /**
     * Set checksum.
     *
     * @param ?int $checksum Checksum
     */
    public function setChecksum(?int $checksum): static;

    /**
     * Get notification frequency.
     */
    public function getNotificationFrequency(): int;

    /**
     * Set notification frequency.
     *
     * @param int $notificationFrequency Notification frequency
     */
    public function setNotificationFrequency(int $notificationFrequency): static;

    /**
     * When was the last notification sent?
     */
    public function getLastNotificationSent(): DateTime;

    /**
     * Set when last notification was sent.
     *
     * @param DateTime $lastNotificationSent Time when last notification was sent
     */
    public function setLastNotificationSent(DateTime $lastNotificationSent): static;

    /**
     * Get notification base URL.
     */
    public function getNotificationBaseUrl(): string;

    /**
     * Set notification base URL.
     *
     * @param string $notificationBaseUrl Notification base URL
     */
    public function setNotificationBaseUrl(string $notificationBaseUrl): static;
}
