<?php

/**
 * Rate limiter manager.
 *
 * PHP version 8
 *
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
 * @package  Cache
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */

namespace VuFind\RateLimiter;

use Closure;
use Laminas\EventManager\EventInterface;
use Laminas\Mvc\MvcEvent;
use Psr\Log\LoggerAwareInterface;
use VuFind\I18n\Translator\TranslatorAwareInterface;
use VuFind\I18n\Translator\TranslatorAwareTrait;
use VuFind\Log\LoggerAwareTrait;
use VuFind\Net\IpAddressUtils;
use VuFind\RateLimiter\Turnstile\Turnstile;

use function in_array;
use function is_bool;
use function is_string;

/**
 * Rate limiter manager.
 *
 * @category VuFind
 * @package  Cache
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */
class RateLimiterManager implements LoggerAwareInterface, TranslatorAwareInterface
{
    use LoggerAwareTrait;
    use TranslatorAwareTrait;

    /**
     * Turnstile service.
     *
     * @var ?Turnstile
     */
    protected $turnstile = null;

    /**
     * Current event description for logging.
     *
     * @var string
     */
    protected $eventDesc = '??';

    /**
     * Client details for logging.
     *
     * @var string
     */
    protected $clientLogDetails;

    /**
     * Constructor.
     *
     * @param array          $config                     Rate limiter configuration
     * @param string         $clientIp                   Client's IP address
     * @param ?int           $userId                     User ID or null if not logged in
     * @param Closure        $rateLimiterFactoryCallback Rate limiter factory callback
     * @param IpAddressUtils $ipUtils                    IP address utilities
     */
    public function __construct(
        protected array $config,
        protected string $clientIp,
        protected ?int $userId,
        protected Closure $rateLimiterFactoryCallback,
        protected IpAddressUtils $ipUtils
    ) {
        $this->clientLogDetails = "ip:$clientIp";
        if (null !== $userId) {
            $this->clientLogDetails .= " u:$userId";
        }
    }

    /**
     * Set the turnstile service instance.
     *
     * @param Turnstile $turnstile Turnstile service
     *
     * @return void
     */
    public function setTurnstile(Turnstile $turnstile)
    {
        $this->turnstile = $turnstile;
    }

    /**
     * Check if rate limiter is enabled.
     *
     * @return bool|string False if disabled, true if enabled and enforcing,
     * 'report_only' if enabled for logging only (not enforcing the limits)
     */
    public function isEnabled(): bool|string
    {
        $mode = $this->config['General']['enabled'] ?? false;
        return is_bool($mode) ? $mode : (string)$mode;
    }

