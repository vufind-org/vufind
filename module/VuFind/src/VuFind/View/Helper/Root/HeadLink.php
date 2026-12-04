<?php

/**
 * Head link view helper.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2026.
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
 * @package  View_Helpers
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFind\View\Helper\Root;

use Laminas\Escaper\EscaperInterface;
use Laminas\View\Helper\Doctype;
use Laminas\View\HelperPluginManager;
use Stringable;
use VuFind\ServiceManager\Factory\Autowire;

use function call_user_func_array;

/**
 * Head link view helper.
 *
 * @category VuFind
 * @package  View_Helpers
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class HeadLink implements Stringable
{
    /**
     * Wrapped helper.
     *
     * @var \Laminas\View\Helper\HeadLink
     */
    protected \Laminas\View\Helper\HeadLink $headLink;

    /**
     * Constructor.
     *
     * @param EscaperInterface $escaper Escaper
     * @param Doctype          $doctype Doctype
     */
    public function __construct(
        EscaperInterface $escaper,
        #[Autowire(container: HelperPluginManager::class)]
        Doctype $doctype,
    ) {
        $this->headLink = new \Laminas\View\Helper\HeadLink($escaper, $doctype);
    }

    /**
     * Append an alternate link.
     *
     * @param string $href  URL
     * @param string $type  Media type
     * @param string $title Title
     *
     * @return void
     */
    public function appendAlternate(string $href, string $type, string $title): void
    {
        $rel = 'alternate';
        $this->headLink->append(compact('href', 'rel', 'type', 'title'));
    }

    /**
     * Proxy invocation to the wrapped helper.
     *
     * @param ?array $attributes Any attributes for a link to add
     *
     * @return static
     */
    public function __invoke(?array $attributes = null): static
    {
        if (null !== $attributes) {
            ($this->headLink)($attributes);
        }
        return $this;
    }

    /**
     * Convert to string.
     *
     * @return string
     */
    public function __toString(): string
    {
        return (string)$this->headLink;
    }

    /**
     * By default, proxy method calls to the wrapped helper.
     *
     * @param string $methodName The name of the called method
     * @param array  $params     Array of passed parameters
     *
     * @return mixed
     */
    public function __call(string $methodName, array $params): mixed
    {
        return call_user_func_array([$this->headLink, $methodName], $params);
    }
}
