<?php

/**
 * Console command: expire access tokens.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2020.
 * Copyright (C) The National Library of Finland 2022.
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

use Symfony\Component\Console\Attribute\AsCommand;
use VuFind\Db\Service\AccessTokenServiceInterface;
use VuFind\Db\Service\Feature\DeleteExpiredInterface;
use VuFind\ServiceManager\Factory\Autowire;

/**
 * Console command: expire access tokens.
 *
 * @category VuFind
 * @package  Console
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
#[AsCommand(
    name: 'util/expire_access_tokens'
)]
class ExpireAccessTokensCommand extends AbstractExpireCommand
{
    /**
     * Constructor.
     *
     * @param AccessTokenServiceInterface&DeleteExpiredInterface $service Service on which to expire rows
     * @param ?string                                            $name    The name of the command
     */
    public function __construct(
        #[Autowire(container: \VuFind\Db\Service\PluginManager::class)]
        AccessTokenServiceInterface $service,
        ?string $name = null
    ) {
        parent::__construct($service, $name);
    }

    /**
     * Help description for the command.
     *
     * @var string
     */
    protected $commandDescription = 'Database access_token table cleanup';

    /**
     * Label to use for rows in help messages.
     *
     * @var string
     */
    protected $rowLabel = 'access tokens';
}
