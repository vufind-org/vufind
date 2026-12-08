<?php

/**
 * Console command: expire OAI resumption tokens.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2020.
 * Copyright (C) The National Library of Finland 2025.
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
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindConsole\Command\Util;

use DateTime;
use DateTimeZone;
use Symfony\Component\Console\Attribute\AsCommand;
use VuFind\Db\Service\Feature\DeleteExpiredInterface;
use VuFind\Db\Service\OaiResumptionServiceInterface;
use VuFind\ServiceManager\Factory\Autowire;

/**
 * Console command: expire OAI resumption tokens.
 *
 * @category VuFind
 * @package  Console
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
#[AsCommand(
    name: 'util/expire_resumption_tokens'
)]
class ExpireOaiResumptionCommand extends AbstractExpireCommand
{
    /**
     * Constructor.
     *
     * @param OaiResumptionServiceInterface&DeleteExpiredInterface $service Service on which to expire rows
     * @param ?string                                              $name    The name of the command
     */
    public function __construct(
        #[Autowire(
            container: \VuFind\Db\Service\PluginManager::class
        )]
        OaiResumptionServiceInterface $service,
        ?string $name = null
    ) {
        parent::__construct($service, $name);
    }

    /**
     * Help description for the command.
     *
     * @var string
     */
    protected $commandDescription = 'Database oai_resumption table cleanup';

    /**
     * Label to use for rows in help messages.
     *
     * @var string
     */
    protected $rowLabel = 'resumption tokens';

    /**
     * Minimum legal age (in days) of rows to delete or null if age isn't applicable.
     *
     * @var int|float|null
     */
    protected $minAge = null;

    /**
     * Convert days to a date threshold.
     *
     * @param float $daysOld Days before now
     *
     * @return DateTime
     */
    protected function getDateThreshold(float $daysOld): DateTime
    {
        return new DateTime('now', new DateTimeZone('UTC'));
    }
}
