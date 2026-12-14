<?php

/**
 * Entity model interface for payment_fee table.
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

declare(strict_types=1);

namespace VuFind\Db\Entity;

/**
 * Entity model interface for payment_fee table.
 *
 * @category VuFind
 * @package  Database
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
interface PaymentFeeEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Get payment.
     */
    public function getPayment(): PaymentEntityInterface;

    /**
     * Set payment.
     *
     * @param PaymentEntityInterface $payment Payment.
     */
    public function setPayment(PaymentEntityInterface $payment): static;

    /**
     * Get title.
     */
    public function getTitle(): string;

    /**
     * Set title.
     *
     * @param string $title Title
     */
    public function setTitle(string $title): static;

    /**
     * Get type.
     */
    public function getType(): string;

    /**
     * Set type.
     *
     * @param string $type Type
     */
    public function setType(string $type): static;

    /**
     * Get description.
     */
    public function getDescription(): string;

    /**
     * Set description.
     *
     * @param string $description Description
     */
    public function setDescription(string $description): static;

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
     * Get tax percent (in 1/100ths of a percent).
     */
    public function getTaxPercent(): int;

    /**
     * Set tax percent (in 1/100ths of a percent).
     *
     * @param int $taxPercent Tax percent
     */
    public function setTaxPercent(int $taxPercent): static;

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
     * Get fine identifier.
     */
    public function getFineId(): string;

    /**
     * Set fine identifier.
     *
     * @param string $fineId Fine identifier (ILS)
     */
    public function setFineId(string $fineId): static;

    /**
     * Get organization.
     */
    public function getOrganization(): string;

    /**
     * Set organization.
     *
     * @param string $organization Organization
     */
    public function setOrganization(string $organization): static;

    /**
     * Get amount excluding any tax (in pennies).
     */
    public function calculateAmountExcludingTax(): int;

    /**
     * Get tax included in amount.
     */
    public function calculateTax(): int;
}
