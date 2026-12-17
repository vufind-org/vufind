<?php

/**
 * Entity model interface for user_card table.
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
 * Entity model interface for user_card table.
 *
 * @category VuFind
 * @package  Database
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
interface UserCardEntityInterface extends EntityInterface
{
    /**
     * ID getter (returns null if the entity has not been saved/populated yet).
     */
    public function getId(): ?int;

    /**
     * Card name setter.
     *
     * @param string $cardName User card name.
     */
    public function setCardName(string $cardName): static;

    /**
     * Get user card name.
     */
    public function getCardName(): string;

    /**
     * Catalog username setter.
     *
     * @param string $catUsername Catalog username
     */
    public function setCatUsername(string $catUsername): static;

    /**
     * Get catalog username.
     */
    public function getCatUsername(): string;

    /**
     * Raw catalog password setter.
     *
     * @param ?string $catPassword Cat password
     */
    public function setRawCatPassword(?string $catPassword): static;

    /**
     * Get raw catalog password.
     */
    public function getRawCatPassword(): ?string;

    /**
     * Encrypted catalog password setter.
     *
     * @param ?string $passEnc Encrypted password
     */
    public function setCatPassEnc(?string $passEnc): static;

    /**
     * Get encrypted catalog password.
     */
    public function getCatPassEnc(): ?string;

    /**
     * Home library setter.
     *
     * @param ?string $homeLibrary Home library
     */
    public function setHomeLibrary(?string $homeLibrary): static;

    /**
     * Get home library.
     */
    public function getHomeLibrary(): ?string;

    /**
     * Created date setter.
     *
     * @param DateTime $dateTime Created date
     */
    public function setCreated(DateTime $dateTime): static;

    /**
     * Get created date.
     */
    public function getCreated(): DateTime;

    /**
     * Set time the card is saved.
     *
     * @param DateTime $dateTime Saved date and time
     */
    public function setSaved(DateTime $dateTime): static;

    /**
     * Get saved time.
     */
    public function getSaved(): DateTime;

    /**
     * User setter.
     *
     * @param UserEntityInterface $user User that owns card
     */
    public function setUser(UserEntityInterface $user): static;

    /**
     * User getter.
     */
    public function getUser(): UserEntityInterface;
}
