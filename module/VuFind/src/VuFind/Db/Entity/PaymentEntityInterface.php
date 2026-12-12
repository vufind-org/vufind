<?php

/**
 * Entity model interface for payment table.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2024-2025.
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

declare(strict_types=1);

namespace VuFind\Db\Entity;

use DateTime;
use VuFind\Db\Type\PaymentStatus;

/**
 * Entity model interface for payment table.
 *
 * @category VuFind
 * @package  Database
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
interface PaymentEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Get local payment identifier.
     */
    public function getLocalIdentifier(): string;

    /**
     * Set local payment identifier.
     *
     * @param string $localIdentifier Local identifier
     */
    public function setLocalIdentifier(string $localIdentifier): static;

    /**
     * Get remote payment identifier.
     */
    public function getRemoteIdentifier(): ?string;

    /**
     * Set remote payment identifier.
     *
     * @param ?string $remoteIdentifier Remote identifier
     */
    public function setRemoteIdentifier(?string $remoteIdentifier): static;

    /**
     * Get user (only null if entity has not been populated yet).
     */
    public function getUser(): ?UserEntityInterface;

    /**
     * Set user.
     *
     * @param UserEntityInterface $user User
     */
    public function setUser(UserEntityInterface $user): static;

    /**
     * Get source ILS.
     */
    public function getSourceIls(): string;

    /**
     * Set source ILS.
     *
     * @param string $sourceIls Source ILS
     */
    public function setSourceIls(string $sourceIls): static;

    /**
     * Get amount (in pennies, including any tax).
     */
    public function getAmount(): int;

    /**
     * Set amount (in pennies, including any tax).
     *
     * @param int $amount Amount
     */
    public function setAmount(int $amount): static;

    /**
     * Get currency.
     */
    public function getCurrency(): string;

    /**
     * Set currency.
     *
     * @param string $currency Currency
     */
    public function setCurrency(string $currency): static;

    /**
     * Get service fee (in pennies).
     */
    public function getServiceFee(): int;

    /**
     * Set service fee (in pennies).
     *
     * @param int $amount Amount
     */
    public function setServiceFee(int $amount): static;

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
     * Get paid date.
     *
     * @return DateTime
     */
    public function getPaidDate(): ?DateTime;

    /**
     * Set paid date.
     *
     * @param ?DateTime $dateTime Paid date
     */
    public function setPaidDate(?DateTime $dateTime): static;

    /**
     * Get registration start date.
     */
    public function getRegistrationStartDate(): ?DateTime;

    /**
     * Set registration start date.
     *
     * @param ?DateTime $dateTime Registration start date
     */
    public function setRegistrationStartDate(?DateTime $dateTime): static;

    /**
     * Get registration date.
     */
    public function getRegistrationDate(): ?DateTime;

    /**
     * Set registration date.
     *
     * @param ?DateTime $dateTime Registration date
     */
    public function setRegistrationDate(?DateTime $dateTime): static;

    /**
     * Get status.
     */
    public function getStatus(): PaymentStatus;

    /**
     * Set status.
     *
     * Note that some other methods override the status, so ensure that this is called last if required!
     *
     * @param PaymentStatus $status Status
     */
    public function setStatus(PaymentStatus $status): static;

    /**
     * Get status message.
     */
    public function getStatusMessage(): string;

    /**
     * Set status message.
     *
     * Note that some other methods override the status message, so ensure that this is called last if required!
     *
     * @param string $msg Status message
     */
    public function setStatusMessage(string $msg): static;

    /**
     * Get catalog username.
     */
    public function getCatUsername(): string;

    /**
     * Set catalog username.
     *
     * @param string $catUsername Catalog username
     */
    public function setCatUsername(string $catUsername): static;

    /**
     * Check if the payment is in progress.
     */
    public function isInProgress(): bool;

    /**
     * Check if the payment is registered with the ILS.
     */
    public function isRegistered(): bool;

    /**
     * Check if the payment is paid and needs registration with the ILS.
     */
    public function isRegistrationNeeded(): bool;

    /**
     * Check if registration is in progress (i.e. started within 120 seconds).
     */
    public function isRegistrationInProgress(): bool;

    /**
     * Set payment canceled.
     */
    public function applyCanceledStatus(): static;

    /**
     * Set payment failed.
     */
    public function applyPaymentFailedStatus(): static;

    /**
     * Set payment paid.
     */
    public function applyPaymentPaidStatus(): static;

    /**
     * Set payment registered.
     */
    public function applyRegisteredStatus(): static;

    /**
     * Set payment status to "registration failed".
     *
     * @param string $msg Message
     */
    public function applyRegistrationFailedStatus(string $msg): static;

    /**
     * Set registration start timestamp.
     */
    public function applyRegistrationStartedStatus(): static;

    /**
     * Set payment status to "registration expired".
     */
    public function applyRegistrationExpiredStatus(): static;

    /**
     * Set payment reported.
     */
    public function applyReportedStatus(): static;

    /**
     * Set payment status to "fines updated".
     */
    public function applyFinesUpdatedStatus(): static;

    /**
     * Set payment registration issues resolved.
     */
    public function applyRegistrationResolvedStatus(): static;
}
