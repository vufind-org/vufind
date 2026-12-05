<?php

/**
 * Abstract base class for search actions.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2010.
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
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Juha Luoma <juha.luoma@helsinki.fi>
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:controllers Wiki
 */

namespace VuFind\Action\Search;

use Exception;
use Laminas\Session\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Ramsey\Uuid\Uuid;
use VuFind\Action\AbstractTemplateRenderingAction;
use VuFind\Action\BackendIdInterface;
use VuFind\Action\CheckEnabledInterface;
use VuFind\Action\SearchClassIdInterface;
use VuFind\ActionHelper\FlashMessagesHelper;
use VuFind\ActionHelper\RedirectHelper;
use VuFind\Application\CurrentContext;
use VuFind\Config\ConfigManager;
use VuFind\ContentBlock\BlockLoader;
use VuFind\Db\Entity\SearchEntityInterface;
use VuFind\Db\Entity\UserEntityInterface;
use VuFind\Db\Service\PluginManager as DbServicePluginManager;
use VuFind\Db\Service\SearchServiceInterface;
use VuFind\Exception\ConfigException;
use VuFind\Exception\Forbidden as ForbiddenException;
use VuFind\Recommend\PluginManager as RecommendPluginManager;
use VuFind\Record\Router as RecordRouter;
use VuFind\Search\Base\Results;
use VuFind\Search\History as SearchHistory;
use VuFind\Search\Memory as SearchMemory;
use VuFind\Search\Options\PluginManager as SearchOptionsPluginManager;
use VuFind\Search\RecommendListener;
use VuFind\Search\Results\PluginManager as ResultsPluginManager;
use VuFind\Search\ResultScroller;
use VuFind\Search\SearchNormalizer;
use VuFind\Search\SearchRunner;
use VuFind\ServiceManager\Factory\Autowire;
use VuFind\Session\SessionContainerRegistry;
use VuFind\Solr\Utils as SolrUtils;
use VuFind\View\Helper\Root\ResultFeed;
use VuFindTheme\ThemeInfo;

use function array_key_exists;
use function array_search;
use function count;
use function in_array;
use function intval;
use function is_array;

/**
 * Abstract base class for search actions.
 *
 * @category VuFind
 * @package  Action
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Juha Luoma <juha.luoma@helsinki.fi>
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:plugins:controllers Wiki
 */