    /**
     * Check if the given event is allowed.
     *
     * @param EventInterface $event Event
     *
     * @return array Associative array with the following keys:
     *   bool    allow              Whether to allow the request
     *   ?int    requestsRemaining  Remaining requests
     *   ?int    retryAfter         Retry after seconds if limit exceeded
     *   ?int    requestLimit       Current limit
     *   ?string message            Response message if limit reached
     */
    public function check(EventInterface $event): array
    {
        $result = [
            'allow' => true,
            'requestsRemaining' => null,
            'retryAfter' => null,
            'requestLimit' => null,
            'message' => null,
        ];

        if (!$this->isEnabled() || !($event instanceof MvcEvent)) {
            return $result;
        }
        $routeMatch = $event->getRouteMatch();
        $controller = $routeMatch?->getParam('controller') ?? '??';
        $action = ($routeMatch?->getParam('action') ?? '??');
        $this->eventDesc = "$controller/$action";
        if ($this->isAjaxJsonEvent($event)) {
            $req = $event->getRequest();
            $method = $req->getPost('method') ?? $req->getQuery('method');
            $this->eventDesc .= " $method";
        }
        try {
            // Check for a matching policy:
            if (!($policyId = $this->getPolicyIdForEvent($event))) {
                $this->verboseDebug('No policy matches event');
                return $result;
            }
            // We have a policy matching the route, so check rate limiter:
            $limiter = ($this->rateLimiterFactoryCallback)($this->config, $policyId, $this->clientIp, $this->userId);
            $limit = $limiter->consume(1);
            if (
                $limit->isAccepted() &&
                ($this->config['Policies'][$policyId]['turnstileRateLimiterSettings'] ?? false) &&
                $this->turnstile?->isChallengeAllowed($event)
            ) {
                $turnstileLimiter = ($this->rateLimiterFactoryCallback)(
                    $this->config,
                    $policyId,
                    $this->clientIp,
                    $this->userId,
                    'turnstileRateLimiterSettings'
                );
                $turnstileLimit = $turnstileLimiter->consume(1);
            }
            $result = [
                'allow' => true,
                'requestsRemaining' => $limit->getRemainingTokens(),
                'retryAfter' => $limit->getRetryAfter()->getTimestamp() - time(),
                'requestLimit' => $limit->getLimit(),
            ];
            $this->verboseDebug(
                ($limit->isAccepted() ? 'Accepted' : 'Refused')
                . " by policy '$policyId'"
                . ', remaining: ' . $result['requestsRemaining']
                . ', retry-after: ' . $result['retryAfter']
                . ', limit: ' . $result['requestLimit']
            );
            if (isset($turnstileLimit)) {
                $this->verboseDebug(
                    'Turnstile: '
                    . ($turnstileLimit->isAccepted() ? 'Accepted' : 'Refused')
                    . " by policy '$policyId'"
                    . ', remaining: ' . $turnstileLimit->getRemainingTokens()
                    . ', retry-after: ' . $turnstileLimit->getRetryAfter()->getTimestamp() - time()
                    . ', limit: ' . $turnstileLimit->getLimit()
                );
            }

            // Add headers if configured:
            if ($this->config['Policies'][$policyId]['addHeaders'] ?? false) {
                $headers = $event->getResponse()->getHeaders();
                $headers->addHeaders(
                    [
                        'X-RateLimit-Remaining' => $result['requestsRemaining'],
                        'X-RateLimit-Retry-After' => $result['retryAfter'],
                        'X-RateLimit-Limit' => $result['requestLimit'],
                    ]
                );
            }
            if (isset($turnstileLimit) && !$turnstileLimit->isAccepted()) {
                $priorTurnstileResult = $this->turnstile->checkPriorResult($policyId, $this->clientIp);
                if (!$priorTurnstileResult) {
                    $result['allow'] = false;
                    $result['message'] = $this->getTooManyRequestsResponseMessage($event, $result);
                    $result['presentTurnstileChallenge'] = ($priorTurnstileResult === null);
                    if (
                        $result['presentTurnstileChallenge'] &&
                        ($this->config['Policies'][$policyId]['turnstileIgnoredRateLimiterSettings'] ?? false)
                    ) {
                        $turnstileIgnoredLimiter = ($this->rateLimiterFactoryCallback)(
                            $this->config,
                            $policyId,
                            $this->clientIp,
                            $this->userId,
                            'turnstileIgnoredRateLimiterSettings'
                        );
                        $turnstileIgnoredLimit = $turnstileIgnoredLimiter->consume(1);
                        if (!$turnstileIgnoredLimit->isAccepted()) {
                            $this->verboseDebug('Turnstile ignored limit exceeded.');
                            $this->turnstile->setResult($policyId, $this->clientIp, false);
                            $result['presentTurnstileChallenge'] = false;
                        } else {
                            $this->verboseDebug(
                                'Turnstile ignored limit down to ' . $turnstileIgnoredLimit->getRemainingTokens()
                            );
                        }
                    }
                    return $result;
                }
            }
            if ($limit->isAccepted()) {
                return $result;
            }
            $logMsg = "$this->eventDesc: $this->clientLogDetails policy '$policyId' exceeded";
            if ('report_only' === $this->isEnabled() || ($this->config['Policies'][$policyId]['reportOnly'] ?? false)) {
                $this->logWarning("$logMsg (not enforced)");
                return $result;
            }
            $this->logWarning("$logMsg (enforced)");
            $result['allow'] = false;
            $result['message'] = $this->getTooManyRequestsResponseMessage($event, $result);
            return $result;
        } catch (\Exception $e) {
            $this->logError((string)$e);
        }
        // Allow access on failure:
        return $result;
    }

    /**
     * Try to find a policy that matches an event.
     *
     * @param MvcEvent $event Event
     *
     * @return ?string policy id or null if no match
     */
    public function getPolicyIdForEvent(MvcEvent $event): ?string
    {
        if ($this->namesMatch($event->getRouteMatch()?->getParam('controller'), 'Turnstile')) {
            return null;
        }
        $isCrawler = null;
        foreach ($this->config['Policies'] ?? [] as $name => $settings) {
            if (null !== ($loggedIn = $settings['loggedIn'] ?? null)) {
                if ($loggedIn !== ((bool)$this->userId)) {
                    continue;
                }
            }
            if (null !== ($crawler = $settings['crawler'] ?? null)) {
                $isCrawler ??= $this->isCrawlerRequest($event);
                if ($crawler !== $isCrawler) {
                    continue;
                }
            }
            if ($ipRanges = $settings['ipRanges'] ?? null) {
                if (!$this->ipUtils->isInRange($this->clientIp, (array)$ipRanges)) {
                    continue;
                }
            }
            if ($ipRangesExcept = $settings['ipRangesExcept'] ?? null) {
                if ($this->ipUtils->isInRange($this->clientIp, (array)$ipRangesExcept)) {
                    continue;
                }
            }

            if (!($filters = $settings['filters'] ?? null)) {
                return $name;
            }
            foreach ($filters as $filter) {
                if ($this->eventMatchesFilter($event, $filter)) {
                    return $name;
                }
            }
        }
        return null;
    }

