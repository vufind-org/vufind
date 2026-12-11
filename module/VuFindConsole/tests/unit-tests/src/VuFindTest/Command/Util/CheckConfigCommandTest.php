<?php

/**
 * CheckConfigCommand test.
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
 * @package  Tests
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest\Command\Util;

use Exception;
use Generator;
use Laminas\ServiceManager\PluginManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Tester\CommandTester;
use VuFind\Auth\Database;
use VuFind\Config\ConfigManagerInterface;
use VuFind\Config\ConfigSettingCaseChecker;
use VuFindConsole\Command\Util\CheckConfigCommand;

/**
 * CheckConfigCommand test.
 *
 * @category VuFind
 * @package  Tests
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class CheckConfigCommandTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Data provider for testChecker.
     *
     * @return Generator
     */
    public static function checkerProvider(): Generator
    {
        yield 'success' => [true];
        yield 'failure' => [false];
    }

    /**
     * Test the checker.
     *
     * @param bool $success Test successful check?
     *
     * @return void
     */
    #[DataProvider('checkerProvider')]
    public function testChecker(bool $success): void
    {
        $authPluginManager = $this->createMock(PluginManagerInterface::class);
        if ($success) {
            $authPluginManager->method('get')
                ->with('Database')
                ->willReturn($this->createMock(Database::class));
        } else {
            $authPluginManager->method('get')
                ->with('Database')
                ->willThrowException(new Exception('Simulated failure'));
        }
        $command = $this->getCommand($authPluginManager);
        $commandTester = new CommandTester($command);
        $commandTester->execute([]);
        $this->assertSame(0, $commandTester->getStatusCode());
        $result = $commandTester->getDisplay();
        // Remove stack trace from the result for comparison:
        $result = preg_replace('/(Simulated failure) in.*/', '$1', $result);
        $result = preg_replace('/Stack trace:\n/', '', $result);
        $result = preg_replace('/#\d.*\n/', '', $result);
        $expectedResult = $success ? 'OK' : 'Exception: Simulated failure';
        $this->assertSame(
            <<<EOT
                Checking settings in configuration: Blender
                Checking settings in configuration: Blender2
                Checking settings in configuration: channels
                Checking settings in configuration: combined
                Checking settings in configuration: config
                  Authentication/method: $expectedResult
                Checking settings in configuration: EDS
                Checking settings in configuration: EPF
                Checking settings in configuration: HierarchyDefault
                Checking settings in configuration: HierarchyFlat
                Checking settings in configuration: permissions
                Checking settings in configuration: RecordTabs
                Checking settings in configuration: reserves
                Checking settings in configuration: Search2
                Checking settings in configuration: searches
                Checking settings in configuration: sitemap
                Checking settings in configuration: Summon
                Checking settings in configuration: website

                EOT,
            $result
        );
    }

    /**
     * Get the command class.
     *
     * @param PluginManagerInterface $authPluginManager Preconfigured authentication plugin manager
     *
     * @return CheckConfigCommand
     */
    protected function getCommand(PluginManagerInterface $authPluginManager): CheckConfigCommand
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->method('get')
            ->with(\VuFind\Auth\PluginManager::class)
            ->willReturn($authPluginManager);
        $configManager = $this->createMock(ConfigManagerInterface::class);
        $configManager->method('getConfig')
            ->willReturnCallback(
                function (string $config): array {
                    return 'config' === $config ? [
                        'Authentication' => [
                            'method' => 'Database',
                        ],
                    ] : [];
                }
            );
        $moduleConfig = include APPLICATION_PATH . '/module/VuFind/config/module.config.php';
        $caseChecker = new ConfigSettingCaseChecker($moduleConfig);
        return new CheckConfigCommand($container, $configManager, $caseChecker);
    }
}
