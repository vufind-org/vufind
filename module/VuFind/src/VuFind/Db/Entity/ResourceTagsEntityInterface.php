<?php

/**
 * Entity model interface for resource_tags table.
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
 * Entity model interface for resource_tags table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface ResourceTagsEntityInterface extends EntityInterface
{
    /**
     * Get identifier (returns null for an uninitialized or non-persisted object).
     */
    public function getId(): ?int;

    /**
     * Get resource.
     */
    public function getResource(): ?ResourceEntityInterface;

    /**
     * Set resource.
     *
     * @param ?ResourceEntityInterface $resource Resource
     */
    public function setResource(?ResourceEntityInterface $resource): static;

    /**
     * Get tag.
     */
    public function getTag(): TagsEntityInterface;

    /**
     * Set tag.
     *
     * @param TagsEntityInterface $tag Tag
     */
    public function setTag(TagsEntityInterface $tag): static;

    /**
     * Get user list.
     */
    public function getUserList(): ?UserListEntityInterface;

    /**
     * Set user list.
     *
     * @param ?UserListEntityInterface $list User list
     */
    public function setUserList(?UserListEntityInterface $list): static;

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
     * Get created date.
     */
    public function getPosted(): DateTime;

    /**
     * Set created date.
     *
     * @param DateTime $dateTime Created date
     */
    public function setPosted(DateTime $dateTime): static;
}