    /**
     * Check if an event matches a filter.
     *
     * @param MvcEvent $event  Event
     * @param array    $filter Filter from configuration
     *
     * @return bool
     */
    protected function eventMatchesFilter(MvcEvent $event, array $filter): bool
    {
        $routeMatch = $event->getRouteMatch();
        foreach ($filter as $param => $value) {
            if ('name' === $param) {
                if ($routeMatch?->getMatchedRouteName() !== $value) {
                    return false;
                }
            } elseif (in_array($param, ['params', 'query', 'post'])) {
                $req = $event->getRequest();
                $allParams = match ($param) {
                    'query' => $req->getQuery()->toArray(),
                    'post' => $req->getPost()->toArray(),
                    default => $req->getPost()->toArray() + $req->getQuery()->toArray(),
                };
                foreach ($value as $key => $val) {
                    if ($val !== ($allParams[$key] ?? null)) {
                        return false;
                    }
                }
            } elseif (in_array($param, ['controller', 'action'])) {
                // Controllers and actions are resolved case-insensitively, so they must
                // be compared that way too; otherwise e.g. /search/results would bypass
                // a filter for Search/Results.
                if (!$this->namesMatch($routeMatch?->getParam($param), $value)) {
                    return false;
                }
            } elseif ($routeMatch?->getParam($param) !== $value) {
                return false;
            }
        }
        return true;
    }

    /**
     * Compare a controller or action name the way Laminas resolves it.
     *
     * @param mixed $actual   Value from the route match
     * @param mixed $expected Value from configuration
     *
     * @return bool
     */
    protected function namesMatch($actual, $expected): bool
    {
        return is_string($actual) && is_string($expected)
            && $this->normalizeName($actual) === $this->normalizeName($expected);
    }

    /**
     * Normalize a controller or action name for comparison.
     *
     * Laminas maps an action to a method by removing '.', '-' and '_' (see
     * AbstractController::getMethodFromAction()), and PHP method names are
     * case-insensitive, so e.g. "Results", "results" and "re-sults" all dispatch
     * to resultsAction().
     *
     * @param string $name Name
     *
     * @return string
     */
    protected function normalizeName(string $name): string
    {
        return strtolower(str_replace(['.', '-', '_'], '', $name));
    }

    /**
     * Check if the event is for the AJAX JSON action.
     *
     * @param MvcEvent $event Event
     *
     * @return bool
     */
    protected function isAjaxJsonEvent(MvcEvent $event): bool
    {
        $routeMatch = $event->getRouteMatch();
        return $this->namesMatch($routeMatch?->getParam('controller'), 'AJAX')
            && $this->namesMatch($routeMatch?->getParam('action'), 'JSON');
    }

    /**
     * Log a verbose debug message if configured.
     *
     * @param string $msg Message
     *
     * @return void
     */
    protected function verboseDebug(string $msg): void
    {
        if ($this->config['General']['verbose'] ?? false) {
            $this->log('debug', "$this->eventDesc [$this->clientLogDetails]: $msg", [], true);
        }
    }

    /**
     * Get a response message for too many requests.
     *
     * @param MvcEvent $event  Request event
     * @param array    $result Rate limiter result
     *
     * @return string
     */
    protected function getTooManyRequestsResponseMessage(MvcEvent $event, array $result): string
    {
        if ($result['retryAfter']) {
            $msg = $this->translate('error_too_many_requests_retry_after', ['%%seconds%%' => $result['retryAfter']]);
        } else {
            $msg = $this->translate('error_too_many_requests');
        }
        if ($this->isAjaxJsonEvent($event)) {
            return json_encode(['error' => $msg]);
        }
        return $msg;
    }

    /**
     * Check if the request is from a crawler.
     *
     * @param MvcEvent $event Request event
     *
     * @return bool
     */
    protected function isCrawlerRequest(MvcEvent $event): bool
    {
        $headers = $event->getRequest()->getHeaders();
        if (!$headers->has('User-Agent')) {
            return false;
        }
        $agent = $headers->get('User-Agent')->getFieldValue();
        $crawlerDetect = new \Jaybizzle\CrawlerDetect\CrawlerDetect();
        return $crawlerDetect->isCrawler($agent);
    }
}
