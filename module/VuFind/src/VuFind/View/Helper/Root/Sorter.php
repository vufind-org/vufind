<?php

/**
 * Class Sorter.
 *
 * PHP version 8
 *
 * Copyright (C) Moravian Library 2022.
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
 * @package  VuFind\View\Helper\Root
 * @author   Josef Moravec <moravec@mzk.cz>
 * @license  https://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

declare(strict_types=1);

namespace VuFind\View\Helper\Root;

use VuFind\I18n\Sorter as I18nSorter;
use VuFind\ServiceManager\Factory\Autowire;

/**
 * Class Sorter.
 *
 * @category VuFind
 * @package  VuFind\View\Helper\Root
 * @author   Josef Moravec <moravec@mzk.cz>
 * @license  https://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class Sorter implements \VuFind\I18n\HasSorterInterface
{
    use \VuFind\I18n\HasSorterTrait;

    /**
     * Constructor.
     *
     * @param ?I18nSorter $sorter Optional sorter
     */
    #[Autowire]
    public function __construct(?I18nSorter $sorter = null)
    {
        if ($sorter) {
            $this->setSorter($sorter);
        }
    }

    /**
     * Get sorter.
     *
     * @return \VuFind\I18n\SorterInterface
     */
    public function __invoke(): \VuFind\I18n\SorterInterface
    {
        return $this->getSorter();
    }
}
