<?php

/**
 * Account menu.
 *
 * PHP version 8
 *
 * Copyright (C) Moravian library 2024.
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
 * @package  Navigation
 * @author   Josef Moravec <josef.moravec@mzk.cz>
 * @author   Aleksi Peebles <aleksi.peebles@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */

namespace VuFind\Navigation;

use Laminas\Http\PhpEnvironment\Request;
use Laminas\Mvc\Application;
use Symfony\Component\Yaml\Yaml;
use VuFind\Auth\ILSAuthenticator;
use VuFind\Auth\Manager;
use VuFind\Config\AccountCapabilities;
use VuFind\Db\Entity\UserEntityInterface;
use VuFind\DigitalContent\OverdriveConnector;
use VuFind\Exception\ILS as ILSException;
use VuFind\Http\RouteHelper;
use VuFind\I18n\Translator\TranslatorAwareInterface;
use VuFind\I18n\Translator\TranslatorAwareTrait;
use VuFind\ILS\Connection;
use VuFind\Role\PermissionManager;
use VuFind\Section\PageRegion;
use VuFind\Section\SectionServiceInterface;

use function array_key_exists;
use function count;
use function in_array;

/**
 * Account menu.
 *
 * @category VuFind
 * @package  Navigation
 * @author   Josef Moravec <josef.moravec@mzk.cz>
 * @author   Aleksi Peebles <aleksi.peebles@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
class AccountMenu extends AbstractMenu implements TranslatorAwareInterface
{
    use TranslatorAwareTrait;

    /**
     * Constructor.
     *
     * @param SectionServiceInterface $sectionService      Section service
     * @param array                   $sectionConfig       Section configuration
     * @param array                   $config              Main configuration
     * @param Request                 $request             Request
     * @param Application             $application         Application
     * @param RouteHelper             $routeHelper         Route helper
     * @param PermissionManager       $permissionManager   Permission manager
     * @param AccountCapabilities     $accountCapabilities Account capabilities
     * @param Manager                 $authManager         Authentication manager
     * @param Connection              $ilsConnection       ILS connection
     * @param ILSAuthenticator        $ilsAuthenticator    ILS authenticator
     * @param ?OverdriveConnector     $overdriveConnector  Overdrive connector
     */
    public function __construct(
        SectionServiceInterface $sectionService,
        array $sectionConfig,
        array $config,
        Request $request,
        Application $application,
        RouteHelper $routeHelper,
        PermissionManager $permissionManager,
        protected AccountCapabilities $accountCapabilities,
        protected Manager $authManager,
        protected Connection $ilsConnection,
        protected ILSAuthenticator $ilsAuthenticator,
        protected ?OverdriveConnector $overdriveConnector
    ) {
        if (isset($sectionConfig['MenuItems'])) {
            // backward compatibility for outdated legacy AccountMenu configurations
            $default = static::getDefaultMenuConfig();
            $default['Account']['MenuItems'] = $sectionConfig['MenuItems'];
            $sectionConfig = $default;
        }
        $this->addRequiredSettings(
            [
                'label',
                'MenuItems',
            ],
            self::GROUP_CONTEXT
        );
        $this->addRequiredSettings(
            [
                'label',
                'route',
                'url',
                'template',
            ],
            self::ITEM_CONTEXT
        );
        $this->addLocalizableSettings(
            [
                'url',
            ],
            self::ITEM_CONTEXT
        );
        parent::__construct(
            $sectionService,
            $sectionConfig,
            $config,
            $request,
            $application,
            $routeHelper,
            $permissionManager
        );
    }

    /**
     * Is the setting required?
     *
     * The optional context and context key parameters are used to evaluate if a
     * conditionally required setting is required. If context is omitted returns
     * true for both required and conditionally required settings.
     *
     * @param string               $setting    Setting key
     * @param array<string, mixed> $context    Setting keys and values to be used in evaluation (optional)
     * @param string               $contextKey Key identifying the context (optional)
     *
     * @return bool
     */
    public function isRequiredSetting(
        string $setting,
        array $context = [],
        string $contextKey = self::DEFAULT_CONTEXT
    ): bool {
        if ($contextKey === self::ITEM_CONTEXT) {
            // Conditional requirement checks.
            $diff = array_diff(['route', 'url', 'template'], [$setting]);
            if (count($diff) === 2) {
                // Setting is one of the three. If one of the two other settings
                // exists then this setting is optional.
                return count(array_intersect($diff, array_keys($context))) === 0;
            }
            if ($setting === 'label' && array_key_exists('template', $context)) {
                // Label is not required when a template setting exists.
                return false;
            }
        }
        return parent::isRequiredSetting($setting, $context, $contextKey);
    }

    /**
     * Return context variables that can be used to render the section.
     *
     * @param PageRegion|string $pageRegion Page region in which the section is used (optional)
     *
     * @return ?array Context variables, or null if section should not be rendered
     */
    public function getSectionContext(PageRegion|string $pageRegion = PageRegion::Default): ?array
    {
        if (
            null === ($context = parent::getSectionContext($pageRegion))
            || $pageRegion === PageRegion::MenuTabs
        ) {
            return $context;
        }
        if ($pageRegion === PageRegion::Sidebar) {
            $context['sidebarAttributes'] = [
                'id' => 'myresearch-sidebar',
                'aria-label' => $this->translate('account_menu_label'),
            ];
        }
        // set items for legacy backward compatibility, might be removed in future releases
        $context['items'] = $this->getMenu()['Account']['MenuItems'] ?? [];
        return $context;
    }

    /**
     * Get menu tabs for the current request.
     *
     * @return array Tab items under 'submenuItems' key, or empty array if no tabs
     *
     * @todo Implement tabs as submenuItems in AccountMenu.yaml
     */
    public function getCurrentTabs(): array
    {
        if (!isset($this->currentTabs)) {
            $this->currentTabs = [];
            $tabForCurrentRouteFound = false;
            $tabs = $this->accountCapabilities->getUserContentTabs();
            foreach ($tabs as $tab => $title) {
                if ("$tab-userlist" === $this->routeMatch?->getMatchedRouteName()) {
                    $tabForCurrentRouteFound = true;
                    break;
                }
            }
            if (!$tabForCurrentRouteFound) {
                return $this->currentTabs;
            }
            $submenuItems = [];
            foreach ($tabs as $tab => $title) {
                $submenuItems[] = [
                    'name' => $tab,
                    'label' => $title,
                    'route' => $tab . '-userlist',
                    'idPrefix' => 'user-content-',
                ];
            }
            $this->currentTabs['submenuItems'] = $submenuItems;
        }
        return $this->currentTabs;
    }

    /**
     * Get parent path for the currently active item.
     *
     * @return array URIs of menu items in the path
     *
     * @todo Refactor after tabs implemented as submenuItems in AccountMenu.yaml
     */
    public function getActiveItemParentPath(): array
    {
        if (!isset($this->activeItemParentPath) && !empty($this->getCurrentTabs())) {
            $this->activeItemParentPath = [$this->routeHelper->getUrlFromRoute('myresearch-usercontent')];
        }
        return $this->activeItemParentPath ?? [];
    }

    /**
     * Get default menu configuration.
     *
     * @return array
     */
    public static function getDefaultMenuConfig(): array
    {
        $yaml = <<<YAML
            Account:
              label: Your Account
              id: acc-menu-acc-header
              navAttributes:
                class: myresearch-menu
              class: account-menu
              MenuItems:
                - name: favorites
                  label: saved_items
                  route: lists-allitems
                  icon: user-favorites
                  checkMethod: checkFavorites

                - name: checkedout
                  label: Checked Out Items
                  route: checkouts-list
                  icon: user-checked-out
                  status: true
                  checkMethod: checkCheckedout

                - name: historicloans
                  label: Loan History
                  route: checkouts-history
                  icon: user-loan-history
                  checkMethod: checkHistoricloans

                - name: holds
                  label: Holds and Recalls
                  route: holds-list
                  icon: user-holds
                  status: true
                  checkMethod: checkHolds

                - name: storageRetrievalRequests
                  label: Storage Retrieval Requests
                  route: storageretrievalrequests-list
                  icon: user-storage-retrievals
                  status: true
                  checkMethod: checkStorageRetrievalRequests

                - name: ILLRequests
                  label: Interlibrary Loan Requests
                  route: illrequests-list
                  icon: user-ill-requests
                  status: true
                  checkMethod: checkILLRequests

                - name: fines
                  label: Fines
                  route: fines-list
                  status: true
                  checkMethod: checkFines
                  iconMethod: finesIcon

                - name: profile
                  label: Profile
                  route: account-profile
                  icon: profile

                - name: librarycards
                  label: Library Cards
                  route: librarycards-home
                  icon: barcode
                  checkMethod: checkLibraryCards

                - name: dgcontent
                  label: Overdrive Content
                  route: overdrive-mycontent
                  icon: overdrive
                  checkMethod: checkOverdrive

                - name: history
                  label: Search History
                  route: searchhistory-list
                  icon: search
                  checkMethod: checkHistory

                - name: usercontent
                  label: user_content
                  route: account-usercontent
                  icon: user-content
                  checkMethod: checkUserContent

                - name: logout
                  label: Log Out
                  route: account-logout
                  icon: sign-out
                  checkMethod: checkLogout

            Lists:
              label: Your Lists
              id: acc-menu-lists-header
              checkMethod: checkUserlistMode
              MenuItems:
                - template: account/menu-mylists.phtml
                  icon: user-list

                - name: newlist
                  label: Create a List
                  route: editList
                  routeParams:
                    id: NEW
                  icon: ui-add
            YAML;
        return Yaml::parse($yaml);
    }

    /**
     * Check whether to show favorites item.
     *
     * @return bool
     */
    public function checkFavorites(): bool
    {
        return $this->accountCapabilities->getListSetting();
    }

    /**
     * Check whether to show checkedout item.
     *
     * @return bool
     */
    public function checkCheckedout(): bool
    {
        return $this->checkIlsCapability('getMyTransactions');
    }

    /**
     * Check whether to show historicloans item.
     *
     * @return bool
     */
    public function checkHistoricloans(): bool
    {
        return $this->checkIlsFunction('getMyTransactionHistory');
    }

    /**
     * Check whether to show holds item.
     *
     * @return bool
     */
    public function checkHolds(): bool
    {
        return $this->checkIlsCapability('getMyHolds');
    }

    /**
     * Check whether to show storageRetrievalRequests item.
     *
     * @return bool
     */
    public function checkStorageRetrievalRequests(): bool
    {
        return $this->checkIlsFunction('StorageRetrievalRequests');
    }

    /**
     * Check whether to show ILLRequests item.
     *
     * @return bool
     */
    public function checkILLRequests(): bool
    {
        return $this->checkIlsFunction('ILLRequests');
    }

    /**
     * Check whether to show fines item.
     *
     * @return bool
     */
    public function checkFines(): bool
    {
        return $this->checkIlsCapability('getMyFines');
    }

    /**
     * Check whether to show librarycards item.
     *
     * @return bool
     */
    public function checkLibraryCards(): bool
    {
        return $this->isIlsOnline() && $this->getUser()
            && $this->accountCapabilities->libraryCardsEnabled();
    }

    /**
     * Check whether to show overdrive item.
     *
     * @return bool
     */
    public function checkOverdrive(): bool
    {
        return $this->overdriveConnector?->isContentActive() ?? false;
    }

    /**
     * Check whether to show searchhistory item.
     *
     * @return bool
     */
    public function checkHistory(): bool
    {
        return $this->accountCapabilities->getSavedSearchSetting() === 'enabled';
    }

    /**
     * Check whether to show logout item.
     *
     * @return bool
     */
    public function checkLogout(): bool
    {
        return (bool)$this->getUser();
    }

    /**
     * Check whether to show user lists.
     *
     * @return bool
     */
    public function checkUserlistMode(): bool
    {
        return $this->authManager->getUserObject()
            && ($this->accountCapabilities->getListSetting() !== 'disabled');
    }

    /**
     * Check whether to show user content (comments, ratings, tags).
     *
     * @return bool
     */
    public function checkUserContent(): bool
    {
        return in_array(
            'enabled',
            [
                $this->accountCapabilities->getCommentSetting(),
                $this->accountCapabilities->getRatingSetting(),
                $this->accountCapabilities->getTagSetting(),
            ],
            true
        );
    }

    /**
     * Check ILS connection capability.
     *
     * @param string $capability Name of then ILS method to check
     *
     * @return bool
     */
    protected function checkIlsCapability(string $capability): bool
    {
        return $this->isIlsOnline()
            && $this->ilsConnection->checkCapability($capability, $this->getCapabilityParams());
    }

    /**
     * Check ILS function capability.
     *
     * @param string $function The name of the ILS function to check.
     *
     * @return bool
     */
    protected function checkIlsFunction(string $function): bool
    {
        return $this->isIlsOnline()
            && !empty($this->ilsConnection->checkFunction($function, $this->getCapabilityParams()));
    }

    /**
     * Check whether the ILS connection is available.
     *
     * @return bool
     */
    protected function isIlsOnline(): bool
    {
        return 'ils-none' !== $this->ilsConnection->getOfflineMode();
    }

    /**
     * Get params for checking ILS capability/function.
     *
     * @return array
     */
    protected function getCapabilityParams(): array
    {
        try {
            $patron = $this->getUser() ? $this->ilsAuthenticator->storedCatalogLogin() : false;
        } catch (ILSException) {
            $patron = false;
        }
        return $patron ? compact('patron') : [];
    }

    /**
     * Get authenticated user.
     *
     * @return ?UserEntityInterface Object if user is logged in, null otherwise.
     */
    protected function getUser(): ?UserEntityInterface
    {
        return $this->authManager->getUserObject();
    }

    /**
     * Create icon name for fines item.
     *
     * @return string
     */
    public function finesIcon(): string
    {
        return 'currency-' . strtolower($this->config['Site']['defaultCurrency'] ?? 'usd');
    }
}
