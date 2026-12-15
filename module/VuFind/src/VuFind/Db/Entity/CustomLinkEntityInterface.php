<?php

/**
 * Entity model interface for custom link.
 *
 * PHP version 8
 *
 * Copyright (C) Hebis Verbundzentrale 2026.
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
 * @author   Thomas Wagener <wagener@hebis.uni-frankfurt.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */

namespace VuFind\Db\Entity;

use DateTime;
use Doctrine\Common\Collections\Collection;

/**
 * Entity model interface for custom link.
 *
 * @category VuFind
 * @package  Database
 * @author   Thomas Wagener <wagener@hebis.uni-frankfurt.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:database_gateways Wiki
 */
interface CustomLinkEntityInterface extends EntityInterface
{
    /**
     * Get id.
     */
    public function getId(): int;

    /**
     * Is custom link enabled?
     */
    public function isEnabled(): bool;

    /**
     * Set if enabled.
     *
     * @param bool $enabled If enabled
     */
    public function setEnabled(bool $enabled): static;

    /**
     * Get display order.
     */
    public function getDisplayOrder(): int;

    /**
     * Set display order.
     *
     * @param int $displayOrder Display order
     */
    public function setDisplayOrder(int $displayOrder): static;

    /**
     * Get position.
     */
    public function getPosition(): ?string;

    /**
     * Set position.
     *
     * @param ?string $position Position
     */
    public function setPosition(?string $position): static;

    /**
     * Get icon.
     */
    public function getIcon(): ?string;

    /**
     * Set icon.
     *
     * @param ?string $icon Icon
     */
    public function setIcon(?string $icon): static;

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
     * Get page.
     */
    public function getPage(): ?string;

    /**
     * Set page.
     *
     * @param ?string $page Page
     */
    public function setPage(?string $page): static;

    /**
     * Get conditions.
     */
    public function getConditions(): ?array;

    /**
     * Set conditions.
     *
     * @param ?array $conditions Conditions
     */
    public function setConditions(?array $conditions): static;

    /**
     * Get created.
     */
    public function getCreated(): DateTime;

    /**
     * Set created.
     *
     * @param DateTime $created Create date
     */
    public function setCreated(DateTime $created): static;

    /**
     * Add translations.
     *
     * @param Collection<int, CustomLinkTranslationEntityInterface> $translations Translations
     */
    public function addTranslations(Collection $translations): void;

    /**
     * Remove translations.
     *
     * @param Collection<int, CustomLinkTranslationEntityInterface> $translations Translations
     */
    public function removeTranslations(Collection $translations): void;

    /**
     * Get translations.
     *
     * @return Collection<int, CustomLinkTranslationEntityInterface>
     */
    public function getTranslations(): Collection;
}
