<?php

/**
 * Console command: clean up record cache.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2020.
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

namespace VuFindConsole\Command\Util;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use VuFind\Db\Service\RecordServiceInterface;
use VuFind\ServiceManager\Factory\Autowire;

/**
 * Console command: clean up record cache.
 *
 * @category VuFind
 * @package  Console
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
#[AsCommand(
    name: 'util/cleanup_record_cache',
    description: 'Record cache cleaner'
)]
class CleanUpRecordCacheCommand extends Command
{
    /**
     * Constructor.
     *
     * @param RecordServiceInterface $recordService Record database service
     * @param ?string                $name          The name of the command; passing null means it
     * must be set in configure()
     */
    public function __construct(
        #[Autowire(container: \VuFind\Db\Service\PluginManager::class)]
        protected RecordServiceInterface $recordService, 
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
        $this
            ->setHelp('Removes unused cached records from the database.')
            ->setAliases(['util/cleanuprecordcache']);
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
        $count = $this->recordService->cleanup();
        $output->writeln("$count records deleted.");
        return self::SUCCESS;
    }
}
