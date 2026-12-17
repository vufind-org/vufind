<?php

/**
 * Entity model interface for user_list table.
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
 * @link     https://vufind.org Main Site
 */

namespace VuFind\Db\Entity;

use DateTime;

/**
 * Entity model interface for user_list table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
interface UserListEntityInterface extends EntityInterface
{
    /**
     * Constant for default type of user list.
     *
     * @var string
     */
    public const TYPE_DEFAULT = 'default';

    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Set title.
     *
     * @param string $title Title
     */
    public function setTitle(string $title): static;

    /**
     * Get title.
     */
    public function getTitle(): string;

    /**
     * Set description.
     *
     * @param ?string $description Description
     */
    public function setDescription(?string $description): static;

    /**
     * Get description.
     */
    public function getDescription(): ?string;

    /**
     * Get list type.
     */
    public function getType(): string;

    /**
     * Set list type.
     *
     * @param string $type Type of the user list
     */
    public function setType(string $type): static;

    /**
     * Set created date.
     *
     * @param DateTime $dateTime Created date
     */
    public function setCreated(DateTime $dateTime): static;

    /**
     * Get created date.
     */
    public function getCreated(): DateTime;

    /**
     * Set whether the list is public.
     *
     * @param bool $public Is the list public?
     */
    public function setPublic(bool $public): static;

    /**
     * Is this a public list?
     */
    public function isPublic(): bool;

    /**
     * Set user.
     *
     * @param UserEntityInterface $user User owning the list.
     */
    public function setUser(UserEntityInterface $user): static;

    /**
     * Get user.
     */
    public function getUser(): UserEntityInterface;
}
