<?php

/**
 * Container for session settings, allowing those settings to be configured
 * "just in case" they are needed, without invoking the heavy weight of
 * instantiating the session itself. See \VuFind\Session\ManagerFactory for
 * details on the use of this object.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2016.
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
 * @package  Session_Handlers
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFind\Session;

use Laminas\Session\ManagerInterface;

use function is_callable;

/**
 * Container for session settings, allowing those settings to be configured
 * "just in case" they are needed, without invoking the heavy weight of
 * instantiating the session itself. See \VuFind\Session\ManagerFactory for
 * details on the use of this object.
 *
 * @category VuFind
 * @package  Session_Handlers
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class Settings
{
    /**
     * Have session writes been disabled?
     *
     * @var bool
     */
    protected $disableWrite = false;

    /**
     * Session manager (if instantiated).
     *
     * @var ManagerInterface
     */
    protected $manager = null;

    /**
     * Disable session writes after this point in time.
     *
     * @return void
     */
    public function disableWrite()
    {
        // Set the flag
        $this->disableWrite = true;

        // We can't completely close any session because we need to be able to access existing data in session
        // containers, but if the session manager is already instantiated, try to disable writes in the save handler so
        // that it doesn't actually write anything:
        if (null !== $this->manager) {
            $saveHandler = $this->manager->getSaveHandler();
            if (!is_callable([$saveHandler, 'disableWrites'])) {
                throw new \Exception(
                    'Session save handler ' . $saveHandler::class . ' does not implement the disableWrites method'
                );
            }
            $saveHandler->disableWrites();
        }
    }

    /**
     * Have session writes been disabled?
     *
     * @return bool
     */
    public function isWriteDisabled()
    {
        return $this->disableWrite;
    }

    /**
     * Set a session manager instance.
     *
     * @param ManagerInterface $sessionManager Session manager
     *
     * @return Settings
     */
    public function setSessionManager(ManagerInterface $sessionManager)
    {
        $this->manager = $sessionManager;
        return $this;
    }
}
