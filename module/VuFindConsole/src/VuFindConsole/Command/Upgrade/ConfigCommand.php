<?php

/**
 * Console command: configuration upgrader.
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
 * @package  Console
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindConsole\Command\Upgrade;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use VuFind\Config\Upgrade;
use VuFind\Config\Version;
use VuFind\ServiceManager\Factory\Autowire;

/**
 * Console command: configuration upgrader.
 *
 * @category VuFind
 * @package  Console
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
#[AsCommand(
    name: 'upgrade/config',
    description: 'Configuration upgrader'
)]
class ConfigCommand extends Command
{
    /**
     * Constructor.
     *
     * @param Upgrade $upgrader Configuration upgrader
     * @param ?string $name     The name of the command; passing null means it must be set in configure()
     */
    #[Autowire]
    public function __construct(
        protected Upgrade $upgrader,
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
        $this->setHelp('Upgrade the configuration.')
            ->addOption(
                'dry-run',
                null,
                InputOption::VALUE_NONE,
                'Check configuration and report any changes without actually changing anything'
            );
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
        $dryRun = (bool)$input->getOption('dry-run');
        if ($dryRun) {
            $output->writeln('Dry run -- No changes will be made');
            $this->upgrader->setWriteMode(false);
        }
        try {
            $this->upgrader->run(Version::getBuildVersion());
        } catch (\Exception $e) {
            $output->writeln((string)$e);
            return self::FAILURE;
        }
        foreach ($this->upgrader->getWarnings() as $warning) {
            $output->writeln($warning);
        }
        if (!$dryRun) {
            $output->writeln('Configuration upgrade successful! Please review your configurations.');
            $output->writeln(
                'The automatic update process sometimes re-enables disabled settings and removes comments.'
            );
            $output->writeln('Backups of your old configurations have been created for comparison purposes.');
        } else {
            $this->reportChanges($output);
        }
        return self::SUCCESS;
    }

    /**
     * Output a report of changes to configurations.
     *
     * @param OutputInterface $output Output object
     *
     * @return void
     */
    protected function reportChanges(OutputInterface $output): void
    {
        $oldConfigs = $this->upgrader->getOldConfigs();
        $newConfigs = $this->upgrader->getNewConfigs();
        $upgradedConfigs = $this->upgrader->getUpgradedConfigs();
        // Skip configs that would not actually be upgraded:
        $oldConfigs = array_intersect_key($oldConfigs, array_flip($upgradedConfigs));
        $newConfigs = array_intersect_key($newConfigs, array_flip($upgradedConfigs));
        if (!$oldConfigs && !$newConfigs) {
            $output->writeln('<info>No changes required</info>');
            return;
        }
        foreach ($newConfigs as $file => $newConfig) {
            if (
                (null === ($oldConfig = $oldConfigs[$file] ?? null))
                || (!$oldConfig && $newConfig)
            ) {
                $output->writeln("<info>Configuration added: $file</info>");
                continue;
            }
            $output->writeln("<info>Comparing configuration: $file</info>");
            $changes = false;
            foreach ($newConfig as $sectionName => $settings) {
                if (!isset($oldConfig[$sectionName])) {
                    $changes = true;
                    $output->writeln("Section added: $sectionName");
                    continue;
                }
                $currentSetting = null;
                foreach ($settings as $settingName => $newValue) {
                    $oldValue = $oldConfig[$sectionName][$settingName] ?? null;
                    if ($oldValue !== $newValue) {
                        $changes = true;
                        if ($currentSetting !== $settingName) {
                            $output->writeln("<fg=cyan>$sectionName/$settingName:</>");
                            $output->writeln('');
                            $currentSetting = $settingName;
                        }
                        $output->writeln('Old value:');
                        $output->writeln(var_export($oldValue, true));
                        $output->writeln('New value:');
                        $output->writeln(var_export($newValue, true));
                        $output->writeln('');
                    }
                }
            }
            foreach (array_keys($oldConfig) as $sectionName) {
                if (!isset($newConfig[$sectionName])) {
                    $output->writeln("Section removed: $sectionName");
                    $changes = true;
                }
            }
            if (!$changes) {
                $output->writeln('No changes');
            }
        }
        foreach (array_diff(array_keys($oldConfigs), array_keys($newConfigs)) as $deleted) {
            $output->writeln("<info>Configuration removed: $deleted</info>");
        }
    }
}
