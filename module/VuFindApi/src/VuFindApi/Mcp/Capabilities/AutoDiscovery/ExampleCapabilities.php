<?php

/**
 * Example capabilities provider for Model Context Protocol (MCP).
 * See the AutoDiscovery section in ModelContextProtocol.yaml for how
 * to automatically include any capabilities defined in this folder.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2025.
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
 * @package  Mcp
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindApi\Mcp\Capabilities\AutoDiscovery;

use Mcp\Server\Capability\Attribute\McpTool;

/**
 * Example capabilities provider for Model Context Protocol (MCP).
 * See the AutoDiscovery section in ModelContextProtocol.yaml for how
 * to automatically include any capabilities defined in this folder.
 *
 * @category VuFind
 * @package  Mcp
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class ExampleCapabilities
{
    /**
     * Add two numbers.  It's AI-powered magic!
     *
     * @param int $a One of those super interesting numbers
     * @param int $b A second really fantastic number
     *
     * @return int An even more amazing number that magically combines the first two!!!
     */
    #[McpTool]
    public function add(int $a, int $b): int
    {
        return $a + $b;
    }
}
