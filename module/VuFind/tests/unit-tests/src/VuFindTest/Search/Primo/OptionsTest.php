<?php

/**
 * Primo Search Object Options Test.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2026.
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
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest\Search\Primo;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use VuFind\Search\Primo\Options;

/**
 * Primo Search Object Options Test.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class OptionsTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\ConfigRelatedServicesTrait;

    /**
     * Data provider for testHighlighting().
     *
     * @return Generator
     */
    public static function highlightingProvider(): Generator
    {
        yield 'enabled' => [true];
        yield 'disabled' => [false];
        yield 'default' => [null];
    }

    /**
     * Test configuration of highlighting.
     *
     * @param ?bool $config Highlighting config setting (null for no config, to test default)
     *
     * @return void
     */
    #[DataProvider('highlightingProvider')]
    public function testHighlighting(?bool $config): void
    {
        $configs = $config == null ? [] : ['Primo' => ['General' => ['highlighting' => $config]]];
        $options = new Options($this->getMockConfigManager($configs));
        $this->assertSame($config ?? false, $options->highlightEnabled());
    }
}
