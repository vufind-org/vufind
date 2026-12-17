<?php

/**
 * Combined search searchbox action.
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
 * @package  Action
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */

namespace VuFind\Action\Combined;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use VuFind\ActionHelper\RedirectHelper;

/**
 * Combined search searchbox action.
 *
 * @category VuFind
 * @package  Action
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
class SearchboxAction extends AbstractCombinedSearchAndResultsAction
{
    /**
     * Process the combined search box.
     *
     * @param ServerRequestInterface $request  Server request
     * @param ResponseInterface      $response Response
     */
    public function action(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $parts = explode(':', $this->getQueryParam('type'), 2);
        [$type, $target] = [$parts[0], $parts[1] ?? ''];
        $redirectHelper = $this->getHelper(RedirectHelper::class);
        switch ($type) {
            case 'VuFind':
                $subParts = explode('|', $target, 2);
                [$fullSearchClassId, $type] = [$subParts[0], $subParts[1] ?? ''];
                [$searchClassId] = explode(':', $fullSearchClassId);
                $params = $request->getQueryParams();
                $params['type'] = $type;

                // Disable retained filters if we are switching classes!
                $activeClass = $this->getQueryParam('activeSearchClassId');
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
                $route = $this->searchOptionsPluginManager->get($searchClassId)->getSearchAction();
                return $redirectHelper->redirectToRoute($response, $route, queryParams: $params);
            case 'External':
                $lookfor = $this->getQueryParam('lookfor');
                $finalTarget = (!str_contains($target, '%%lookfor%%'))
                    ? $target . urlencode($lookfor)
                    : str_replace('%%lookfor%%', urlencode($lookfor), $target);
                return $redirectHelper->redirectToUrl($response, $finalTarget);
            default:
                // If parameters are completely missing, redirect to home instead
                // of throwing an error; this is possibly a misbehaving crawler that
                // followed the SearchBox URL without passing any parameters.
                if (empty($type) && empty($target)) {
                    return $redirectHelper->redirectToRoute($response, 'home');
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
        return $this->configManager->getConfigArray('config')['SearchTabsFilters'][$fullSearchClassId]
            ?? $this->configManager->getConfigArray('combined')[$fullSearchClassId]['filter']
            ?? [];
    }

    /**
     * Normalize a field:value filter string so that quoted and unquoted values compare equal.
     *
     * @param string $filter Filter string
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
     */
    protected function hiddenFiltersMatchCombinedTarget(string $searchClassId, array $hiddenFilters): bool
    {
        if (empty($hiddenFilters)) {
            return false;
        }
        $submitted = array_map($this->normalizeHiddenFilter(...), $hiddenFilters);
        $searchboxConfig = $this->configManager->getConfigArray('searchbox');
        $settings = $searchboxConfig['CombinedHandlers'] ?? [];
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
}
