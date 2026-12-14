<?php

/**
 * Console command: check configuration.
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
 * @package  Console
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindConsole\Command\Util;

use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use VuFind\Config\ConfigManagerInterface;
use VuFind\Config\ConfigSettingCaseChecker;
use VuFind\Config\Feature\ExplodeSettingTrait;
use VuFind\Search\BackendManager;
use VuFind\ServiceManager\Factory\Autowire;

use function in_array;

/**
 * Copyright (C) The National Library of Finland 2026.
 *
 * @category VuFind
 * @package  Console
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
#[AsCommand(
    name: 'util/check_config',
    description: 'Configuration check'
)]
class CheckConfigCommand extends Command
{
    use ExplodeSettingTrait;

    /**
     * Constructor.
     *
     * @param ContainerInterface       $serviceManager Service manager
     * @param ConfigManagerInterface   $configManager  Configuration manager
     * @param ConfigSettingCaseChecker $caseChecker    Configuration setting character case checker
     * @param ?string                  $name           The name of the command; passing null means it must be set in
     * configure()
     */
    #[Autowire]
    public function __construct(
        protected ContainerInterface $serviceManager,
        protected ConfigManagerInterface $configManager,
        protected ConfigSettingCaseChecker $caseChecker,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    /**
     * Configure the command.
     *
     * @return void
     */
    protected function configure()
    {
        $this->setHelp('Check the configuration for issues with pluggable components.');
    }

    /**
     * Run the command.
     *
     * @param InputInterface  $input  Input object
     * @param OutputInterface $output Output object
     *
     * @return int 0 for success
     */
    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ($this->caseChecker->getMappings() as $configName => $mappings) {
            $config = $this->configManager->getConfig($configName);
            $output->writeln("<info>Checking settings in configuration: $configName</info>");
            foreach ($mappings['settings'] ?? [] as $sectionName => $settings) {
                foreach ($settings as $settingName => $rules) {
                    foreach ($rules as $rule) {
                        if (
                            !($pluginManagerClass = $rule['pluginManager'] ?? null)
                            || !($values = $config[$sectionName][$settingName] ?? null)
                        ) {
                            continue;
                        }
                        try {
                            // Special case for BackendRegistry:
                            if (in_array('BackendRegistry', $rule['special'] ?? [])) {
                                $backendManager = $this->serviceManager->get(BackendManager::class);
                                $pluginManager = $backendManager->getBackendRegistry();
                            } else {
                                $pluginManager = $this->serviceManager->get($pluginManagerClass);
                            }
                            if ($delimiter = $rule['delimiter'] ?? null) {
                                $values = $this->explodeSetting($values, 'trim', $delimiter);
                            }
                            $split = $rule['split'] ?? null;
                            foreach ((array)$values as $value) {
                                $plugin = $split ? explode($split, $value)[0] : $value;
                                $pluginManager->get($plugin);
                            }
                            $output->writeln("  <info>$sectionName/$settingName: OK</info>");
                        } catch (\Exception $e) {
                            $output->writeln(
                                "  <error>$sectionName/$settingName: " . OutputFormatter::escape((string)$e)
                                . '</error>'
                            );
                        }
                    }
                }
            }
        }
        return self::SUCCESS;
    }
}
