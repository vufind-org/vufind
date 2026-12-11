<?php

/**
 * Combined Search Controller.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2010.
 * Copyright (C) The National Library of Finland 2024.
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
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */

namespace VuFind\Controller;

use Laminas\ServiceManager\ServiceLocatorInterface;
use VuFind\Config\Config;
use VuFind\Search\SearchRunner;

use function count;
use function in_array;
use function intval;
use function is_array;

/**
 * Redirects the user to the appropriate default VuFind action.
 *
 * @category VuFind
 * @package  Controller
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
class CombinedController extends AbstractSearch implements \Psr\Log\LoggerAwareInterface
{
    use \VuFind\Log\LoggerAwareTrait;
    use AjaxResponseTrait;

    /**
     * Constructor.
     *
     * @param ServiceLocatorInterface $sm Service locator
     */
    public function __construct(ServiceLocatorInterface $sm)
    {
        $this->searchClassId = 'Combined';
        parent::__construct($sm);
    }

    /**
     * Home action.
     *
     * @return mixed
     */
    public function homeAction()
    {
        // We need to load blocks differently in this controller since it
        // doesn't follow the usual configuration pattern.
        $blocks = $this->getService(\VuFind\ContentBlock\BlockLoader::class)
            ->getFromConfig('combined');
        return $this->createViewModel(compact('blocks'));
    }

    /**
     * Single result action (used for AJAX).
     *
     * @return mixed
     */
    public function resultAction()
    {
        $this->disableSessionWrites();  // avoid session write timing bug

        // Turn off search memory -- not relevant in this context:
        $this->getSearchMemory()->disable();

        // Validate configuration:
        $sectionId = $this->params()->fromQuery('id');
        $optionsManager = $this->getService(\VuFind\Search\Options\PluginManager::class);
        $combinedOptions = $optionsManager->get('combined');
        $tabConfig = $combinedOptions->getTabConfig();
        if (!isset($tabConfig[$sectionId])) {
            throw new \Exception('Illegal ID');
        }
        [$searchClassId] = explode(':', $sectionId);

        // Retrieve results:
        $currentOptions = $optionsManager->get($searchClassId);
        [$controller, $action]
            = explode('-', $currentOptions->getSearchAction());
        $settings = $tabConfig[$sectionId];

        $this->adjustQueryForSettings(
            $settings,
            $currentOptions->getHandlerForLabel($this->params()->fromQuery('type'))
        );
        $settings['view'] = $this->forwardTo($controller, $action);

        // Should we suppress content due to emptiness?
        if (
            ($settings['hide_if_empty'] ?? false)
            && $settings['view']->results->getResultTotal() <= 0
        ) {
            $html = '';
        } else {
            $viewParams = [
                'searchClassId' => $searchClassId,
                'currentSearch' => $settings,
                'domId' => 'combined_' . str_replace(':', '____', $sectionId),
            ];
            if (!empty($settings['view']->extraErrors)) {
                $viewParams['extraErrors'] = $settings['view']->extraErrors;
            }
            // Render content:
            $html = $this->getViewRenderer()->render(
                'combined/results-list.phtml',
                $viewParams
            );
            // Prepend CSS in case of custom files added by templates:
            $html = ($this->getViewRenderer()->plugin('assetManager'))->outputHeaderAssets() . $html;
        }
        return $this->getAjaxResponse('text/html', $html);
    }

    /**
     * Results action.
     *
     * @return mixed
     */
    public function resultsAction()
    {
        // Set up current request context:
        $request = $this->getRequest()->getQuery()->toArray()
            + $this->getRequest()->getPost()->toArray();
        $results = $this->getService(SearchRunner::class)->run(
            $request,
            'Combined',
            $this->getSearchSetupCallback()
        );

        // Remember the current URL, then disable memory so multi-search results
        // don't overwrite it:
        $this->rememberSearch($results);
        $this->getSearchMemory()->disable();

        // Gather combined results:
        $combinedResults = [];
        $optionsManager = $this->getService(\VuFind\Search\Options\PluginManager::class);
        $combinedOptions = $optionsManager->get('combined');
        // Save the initial type value, since it may get manipulated below:
        $initialType = $this->params()->fromQuery('type');
        foreach ($combinedOptions->getTabConfig() as $current => $settings) {
            [$searchClassId] = explode(':', $current);
            try {
                $currentOptions = $optionsManager->get($searchClassId);
            } catch (\Exception $e) {
                // Prevent errors from any of the combined search results
                // from raising up to the user interface and instead just skip them
                $baseMsg = "Failed get combined options for {$searchClassId}.";
                $shortDetails = $e->getMessage();
                $fullDetails = (string)$e;
                $this->logError(
                    $baseMsg,
                    [
                        'details' => [
                            1 => "$baseMsg $shortDetails",
                            2 => "$baseMsg $shortDetails",
                            3 => "$baseMsg $shortDetails",
                            4 => "$baseMsg $fullDetails",
                            5 => "$baseMsg $fullDetails",
                        ],
                    ]
                );
                continue;
            }
            $this->adjustQueryForSettings(
                $settings,
                $currentOptions->getHandlerForLabel($initialType)
            );
            [$controller, $action]
                = explode('-', $currentOptions->getSearchAction());
            $combinedResults[$current] = $settings;

            // Calculate a unique DOM id for this section of the search results;
            // $searchClassId may contain colons, which must be converted.
            $combinedResults[$current]['domId']
                = 'combined_' . str_replace(':', '____', $current);

            $permissionDenied = isset($settings['permission'])
                && !$this->permission()->isAuthorized($settings['permission']);
            $isAjax = $settings['ajax'] ?? false;
            $combinedResults[$current]['view'] = ($permissionDenied || $isAjax)
                ? $this->createViewModel(['results' => $results])
                : $this->forwardTo($controller, $action);

            // Special case: include appropriate "powered by" message:
            if (strtolower($searchClassId) == 'summon') {
                $this->layout()->poweredBy = 'Powered by Summon™ from Serials '
                    . 'Solutions, a division of ProQuest.';
            }
        }

        // Restore the initial type value to the query to prevent weird behavior:
        $this->getRequest()->getQuery()->type = $initialType;

        // Run the search to obtain recommendations:
        $results->performAndProcessSearch();

        $actualMaxColumns = count($combinedResults);
        $config = $this->getService(\VuFind\Config\ConfigManagerInterface::class)->getConfigArray('combined');
        $columnConfig = intval($config['Layout']['columns'] ?? $actualMaxColumns);
        $columns = min($columnConfig, $actualMaxColumns);
        $placement = $config['Layout']['stack_placement'] ?? 'distributed';
        if (!in_array($placement, ['distributed', 'left', 'right', 'grid'])) {
            $placement = 'distributed';
        }

        // Identify if any modules use include_recommendations_side or
        // include_recommendations_noresults_side.
        $columnSideRecommendations = [];
        $recommendationManager = $this->getService(\VuFind\Recommend\PluginManager::class);
        foreach ($config as $subconfig) {
            foreach (['include_recommendations_side', 'include_recommendations_noresults_side'] as $type) {
                if (is_array($subconfig[$type] ?? false)) {
                    foreach ($subconfig[$type] as $recommendation) {
                        $recommendationModuleName = strtok($recommendation, ':');
                        $recommendationModule = $recommendationManager->get($recommendationModuleName);
                        $columnSideRecommendations[] = str_replace('\\', '_', $recommendationModule::class);
                    }
                }
            }
        }

        // Build view model:
        return $this->createViewModel(
            [
                'columns' => $columns,
                'combinedResults' => $combinedResults,
                'config' => $config,
                'params' => $results->getParams(),
                'placement' => $placement,
                'results' => $results,
                'columnSideRecommendations' => $columnSideRecommendations,
            ]
        );
    }

    /**
     * Action to process the combined search box.
     *
     * @return mixed
     */
    public function searchboxAction()
    {
        $parts = explode(':', $this->params()->fromQuery('type'), 2);
        [$type, $target] = [$parts[0], $parts[1] ?? ''];
        switch ($type) {
            case 'VuFind':
                $subParts = explode('|', $target, 2);
                [$fullSearchClassId, $type] = [$subParts[0], $subParts[1] ?? ''];
                [$searchClassId] = explode(':', $fullSearchClassId);
                $params = $this->getRequest()->getQuery()->toArray();
                $params['type'] = $type;

                // Disable retained filters if we are switching classes!
                $activeClass = $this->params()->fromQuery('activeSearchClassId');
                if ($activeClass != $searchClassId) {
                    unset($params['filter']);
                }
                // We don't need to pass activeSearchClassId forward:
                unset($params['activeSearchClassId']);

                // If we are using a filtered section, apply appropriate filters:
                if ($fullSearchClassId !== $searchClassId) {
                    $params['hiddenFilters'] = $this->getHiddenFiltersForTarget($fullSearchClassId);
                } elseif (
                    $activeClass !== $searchClassId
                    || $this->hiddenFiltersMatchCombinedTarget($searchClassId, (array)($params['hiddenFilters'] ?? []))
                ) {
                    // Clear hidden filters if we are switching classes, or if the user has
                    // explicitly chosen the unfiltered option over a matching filtered one.
                    // Otherwise, the hidden filters came from something the drop-down has no
                    // option for (e.g. a filtered search tab), so we should retain them.
                    unset($params['hiddenFilters']);
                }
                $route = $this->getService(\VuFind\Search\Options\PluginManager::class)
                    ->get($searchClassId)->getSearchAction();
                $base = $this->url()->fromRoute($route);
                return $this->redirect()
                    ->toUrl($base . '?' . http_build_query($params));
            case 'External':
                $lookfor = $this->params()->fromQuery('lookfor');
                $finalTarget = (!str_contains($target, '%%lookfor%%'))
                    ? $target . urlencode($lookfor)
                    : str_replace('%%lookfor%%', urlencode($lookfor), $target);
                return $this->redirect()->toUrl($finalTarget);
            default:
                // If parameters are completely missing, redirect to home instead
                // of throwing an error; this is possibly a misbehaving crawler that
                // followed the SearchBox URL without passing any parameters.
                if (empty($type) && empty($target)) {
                    return $this->redirect()->toRoute('home');
                }
                // If we have a weird value here, report it as an Exception:
                throw new \VuFind\Exception\BadRequest(
                    'Unexpected search type: "' . $type . '".'
                );
        }
    }

    /**
     * Get the hidden filters configured for a filtered search target (e.g. Solr:books).
     *
     * @param string $fullSearchClassId Search class ID with filter suffix
     *
     * @return string[]
     */
    protected function getHiddenFiltersForTarget(string $fullSearchClassId): array
    {
        // Try to find matching filter settings first in [SearchTabsFilters] in config.ini, and then
        // in the combined.ini filters setting.
        $hiddenFilters = $this->getConfigArray()['SearchTabsFilters'][$fullSearchClassId]
            ?? $this->getConfigArray('combined')[$fullSearchClassId]['filter']
            ?? [];
        // Account for all possible configuration formats -- a Config object, an array, or a string:
        return (array)($hiddenFilters instanceof Config ? $hiddenFilters->toArray() : $hiddenFilters);
    }

    /**
     * Normalize a field:value filter string so that quoted and unquoted values compare equal.
     *
     * @param string $filter Filter string
     *
     * @return string
     */
    protected function normalizeHiddenFilter(string $filter): string
    {
        [$field, $value] = explode(':', $filter, 2) + [1 => ''];
        return $field . ':' . trim($value, '"');
    }

    /**
     * Does the combined search drop-down contain a filtered option for the specified search class
     * whose filters are all present in the provided hidden filters? (When this is true, the matching
     * option will have been pre-selected in the drop-down, so a submission of the unfiltered option
     * represents a deliberate choice to remove the filters.) This mirrors the matching logic in
     * \VuFind\View\Helper\Root\SearchBox::getFilteredActiveSearchClass().
     *
     * @param string   $searchClassId Search class ID (without filter suffix)
     * @param string[] $hiddenFilters Hidden filters submitted with the search
     *
     * @return bool
     */
    protected function hiddenFiltersMatchCombinedTarget(string $searchClassId, array $hiddenFilters): bool
    {
        if (empty($hiddenFilters)) {
            return false;
        }
        $submitted = array_map($this->normalizeHiddenFilter(...), $hiddenFilters);
        $settings = $this->getConfigArray('searchbox')['CombinedHandlers'] ?? [];
        foreach ($settings['type'] ?? [] as $i => $type) {
            $target = $settings['target'][$i] ?? '';
            if ($type !== 'VuFind' || !str_starts_with($target, $searchClassId . ':')) {
                continue;
            }
            $configured = array_map($this->normalizeHiddenFilter(...), $this->getHiddenFiltersForTarget($target));
            if (!array_diff($configured, $submitted)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Adjust the query context to reflect the current settings.
     *
     * @param array  $settings   Settings
     * @param string $searchType Override for search handler name
     *
     * @return void
     */
    protected function adjustQueryForSettings($settings, $searchType = null)
    {
        // Apply limit setting, if any:
        $query = $this->getRequest()->getQuery();
        $query->limit = $settings['limit'] ?? null;

        // Disable default filters, if requested:
        if ($settings['disable_default_filters'] ?? false) {
            $query->dfApplied = 1;
        }

        // Apply filters, if any:
        $query->filter = isset($settings['filter'])
            ? (array)$settings['filter'] : null;

        // Apply hidden filters, if any:
        $query->hiddenFilters = isset($settings['hiddenFilter'])
            ? (array)$settings['hiddenFilter'] : null;

        // Apply shards, if any:
        $query->shard = isset($settings['shard'])
            ? (array)$settings['shard'] : null;

        // Reset override to avoid bleed-over from one section to the next!
        $query->recommendOverride = false;

        // Always disable 'jumpto' setting, as it does not make sense to
        // load a record view in the context of combined search.
        $query->jumpto = false;

        // Override the search type:
        $query->type = $searchType;

        // Display or hide top based on include_recommendations setting.
        $recommendOverride = [];
        $noRecommend = [];
        $includeRecommendSetting = $settings['include_recommendations'] ?? false;
        if (is_array($includeRecommendSetting)) {
            $recommendOverride['top'] = $settings['include_recommendations'];
        } elseif (!$includeRecommendSetting) {
            $noRecommend[] = 'top';
        }

        // Display or hide side based on include_recommendations_side setting.
        if (is_array($settings['include_recommendations_side'] ?? false)) {
            $recommendOverride['side'] = $settings['include_recommendations_side'];
        } else {
            $noRecommend[] = 'side';
        }

        // Display or hide no results recommendations, based on
        // include_recommendations_noresults setting (to display them in the bento box) or
        // include_recommendations_noresults_side setting (to display them in the sidebar).
        $includeRecommendNoResultsSetting = $settings['include_recommendations_noresults'] ?? false;
        if (is_array($includeRecommendNoResultsSetting)) {
            $recommendOverride['noresults'] = $settings['include_recommendations_noresults'];
        } elseif (!$includeRecommendNoResultsSetting) {
            $noRecommend[] = 'noresults';
        }

        if (is_array($settings['include_recommendations_noresults_side'] ?? false)) {
            $recommendOverride['noresults_side'] = $settings['include_recommendations_noresults_side'];
        } else {
            $noRecommend[] = 'noresults_side';
        }

        $query->recommendOverride = $recommendOverride;
        $query->noRecommend = count($noRecommend) ? implode(',', $noRecommend) : false;
    }
}
