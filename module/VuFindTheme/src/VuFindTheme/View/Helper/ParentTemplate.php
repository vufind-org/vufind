<?php

/**
 * Helper to get path to a parent template (for including).
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2019.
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
 * @author   Chris Hallberg <challber@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindTheme\View\Helper;

use Exception;
use Laminas\View\Resolver\TemplatePathStack;

use function in_array;

/**
 * Helper to get path to a parent template (for including).
 *
 * @category VuFind
 * @package  View_Helpers
 * @author   Chris Hallberg <challber@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class ParentTemplate extends \Laminas\View\Helper\AbstractHelper
{
    /**
     * Inheritance stack of template folder paths.
     *
     * @var TemplatePathStack
     */
    protected $templatePathStack;

    /**
     * Constructor.
     *
     * @param TemplatePathStack $templateStack Inheritance stack of template paths
     */
    public function __construct($templateStack)
    {
        $this->templatePathStack = $templateStack;
    }

    /**
     * Returns a template path according the configured theme.
     *
     * @param string $template    template name like 'footer.phtml'
     * @param string $targetTheme specific parent to inherit from
     *
     * @return string path, null if image not found
     * @throws Exception if no file exists at path
     */
    public function __invoke($template, $targetTheme = null)
    {
        // We need to know where we are running, so we don't get stuck in a loop
        // if invoked from a subtheme:
        $context = array_column(
            debug_backtrace(~DEBUG_BACKTRACE_PROVIDE_OBJECT | DEBUG_BACKTRACE_IGNORE_ARGS, 10),
            'file'
        );
        $paths = $this->templatePathStack->getPaths();

        // rewind to fix problems with multiple invokes
        $paths->rewind();
        // skip current theme
        $paths->next();

        while (
            $paths->current() &&
            (
                // Skip the file if it doesn't exist:
                !file_exists($paths->current() . $template) ||
                // Skip the file if it was used to call this helper (no infinite loops!):
                in_array($paths->current() . $template, $context) ||
                // Skip the file if i tis not part of the target theme:
                (!empty($targetTheme) && !str_ends_with($paths->current(), "$targetTheme/templates/"))
            )
        ) {
            $paths->next();
        }
        if ($paths->current() == null) {
            throw new \Exception('not found in parent themes: ' . $template);
        }
        return $paths->current() . $template;
    }
}
