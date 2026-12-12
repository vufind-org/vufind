<?php

/**
 * Entity model interface for event table.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2025.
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
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */

namespace VuFind\Db\Entity;

use DateTime;
use VuFind\Db\Type\AuditEventSubtype;
use VuFind\Db\Type\AuditEventType;

/**
 * Entity model interface for event table.
 *
 * @category VuFind
 * @package  Database
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
interface AuditEventEntityInterface extends EntityInterface
{
    /**
     * Get date.
     */
    public function getDate(): DateTime;

    /**
     * Set date.
     *
     * @param DateTime $dateTime Date
     */
    public function setDate(DateTime $dateTime): static;

    /**
     * Get type.
     */
    public function getType(): ?string;

    /**
     * Set type.
     *
     * @param AuditEventType|string $type Type
     */
    public function setType(AuditEventType|string $type): static;

    /**
     * Get subtype.
     */
    public function getSubtype(): ?string;

    /**
     * Set subtype.
     *
     * @param AuditEventSubtype|string $subtype Subtype
     */
    public function setSubtype(AuditEventSubtype|string $subtype): static;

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
     * Get payment.
     */
    public function getPayment(): ?PaymentEntityInterface;

    /**
     * Set payment.
     *
     * @param ?PaymentEntityInterface $payment Payment
     */
    public function setPayment(?PaymentEntityInterface $payment): static;

    /**
     * Get username.
     */
    public function getUsername(): ?string;

    /**
     * Get session ID.
     */
    public function getSessionId(): ?string;

    /**
     * Set session ID.
     *
     * @param ?string $sessionId Session ID
     */
    public function setSessionId(?string $sessionId): static;

    /**
     * Get client IP address.
     */
    public function getClientIp(): ?string;

    /**
     * Set client IP address.
     *
     * @param ?string $clientIp Client IP address
     */
    public function setClientIp(?string $clientIp): static;

    /**
     * Get server name.
     */
    public function getServerName(): ?string;

    /**
     * Set server name.
     *
     * @param ?string $serverName Server name
     */
    public function setServerName(?string $serverName): static;

    /**
     * Get server IP address.
     */
    public function getServerIp(): ?string;

    /**
     * Set server IP address.
     *
     * @param ?string $serverIp Server IP address
     */
    public function setServerIp(?string $serverIp): static;

    /**
     * Get message.
     */
    public function getMessage(): ?string;

    /**
     * Set message.
     *
     * @param ?string $message Message
     */
    public function setMessage(?string $message): static;

    /**
     * Get additional data.
     */
    public function getData(): ?array;

    /**
     * Set additional data.
     *
     * @param ?array $data Data
     */
    public function setData(?array $data): static;
}