abstract class AbstractSearchAndResultsAction extends AbstractTemplateRenderingAction implements
    BackendIdInterface,
    CheckEnabledInterface,
    SearchClassIdInterface
{
    /**
     * Maximum length for the array saving temporary search ids in the session.
     *
     * @var int
     */
    public const MAX_TEMP_SEARCH_IDS = 100;

    /**
     * Search backend to use.
     *
     * @var ?string
     */
    protected ?string $backendId = null;

    /**
     * Search class to use.
     *
     * @var ?string
     */
    protected ?string $searchClassId = null;

    /**
     * Should we save searches to history?
     *
     * @var bool
     */
    protected bool $saveToHistory = true;

    /**
     * Should we remember the search for breadcrumb purposes?
     *
     * @var bool
     */
    protected bool $rememberSearch = true;

    /**
     * Should we check the config that the backend is enabled?
     */
    protected bool $checkEnabled = false;

    /**
     * Session data.
     *
     * @var Container
     */
    protected Container $session;

    /**
     * Constructor.
     *
     * @param SearchRunner               $searchRunner               Search runner
     * @param ResultsPluginManager       $resultsPluginManager       Search results plugin manager
     * @param ResultScroller             $resultScroller             Result scroller
     * @param RecommendPluginManager     $recommendPluginManager     Recommendation plugin manager
     * @param SearchMemory               $searchMemory               Search memoy
     * @param BlockLoader                $blockLoader                Content block loader
     * @param ConfigManager              $configManager              Configuration manager
     * @param RecordRouter               $recordRouter               Record router
     * @param string                     $sessionId                  Session ID
     * @param SearchServiceInterface     $searchService              Search service
     * @param ?UserEntityInterface       $currentUser                Current user
     * @param SearchNormalizer           $searchNormalizer           Search normalize
     * @param ResultFeed                 $resultFeedHelper           Result feed view helper
     * @param ThemeInfo                  $themeInfo                  Theme info
     * @param SearchHistory              $searchHistory              Search history
     * @param SearchOptionsPluginManager $searchOptionsPluginManager Search options plugin manager
     * @param SessionContainerRegistry   $registry                   Registry for session containers
     */
    public function __construct(
        protected SearchRunner $searchRunner,
        protected ResultsPluginManager $resultsPluginManager,
        protected ResultScroller $resultScroller,
        protected RecommendPluginManager $recommendPluginManager,
        protected SearchMemory $searchMemory,
        protected BlockLoader $blockLoader,
        protected ConfigManager $configManager,
        protected RecordRouter $recordRouter,
        #[Autowire(container: CurrentContext::class, service: 'SessionId')]
        protected string $sessionId,
        #[Autowire(container: DbServicePluginManager::class)]
        protected SearchServiceInterface $searchService,
        #[Autowire(container: CurrentContext::class, service: 'CurrentUser')]
        protected ?UserEntityInterface $currentUser,
        protected SearchNormalizer $searchNormalizer,
        #[Autowire(container: 'ViewHelperManager')]
        protected ResultFeed $resultFeedHelper,
        protected ThemeInfo $themeInfo,
        protected SearchHistory $searchHistory,
        protected SearchOptionsPluginManager $searchOptionsPluginManager,
        protected SessionContainerRegistry $registry,
    ) {
        parent::__construct();
        $this->session = $registry->get('AbstractSearchAndResultsAction_Helper');
    }

    /**
     * Get backend identifier.
     *
     * @return string
     */
    public function getBackendId(): string
    {
        if (null === $this->backendId) {
            throw new ConfigException('Backend ID not properly configured.');
        }
        return $this->backendId;
    }

    /**
     * Set backend identifier.
     *
     * @param string $id Backend identifier
     *
     * @return static
     */
    public function setBackendId(string $id): static
    {
        $this->backendId = $id;
        return $this;
    }

    /**
     * Get search class identifier.
     *
     * @return string
     */
    public function getSearchClassId(): string
    {
        // Return backend id if search class id is not set:
        return $this->searchClassId ?? $this->backendId;
    }

    /**
     * Set search class identifier.
     *
     * @param string $id Search class identifier
     *
     * @return static
     */
    public function setSearchClassId(string $id): static
    {
        $this->searchClassId = $id;
        return $this;
    }

    /**
     * Get "check enabled" flag.
     *
     * @return bool
     */
    public function getCheckEnabled(): bool
    {
        return $this->checkEnabled;
    }

    /**
     * Set "check enabled" flag.
     *
     * @param bool $checkEnabled Check enabled?
     *
     * @return static
     */
    public function setCheckEnabled(bool $checkEnabled): static
    {
        $this->checkEnabled = true;
        return $this;
    }

    /**
     * Check that everything is in order for the action to be executed.
     *
     * This method is executed in the very beginning of the action invocation before any permission checks etc.
     * It is meant for technical checks such as route-based configuration being correctly applied.
     * It may return a suitable response or throw an exception if there are issues.
     *
     * @param ServerRequestInterface $request  Request
     * @param ResponseInterface      $response Response
     *
     * @return ?ResponseInterface
     */
    protected function validateActionConfig(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ?ResponseInterface {
        if ($result = parent::validateActionConfig($request, $response)) {
            return $result;
        }

        if (null === $this->backendId && null === $this->searchClassId) {
            $actionId = $request->getAttribute('action-id') ?? '<unknown>';
            $routeMatch = $request->getAttribute('route-match');
            $routeName = $routeMatch?->getMatchedRouteName() ?? '<unknown>';
            $routeParams = $routeMatch?->getParams() ?? [];
            throw new ConfigException(
                "backendId or searchClassId not properly configured for action $actionId, route $routeName (params "
                . var_export($routeParams, true) . ')'
            );
        }

        if ($this->checkEnabled) {
            $config = $this->configManager->getConfigArray($this->getSearchClassId());
            if (!($config['General']['enabled'] ?? false)) {
                throw new ForbiddenException($this->getSearchClassId() . ' is not enabled');
            }
        }

        return null;
    }

    /**
     * Render search home page.
     *
     * @return ResponseInterface
     */
    protected function renderHomePage(): ResponseInterface
    {
        $blocks = $this->blockLoader->getFromSearchClassId($this->getSearchClassId());
        return $this->renderTemplate(
            $this->request,
            $this->response,
            $this->createTemplateParams(compact('blocks'))
        );
    }

    /**
     * Render advanced search page.
     *
     * @param ?callable $setupCallback Optional callback for setting up additional template parameters
     *
     * @return ResponseInterface
     */
    protected function renderAdvancedSearch(?callable $setupCallback = null): ResponseInterface
    {
        $options = $this->getOptionsForClass();
        if ($options->getAdvancedSearchAction() === null) {
            throw new \Exception('Advanced search not supported.');
        }

        // Handle request to edit existing saved search:
        // 'edit' query parameter is added for legacy template support; we use intval to ensure that
        // the correct type is passed to restoreAdvancedSearch.
        $saved = null;
        $searchId = intval($this->getQueryParam('sid') ?? $this->getQueryParam('edit') ?? 0);

        // Get a temporary search id.
        $tempSearchId = $this->getTempSearchId($searchId);
        // If needed and possible, get the search id from the temporary search id.
        if ($searchId === 0) {
            $tempSearchIds = $this->session->tempSearchIds ?? [];
            $searchId = $tempSearchIds[$tempSearchId] ?? 0;
        }

        if ($searchId > 0) {
            $saved = $this->restoreAdvancedSearch($searchId);
        }

        // If we have default filters, set them up as a fake "saved" search
        // to properly populate special controls on the advanced screen.
        if (!$saved && count($options->getDefaultFilters()) > 0) {
            $saved = $this->resultsPluginManager->get($this->getSearchClassId());
            $saved->getParams()->initFromRequest([]);
        }

        $templateParams = $this->createTemplateParams(compact('options', 'saved'));
        $templateParams['tempSearchId'] = $tempSearchId;
        if ($setupCallback) {
            $templateParams = $setupCallback($templateParams);
        }

        return $this->renderTemplate($this->request, $this->response, $templateParams);
    }

    /**
     * Perform a search and render the results.
     *
     * @param ServerRequestInterface $request       Server request
     * @param ResponseInterface      $response      Response
     * @param ?callable              $setupCallback Optional setup callback that overrides the default one
     *
     * @return ResponseInterface
     */
    protected function renderSearchResults(
        ServerRequestInterface $request,
        ResponseInterface $response,
        ?callable $setupCallback = null
    ): ResponseInterface {
        // Handle saved search requests:
        $savedId = $this->getQueryParam('saved');
        if ($savedId !== null) {
            return $this->redirectToSavedSearch((int)$savedId);
        }

        try {
            $templateParams
                = $this->getSearchResultsTemplateParams($request, $this->getSearchClassId(), $setupCallback);
        } catch (\VuFindSearch\Backend\Exception\DeepPagingException $e) {
            return $this->redirectToLegalSearchPage(
                $request->getQueryParams() + $request->getParsedBody(),
                $e->getLegalPage()
            );
        }

        // For page parameter being out of results list, we want to redirect to correct page
        $page = $templateParams['params']->getPage();
        $totalResults = $templateParams['results']->getResultTotal();
        $limit = $templateParams['params']->getLimit();
        $lastPage = $limit ? ceil($totalResults / $limit) : 1;
        if ($totalResults > 0 && $page > $lastPage) {
            $queryParams = $templateParams['request'];
            $queryParams['page'] = $lastPage;
            return $this->getHelper(RedirectHelper::class)->redirectToRoute(
                $this->response,
                $templateParams['params']->getOptions()->getSearchAction(),
                queryParams: $queryParams
            );
        }

        // If a "jumpto" parameter is set, deal with that now:
        if ($jump = $this->processJumpTo($templateParams['results'])) {
            return $jump;
        }

        // Remember the current URL as the last search.
        $this->rememberSearch($templateParams['results']);

        // Add to search history:
        if ($this->saveToHistory) {
            $this->saveSearchToHistory($templateParams['results']);
        }

        // Associate the temporary search id with the search id.
        $sid = $templateParams['results']->getSearchId();
        $tempSearchId = $this->getTempSearchId($sid);
        $tempSearchIds = $this->session->tempSearchIds ?? [];
        if (array_key_exists($tempSearchId, $tempSearchIds)) {
            $tempSearchIds[$tempSearchId] = $sid;
            $this->session->tempSearchIds = $tempSearchIds;
        }

        // Jump to only result, if configured:
        if ($jump = $this->processJumpToOnlyResult($templateParams['results'])) {
            return $jump;
        }

        // Special case: If we're in RSS view, we need to render differently:
        if (isset($templateParams['params']) && $templateParams['params']?->getView() == 'rss') {
            return $this->getRssSearchResponse($templateParams);
        }

        // Set up results scroller:
        if ($templateParams['results']->getOptions()->resultScrollerActive()) {
            $this->resultScroller->init($templateParams['results']);
        }

        return $this->renderTemplate($request, $response, $templateParams);
    }

    /**
     * Get template params for rendering search results.
     *
     * @param ServerRequestInterface $request       Server request
     * @param string                 $searchClassId Search class id
     * @param ?callable              $setupCallback Optional setup callback that overrides the default one
     *
     * @return array
     */
    protected function getSearchResultsTemplateParams(
        ServerRequestInterface $request,
        string $searchClassId,
        ?callable $setupCallback = null
    ): array {
        $templateParams = $this->createTemplateParams();
        $config = $this->configManager->getConfigArray($this->getOptionsForClass()->getFacetsIni());
        $templateParams['multiFacetsSelection'] = static::getMultiSelectionValueFromConfig($config);
        $extraErrors = [];

        // Send both GET and POST variables to search class:
        $templateParams['request'] = $request->getQueryParams() + $request->getParsedBody();

        $lastView = $this->searchMemory->retrieveLastSetting($searchClassId, 'view');
        $templateParams['results'] = $results = $this->searchRunner->run(
            $templateParams['request'],
            $searchClassId,
            $setupCallback ?: $this->getSearchSetupCallback($request),
            $lastView
        );
        $templateParams['params'] = $results->getParams();

        // If we received an EmptySet back, that indicates that the real search
        // failed due to some kind of syntax error, and we should display a
        // warning to the user; otherwise, we should proceed with normal post-search
        // processing.
        if ($results instanceof \VuFind\Search\EmptySet\Results) {
            $templateParams['parseError'] = true;
        } else {
            foreach ($results->getErrors() as $error) {
                try {
                    $this->getHelper(FlashMessagesHelper::class)->addErrorMessage($error);
                } catch (\Exception $e) {
                    // The flash messenger will throw an exception if session writes are disabled,
                    // which will happen in combined search AJAX requests. For that situation, we'll
                    // pass error messages through to the template so they can still be displayed.
                    $extraErrors[] = $error;
                }
            }
        }

        // Schedule options for footer tools
        $templateParams['scheduleOptions'] = $this->searchHistory->getScheduleOptions();
        $templateParams['saveToHistory'] = $this->saveToHistory;

        // Add extra errors, if necessary:
        if ($extraErrors) {
            $templateParams['extraErrors'] = $extraErrors;
        }

        return $templateParams;
    }

    /**
     * Returns a list of all items associated with one facet for the lightbox.
     *
     * Parameters:
     * facet        The facet to retrieve
     * searchParams Facet search params from $results->getUrlQuery()->getParams()
     *
     * @return ResponseInterface
     */
    public function renderFacetList(): ResponseInterface
    {
        $this->disableSessionWrites();  // avoid session write timing bug
        // Get results
        $results = $this->resultsPluginManager->get($this->getSearchClassId());
        $params = $results->getParams();
        $params->initFromRequest($this->request->getQueryParams());
        // Get parameters
        $facet = $this->getQueryParam('facet', '');
        $contains = $this->getQueryParam('contains', '');
        $page = (int)$this->getQueryParam('facetpage', '1');
        // Has the request been sent in an AJAX context?
        $ajax = (int)$this->getQueryParam('ajax', 0);
        $urlBase = $this->getQueryParam('urlBase', '');
        $searchAction = $this->getQueryParam('searchAction')
            ?? $this->routeHelper->getUrlFromRoute($params->getOptions()->getSearchAction());
        // $urlBase and $searchAction should be relative URLs; if there is an
        // absolute URL passed in, this may be a sign of malicious activity and
        // we should fail.
        if (str_contains($urlBase . $searchAction, '://')) {
            throw new \Exception('Unexpected absolute URL found.');
        }
        $options = $results->getOptions();
        $facetSortOptions = $options->getFacetSortOptions($facet);
        $sort = $this->getQueryParam('facetsort');
        if ($sort === null || !in_array($sort, array_keys($facetSortOptions))) {
            $sort = empty($facetSortOptions)
                ? 'count'
                : current(array_keys($facetSortOptions));
        }
        $config = $this->configManager->getConfigArray($options->getFacetsIni());
        $limit = $config['Results_Settings']['lightboxLimit'] ?? 50;
        $limit = (int)$this->getQueryParam('facetlimit', $limit);
        if (!empty($contains)) {
            $params->setFacetContains($contains);
            $params->setFacetContainsIgnoreCase(true);
        }
        $facets = $results->getPartialFieldFacets(
            [$facet],
            false,
            $limit,
            $sort,
            $page,
            $this->getQueryParam('facetop', 'AND') === 'OR'
        );
        $list = $facets[$facet]['data']['list'] ?? [];
        $facetLabel = $params->getFacetLabel($facet);

        $templateParams = [
            'contains' => $contains,
            'data' => $list,
            'exclude' => intval($this->getQueryParam('facetexclude', '0')),
            'facet' => $facet,
            'facetLabel' => $facetLabel,
            'operator' => $this->getQueryParam('facetop', 'AND'),
            'page' => $page,
            'results' => $results,
            'anotherPage' => $facets[$facet]['more'] ?? '',
            'sort' => $sort,
            'sortOptions' => $facetSortOptions,
            'baseUriExtra' => $this->getQueryParam('baseUriExtra'),
            'active' => $sort,
            'key' => $sort,
            'urlBase' => $urlBase,
            'searchAction' => $searchAction,
            'multiFacetsSelection' => static::getMultiSelectionValueFromConfig($config),
        ];
        $templateParams['delegateParams'] = $templateParams;
        return $this->renderTemplate(
            $this->request,
            $this->response,
            $this->createTemplateParams($templateParams),
            $ajax ? 'search/facet-list-content' : 'search/facet-list'
        );
    }

    /**
     * Create an array of template parameters.
     *
     * @param array $params Parameters to pass to template renderer.
     *
     * @return array
     */
    protected function createTemplateParams(array $params = []): array
    {
        $params['searchClassId'] = $this->getSearchClassId();
        $params['saved'] ??= null;
        return $params;
    }

    /**
     * Given a saved search ID, redirect the user to the appropriate place.
     *
     * @param int $id ID from search history
     *
     * @return ResponseInterface
     */
    protected function redirectToSavedSearch(int $id): ResponseInterface
    {
        $search = $this->retrieveSearchSecurely($id);
        if (empty($search)) {
            // User is trying to view a saved search from another session (deliberate or expired) or associated with
            // another user.
            throw new \Exception('Attempt to access invalid search ID');
        }

        // If we got this far, the user is allowed to view the search, so we can deminify it to a new object.
        $savedSearch = $search->getSearchObject()?->deminify($this->resultsPluginManager);
        if (!$savedSearch) {
            throw new Exception("Problem getting search object from search {$search->getId()}.");
        }

        // Now redirect to the URL associated with the saved search; this simplifies problems caused by mixing different
        // classes of search object, and it also prevents the user from ever landing on a "?saved=xxxx" URL, which may
        // not persist beyond the current session. (We want all searches to be persistent and bookmarkable).
        return $this->getHelper(RedirectHelper::class)->redirectToRoute(
            $this->response,
            $savedSearch->getOptions()->getSearchAction(),
            queryParams: $savedSearch->getUrlQuery()->getParamArray()
        );
    }

    /**
     * Store the URL of the provided search (if appropriate).
     *
     * @param Results $results Search results object
     *
     * @return void
     */
    protected function rememberSearch(Results $results): void
    {
        // Only save search URL if the property tells us to...
        if ($this->rememberSearch) {
            $searchUrl = $this->getRouteHelper()->getUrlFromRoute(
                $results->getOptions()->getSearchAction(),
                queryParams: $results->getUrlQuery()->getParamArray()
            );
            $this->searchMemory->rememberSearch($searchUrl, $results->getSearchId());
        }

        // Always save search parameters, since these are namespaced by search class ID.
        $this->searchMemory->rememberParams($results->getParams());
    }

    /**
     * Get active recommendation module settings.
     *
     * @param ServerRequestInterface $request Current request
     *
     * @return array
     */
    protected function getActiveRecommendationSettings(ServerRequestInterface $request): array
    {
        // Enable recommendations unless explicitly told to disable them:
        $all = ['top', 'side', 'noresults', 'bottom'];
        $noRecommend = $request->getQueryParams()['noRecommend'] ?? '';
        if (in_array($noRecommend, [1, '1', 'true', true], true)) {
            return [];
        } elseif (in_array($noRecommend, [0, '0', 'false', false], true)) {
            return $all;
        }
        return array_diff(
            $all,
            array_map('trim', explode(',', strtolower($noRecommend)))
        );
    }

    /**
     * Get a callback for setting up a search (or null if callback is unnecessary).
     *
     * @param ServerRequestInterface $request Current request
     *
     * @return ?callable
     */
    protected function getSearchSetupCallback(ServerRequestInterface $request): ?callable
    {
        // Setup callback to attach listener if appropriate:
        if (!($activeRecommendations = $this->getActiveRecommendationSettings($request))) {
            return null;
        }

        $override = $request->getQueryParams()['recommendOverride'] ?? null;

        // Retrieve recommend settings from params object:
        return function ($runner, $params, $searchId) use ($activeRecommendations, $override): void {
            $listener = new RecommendListener($this->recommendPluginManager, $searchId);
            $config = [];
            $rawConfig = $params->getOptions()->getRecommendationSettings($params->getSearchHandler());
            foreach ($rawConfig as $key => $value) {
                if (in_array($key, $activeRecommendations)) {
                    $config[$key] = $value;
                }
            }

            // Special case: override recommend settings through parameter (used by combined search)
            if (is_array($override)) {
                $config = array_merge($config, $override);
            }

            $listener->setConfig($config);
            $listener->attach($runner->getEventManager()->getSharedManager());
        };
    }

    /**
     * If the search backend has thrown a "deep paging" exception, we should show a flash message and redirect the user
     * to a legal page.
     *
     * @param array $request Incoming request parameters
     * @param int   $page    Legal page number
     *
     * @return mixed
     */
    protected function redirectToLegalSearchPage(array $request, int $page)
    {
        if (($request['page'] ?? 0) <= $page) {
            throw new \Exception('Unrecoverable deep paging error.');
        }
        $request['page'] = $page;
        $this->getHelper(FlashMessagesHelper::class)->addErrorMessage(
            [
                'msg' => 'deep_paging_failure',
                'tokens' => ['%%page%%' => $page],
            ]
        );
        return $this->getHelper(RedirectHelper::class)
            ->redirectToUrl($this->response, '?' . http_build_query($request));
    }

    /**
     * Support method for renderSearchResults() -- return the search results reformatted as an RSS feed.
     *
     * @param $templateParams Template parameters
     *
     * @return ResponseInterface
     */
    protected function getRssSearchResponse(array $templateParams): ResponseInterface
    {
        // Build the RSS feed:
        $feed = ($this->resultFeedHelper)($templateParams['results']);
        $writer = new \Laminas\Feed\Writer\Renderer\Feed\Rss($feed);
        $writer->render();

        // Apply XSLT if we can find a relevant file:
        $themeHits = $this->themeInfo->findInThemes('assets/xsl/rss.xsl');
        if ($themeHits) {
            $xsl = $this->routeHelper->getUrlFromRoute('home') . 'themes/'
                . $themeHits[0]['theme'] . '/' . $themeHits[0]['relativeFile'];
            $writer->getElement()->parentNode->insertBefore(
                $writer->getDomDocument()->createProcessingInstruction(
                    'xml-stylesheet',
                    'type="text/xsl" href="' . $xsl . '"'
                ),
                $writer->getElement()
            );
        }

        // Format the response:
        $response = $this->response;
        $response = $response->withAddedHeader('Content-Type', 'text/xml');
        $response->getBody()->write($writer->saveXml());
        return $response;
    }

    /**
     * Get the value multiFacetsSelection from the config.
     *
     * @param array $config The config containing multiFacetsSelection
     *
     * @return string
     */
    protected static function getMultiSelectionValueFromConfig(array $config): string
    {
        $multiFacetsSelection = $config['Results_Settings']['multiFacetsSelection'] ?? 'false';
        return match ($multiFacetsSelection) {
            true, '1' => 'true',
            false, '', '0' => 'false',
            default => $multiFacetsSelection,
        };
    }

    /**
     * Process the jumpto parameter -- either redirect to a specific record, or ignore the parameter and return null.
     *
     * @param Results $results Search results object.
     *
     * @return ?ResponseInterface
     */
    protected function processJumpTo(Results $results): ?ResponseInterface
    {
        // Missing/invalid parameter?  Ignore it:
        $jumpto = $this->getQueryParam('jumpto');
        if (empty($jumpto) || !is_numeric($jumpto)) {
            return null;
        }

        $recordList = $results->getResults();
        return isset($recordList[$jumpto - 1])
            ? $this->getRedirectForRecord($recordList[$jumpto - 1])
            : null;
    }

    /**
     * Process jump to record if there is only one result.
     *
     * @param Results $results Search results object.
     *
     * @return ?ResponseInterface
     */
    protected function processJumpToOnlyResult(Results $results): ?ResponseInterface
    {
        // If jumpto is explicitly disabled (set to false, e.g. by combined search), we should NEVER jump to a result
        // regardless of other factors.
        $jumpto = $this->getQueryParam('jumpto', '1');
        if (
            $jumpto
            && ($this->configManager->getConfigArray('config')['Record']['jump_to_single_search_result'] ?? false)
            && $results->getResultTotal() === 1
            && $recordList = $results->getResults()
        ) {
            return $this->getRedirectForRecord(
                reset($recordList),
                ['sid' => $results->getSearchId()]
            );
        }

        return null;
    }

    /**
     * Get a redirection response to a single record (or null if a redirect is impossible/inappropriate).
     *
     * @param \VuFind\RecordDriver\AbstractBase $record      Record driver
     * @param array                             $queryParams Any query parameters
     *
     * @return ?ResponseInterface
     */
    protected function getRedirectForRecord(
        \VuFind\RecordDriver\AbstractBase $record,
        array $queryParams = []
    ): ?ResponseInterface {
        $details = $this->recordRouter->getTabRouteDetails($record);
        return $this->getHelper(RedirectHelper::class)->redirectToRoute(
            $this->response,
            $details['route'],
            $details['params'],
            array_merge_recursive(
                $details['options']['query'] ?? [],
                $queryParams
            )
        );
    }

    /**
     * Get a saved search, enforcing user ownership. Returns row if found, null
     * otherwise.
     *
     * @param int $searchId Primary key value
     *
     * @return ?SearchEntityInterface
     */
    protected function retrieveSearchSecurely(int $searchId): ?SearchEntityInterface
    {
        return $this->searchService->getSearchByIdAndOwner($searchId, $this->sessionId, $this->currentUser);
    }

    /**
     * Save a search to the history in the database.
     *
     * @param Results $results Search results
     *
     * @return void
     */
    protected function saveSearchToHistory(Results $results): void
    {
        $this->searchNormalizer->saveNormalizedSearch($results, $this->sessionId, $this->currentUser?->getId());
    }

    /**
     * Get the requested search object or add a flash message indicating why the operation failed.
     *
     * @param int $searchId ID value of a saved advanced search.
     *
     * @return ?Results Restored search object if found, null otherwise.
     */
    protected function restoreAdvancedSearch(int $searchId): ?Results
    {
        // Look up search in database and fail if it is not found:
        $search = $this->retrieveSearchSecurely($searchId);
        if (empty($search)) {
            $this->getHelper(FlashMessagesHelper::class)->addErrorMessage('advSearchError_notFound');
            return null;
        }

        // Restore the full search object:
        $savedSearch = $search->getSearchObject()?->deminify($this->resultsPluginManager);
        if (!$savedSearch) {
            throw new Exception("Problem getting search object from search {$search->getId()}.");
        }

        // Fail if this is not the right type of search:
        if ($savedSearch->getParams()->getSearchType() !== 'advanced') {
            try {
                $savedSearch->getParams()->convertToAdvancedSearch();
            } catch (\Exception $ex) {
                $this->getHelper(FlashMessagesHelper::class)->addErrorMessage('advSearchError_notAdvanced');
                return null;
            }
        }

        return $savedSearch;
    }

    /**
     * Get the current settings for the specified range facet, if it is set:
     *
     * @param array    $fields      Fields to check
     * @param string   $type        Type of range to include in return value
     * @param ?Results $savedSearch Saved search object (null if none)
     *
     * @return array
     */
    protected function getRangeSettings(array $fields, string $type, ?Results $savedSearch = null): array
    {
        $parts = [];

        foreach ($fields as $field) {
            // Default to blank strings:
            $from = $to = '';

            // Check to see if there is an existing range in the search object:
            if ($savedSearch) {
                $filters = $savedSearch->getParams()->getRawFilters();
                foreach ($filters[$field] ?? [] as $current) {
                    if ($range = SolrUtils::parseRange($current)) {
                        $from = $range['from'] == '*' ? '' : $range['from'];
                        $to = $range['to'] == '*' ? '' : $range['to'];
                        $savedSearch->getParams()
                            ->removeFilter($field . ':' . $current);
                        break;
                    }
                }
            }

            // Send back the settings:
            $parts[] = [
                'field' => $field,
                'type' => $type,
                'values' => [$from, $to],
            ];
        }

        return $parts;
    }

    /**
     * Get the range facet configurations from the specified config section and filter them appropriately.
     *
     * @param string $config  Name of config file
     * @param string $section Configuration section to check
     * @param array  $filter  List of fields to include (if empty, all fields will be returned)
     *
     * @return array
     */
    protected function getRangeFieldList(string $config, string $section, array $filter): array
    {
        $config = $this->configManager->getConfigArray($config);
        $fields = $config['SpecialFacets'][$section] ?? [];

        if (!empty($filter)) {
            $fields = array_intersect($fields, $filter);
        }

        return $fields;
    }

    /**
     * Get the current settings for the date range facets, if set:
     *
     * @param ?Results $savedSearch Saved search object (null if none)
     * @param string   $config      Name of config file
     * @param array    $filter      List of fields to include (if empty, all fields will be returned)
     *
     * @return array
     */
    protected function getDateRangeSettings(
        ?Results $savedSearch = null,
        string $config = 'facets',
        array $filter = []
    ): array {
        $fields = $this->getRangeFieldList($config, 'dateRange', $filter);
        return $this->getRangeSettings($fields, 'date', $savedSearch);
    }

    /**
     * Get the current settings for the full date range facets, if set:
     *
     * @param ?Results $savedSearch Saved search object (null if none)
     * @param string   $config      Name of config file
     * @param array    $filter      List of fields to include (if empty, all fields will be returned)
     *
     * @return array
     */
    protected function getFullDateRangeSettings(
        ?Results $savedSearch = null,
        string $config = 'facets',
        array $filter = []
    ): array {
        $fields = $this->getRangeFieldList($config, 'fullDateRange', $filter);
        return $this->getRangeSettings($fields, 'fulldate', $savedSearch);
    }

    /**
     * Get the current settings for the generic range facets, if set:
     *
     * @param ?Results $savedSearch Saved search object (null if none)
     * @param string   $config      Name of config file
     * @param array    $filter      List of fields to include (if empty, all fields will be returned)
     *
     * @return array
     */
    protected function getGenericRangeSettings(
        ?Results $savedSearch = null,
        string $config = 'facets',
        array $filter = []
    ): array {
        $fields = $this->getRangeFieldList($config, 'genericRange', $filter);
        return $this->getRangeSettings($fields, 'generic', $savedSearch);
    }

    /**
     * Get the current settings for the numeric range facets, if set:
     *
     * @param ?Results $savedSearch Saved search object (false if none)
     * @param string   $config      Name of config file
     * @param array    $filter      List of fields to include (if empty, all fields will be returned)
     *
     * @return array
     */
    protected function getNumericRangeSettings(
        ?Results $savedSearch = null,
        string $config = 'facets',
        array $filter = []
    ): array {
        $fields = $this->getRangeFieldList($config, 'numericRange', $filter);
        return $this->getRangeSettings($fields, 'numeric', $savedSearch);
    }

    /**
     * Get all active range facets:
     *
     * @param array    $specialFacets Special facet setting (in parsed format)
     * @param ?Results $savedSearch   Saved search object (null if none)
     * @param string   $config        Name of config file
     *
     * @return array
     */
    protected function getAllRangeSettings(
        array $specialFacets,
        ?Results $savedSearch = null,
        string $config = 'facets'
    ): array {
        $result = [];
        if (isset($specialFacets['daterange'])) {
            $dates = $this->getDateRangeSettings(
                $savedSearch,
                $config,
                $specialFacets['daterange']
            );
            $result = array_merge($result, $dates);
        }
        if (isset($specialFacets['fulldaterange'])) {
            $fulldates = $this->getFullDateRangeSettings(
                $savedSearch,
                $config,
                $specialFacets['fulldaterange']
            );
            $result = array_merge($result, $fulldates);
        }
        if (isset($specialFacets['genericrange'])) {
            $generic = $this->getGenericRangeSettings(
                $savedSearch,
                $config,
                $specialFacets['genericrange']
            );
            $result = array_merge($result, $generic);
        }
        if (isset($specialFacets['numericrange'])) {
            $numeric = $this->getNumericRangeSettings(
                $savedSearch,
                $config,
                $specialFacets['numericrange']
            );
            $result = array_merge($result, $numeric);
        }
        return $result;
    }

    /**
     * Parse the "special facets" setting.
     *
     * @param string $specialFacets Unparsed string
     *
     * @return array
     */
    protected function parseSpecialFacetsSetting(string $specialFacets): array
    {
        // Parse the special facets into a more useful format:
        $parsed = [];
        foreach (explode(',', $specialFacets) as $current) {
            $parts = explode(':', $current);
            $key = array_shift($parts);
            $parsed[$key] = $parts;
        }
        return $parsed;
    }

    /**
     * Process the checkbox setting from special facets.
     *
     * @param array    $params      Parameters to the checkbox setting
     * @param ?Results $savedSearch Saved search object (null if none)
     *
     * @return array
     */
    protected function processAdvancedCheckboxes(array $params, ?Results $savedSearch = null): array
    {
        // Set defaults for missing parameters:
        $config = $params[0] ?? 'facets';
        $section = $params[1] ?? 'CheckboxFacets';

        // Load config file:
        $config = $this->configManager->getConfigArray($config);

        // Process checkbox settings in config:
        $flipCheckboxes = false;
        if (str_starts_with($section, '~')) { // reverse flag
            $section = substr($section, 1);
            $flipCheckboxes = true;
        }
        $checkboxFacets = ($section && isset($config[$section])) ? $config[$section] : [];
        if ($flipCheckboxes) {
            $checkboxFacets = array_flip($checkboxFacets);
        }

        // Reformat for convenience:
        $formatted = [];
        foreach ($checkboxFacets as $filter => $desc) {
            $current = compact('desc', 'filter');
            $current['selected'] = $savedSearch && $savedSearch->getParams()->hasFilter($filter);
            // We don't want to double-display checkboxes on advanced search, so if they are checked, we should remove
            // them from the object to prevent display in the "other filters" area.
            if ($current['selected']) {
                $savedSearch->getParams()->removeFilter($filter);
            }
            $formatted[] = $current;
        }

        return $formatted;
    }

    /**
     * Get proper options file for search class.
     *
     * @return \VuFind\Search\Base\Options
     */
    protected function getOptionsForClass(): \VuFind\Search\Base\Options
    {
        return $this->searchOptionsPluginManager->get($this->getSearchClassId());
    }

    /**
     * Create a new temporary search id, save it into the session, and return it to be used as a parameter.
     *
     * @param int $searchId search id or 0
     *
     * @return string
     */
    protected function createTempSearchId(int $searchId): string
    {
        $tempSearchIds = $this->session->tempSearchIds ?? [];
        // Use a UUID as opposed to an incremented counter so that a user bookmarking the Advanced search home page
        // and using it in another session will not see values of a previous search.
        $tempSearchId = Uuid::uuid4()->toString();
        // Before adding a new temporary search id, truncate the array if it is too large
        if (count($tempSearchIds) >= self::MAX_TEMP_SEARCH_IDS) {
            array_splice($tempSearchIds, 0, (int)(count($tempSearchIds) / 2));
        }
        // If the search id is not given, the value will be changed when it is created.
        $tempSearchIds[$tempSearchId] = $searchId === 0 ? null : $searchId;
        $this->session->tempSearchIds = $tempSearchIds;
        return $tempSearchId;
    }

    /**
     * Return a provided temporary search id query parameter, assuming it is valid,
     * or a temporary search id matching the given search id, if any.
     * Return a new temporary search id if none is found.
     *
     * @param int $searchId search id or 0
     *
     * @return string
     */
    protected function getTempSearchId(int $searchId): string
    {
        // Try to use a provided temporary search id.
        $tempSearchId = $this->getQueryParam('tempSearchId');
        // Discard if it is invalid or unknown.
        $tempSearchIds = $this->session->tempSearchIds ?? [];
        if (
            $tempSearchId !== null
            && (
                !Uuid::isValid($tempSearchId)
                || !array_key_exists($tempSearchId, $tempSearchIds)
            )
        ) {
            $tempSearchId = null;
        }
        // If a search id is given, look for a matching temporary search id.
        if ($tempSearchId === null && $searchId > 0) {
            $key = array_search($searchId, $tempSearchIds);
            if ($key !== false) {
                $tempSearchId = $key;
            }
        }
        // If we still don't have a temporary search id, create a new one and save it in the session.
        // We need a temporary search id even if there is a search id
        // (because otherwise we might come back to an old search instead of the last edited one).
        if ($tempSearchId === null) {
            $tempSearchId = $this->createTempSearchId($searchId);
        }
        return $tempSearchId;
    }
}
