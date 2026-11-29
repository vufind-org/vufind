<?php

/**
 * Abstract base class for PHPUnit test cases using Mink.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2010.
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
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest\Integration;

use Behat\Mink\Driver\CoreDriver;
use Behat\Mink\Driver\Selenium2Driver;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\Element;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Element\TraversableElement;
use DMore\ChromeDriver\ChromeDriver;
use ReflectionException;
use Symfony\Component\Yaml\Yaml;
use VuFind\Config\PathResolver;
use VuFind\Config\Writer as ConfigWriter;
use WebSocket\Exception\ConnectionLevelInterface as ConnectionException;

use function call_user_func;
use function count;
use function in_array;
use function intval;
use function is_callable;
use function is_string;
use function strlen;

/**
 * Abstract base class for PHPUnit test cases using Mink.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
abstract class MinkTestCase extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\LiveDetectionTrait;
    use \VuFindTest\Feature\ConfigRelatedServicesTrait;
    use \VuFindTest\Feature\RemoteCoverageTrait;

    /**
     * Default timeout in milliseconds.
     *
     * @var int
     */
    public const DEFAULT_TIMEOUT = 5000;

    /**
     * Default retry delay in milliseconds.
     *
     * @var int
     */
    public const DEFAULT_RETRY_DELAY = 1000;

    /**
     * Default number of retries for retryable actions.
     *
     * Note: 5 means the initial try + 5 retries for a total of 6 tries.
     *
     * @var int
     */
    public const DEFAULT_RETRY_COUNT = 5;

    /**
     * Modified configurations.
     *
     * @var array
     */
    protected $modifiedConfigs = [];

    /**
     * Modified yaml configurations.
     *
     * @var array
     */
    protected $modifiedYamlConfigs = [];

    /**
     * Mink session.
     *
     * @var ?Session
     */
    protected $session = null;

    /**
     * Shared Mink session.
     *
     * @var ?Session
     */
    protected static $sharedSession = null;

    /**
     * Configuration file path resolver.
     *
     * @var PathResolver
     */
    protected $pathResolver;

    /**
     * Selector for an open button group dropdown menu.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $btnGroupDropdownMenuSelector = '.btn-group.open .dropdown-menu, .btn-group .dropdown-menu.show';

    /**
     * Selector for first item in a dropdown menu.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $firstOpenDropdownMenuItemSelector
        = '.mainbody .open .dropdown-menu li:nth-child(2) a, .mainbody .dropdown-menu.show li:nth-child(2) a';

    /**
     * Selector for popover content.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $popoverContentSelector = '.popover-body, .popover-content';

    /**
     * Selector for an open modal dialog.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $openModalSelector = '#modal.in, #modal.show';

    /**
     * Selector for a button link in an open modal dialog.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $openModalButtonLinkSelector = '#modal.in a.btn, #modal.show a.btn';

    /**
     * Selector for a username field in open modal dialog.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $openModalUsernameFieldSelector = '#modal.in [name="username"], #modal.show [name="username"]';

    /**
     * Selector for next page link.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $pageNextSelector = 'a.page-next, .page-next a';

    /**
     * Selector for previous page link.
     *
     * First for Bootstrap 3, second for Bootstrap 5
     *
     * @var string
     */
    protected $pagePrevSelector = 'a.page-prev, .page-prev a';

    /**
     * Selector for active record tab.
     *
     * @var string
     */
    protected $activeRecordTabSelector = '.record-tabs .nav-link.active';

    /**
     * Get name of the current test.
     *
     * @return string
     */
    protected function getTestName(): string
    {
        return $this::class . '::' . $this->nameWithDataSet();
    }

    /**
     * Reconfigure VuFind for the current test.
     *
     * @param array $configs Array of settings to change. Top-level keys correspond
     * with config filenames (i.e. use 'config' for config.ini, etc.); within each
     * file's array, top-level key is config section. Within each section's array
     * are key-value configuration pairs.
     * @param array $replace Array of config files to completely override (as
     * opposed to modifying); if a config file from $configs is included in this
     * array, the $configs setting will be used as the entire configuration, and
     * the defaults from the config/vufind directory will be ignored.
     *
     * @return void
     */
    protected function changeConfigs(array $configs, array $replace = []): void
    {
        // Always disable caching when changing configs, because we can't rely on
        // reloadOnFileChange in situations where configs change more than once
        // per second (which IS possible):
        $configs['config']['ConfigCache']['disabled'] = true;
        foreach ($configs as $file => $settings) {
            $this->changeConfigFile($file, $settings, in_array($file, $replace));
        }
    }

    /**
     * Reconfigure VuFind for the current test.
     *
     * @param array $configs Array of settings to change. Top-level keys correspond
     * with yaml config filenames (i.e. use 'searchspecs' for searchspecs.yaml,
     * etc.);
     * @param array $replace Array of config files to completely override (as
     * opposed to modifying); if a config file from $configs is included in this
     * array, the $configs setting will be used as the entire configuration, and
     * the defaults from the config/vufind directory will be ignored.
     *
     * @return void
     */
    protected function changeYamlConfigs(array $configs, array $replace = []): void
    {
        foreach ($configs as $file => $settings) {
            $this->changeYamlConfigFile($file, $settings, in_array($file, $replace));
        }
    }

    /**
     * Support method for changeConfig; act on a single file.
     *
     * @param string $configName Configuration to modify. Use 'Source:Target" to copy from Source.ini to Target.ini.
     * @param array  $settings   Settings to change.
     * @param bool   $replace    Should we replace the existing config entirely
     * (as opposed to extending it with new settings)?
     *
     * @return void
     */
    protected function changeConfigFile(string $configName, array $settings, bool $replace = false): void
    {
        $parts = explode(':', $configName);
        if (isset($parts[1])) {
            $sourceConfig = $parts[0];
            $destConfig = $parts[1];
        } else {
            $sourceConfig = $destConfig = $configName;
        }
        $sourceFile = $sourceConfig . '.ini';
        $destFile = $destConfig . '.ini';
        $localFile = $this->pathResolver->getLocalConfigPath($destFile, null, true);
        if (!in_array($destConfig, $this->modifiedConfigs)) {
            if (file_exists($localFile)) {
                // File exists? Make a backup!
                copy($localFile, $localFile . '.bak');
            } else {
                // File doesn't exist? Make a baseline version.
                copy($this->pathResolver->getBaseConfigPath($sourceFile), $localFile);
            }

            $this->modifiedConfigs[] = $destConfig;
        }
        $this->writeConfigFile($localFile, $settings, $replace);
    }

    /**
     * Write settings to a file.
     *
     * @param string $path     Path of file to modify.
     * @param array  $settings Settings to change.
     * @param bool   $replace  Should we replace the existing config entirely
     * (as opposed to extending it with new settings)?
     *
     * @return void
     */
    protected function writeConfigFile(string $path, array $settings, bool $replace = false): void
    {
        // If we're replacing the existing file, wipe it out now:
        if ($replace) {
            file_put_contents($path, '');
        }

        $writer = new ConfigWriter($path);
        foreach ($settings as $section => $contents) {
            foreach ($contents as $key => $value) {
                $writer->set($section, $key, $value);
            }
        }
        $writer->save();
    }

    /**
     * Support method for changeYamlConfig; act on a single file.
     *
     * @param string $configName Configuration to modify.
     * @param array  $settings   Settings to change.
     * @param bool   $replace    Should we replace the existing config entirely
     * (as opposed to extending it with new settings)?
     *
     * @return void
     */
    protected function changeYamlConfigFile(string $configName, array $settings, bool $replace = false): void
    {
        $file = $configName . '.yaml';
        $local = $this->pathResolver->getLocalConfigPath($file, null, true);
        if (!in_array($configName, $this->modifiedYamlConfigs)) {
            if (file_exists($local)) {
                // File exists? Make a backup!
                copy($local, $local . '.bak');
            } else {
                // File doesn't exist? Make a baseline version.
                copy($this->pathResolver->getBaseConfigPath($file), $local);
            }

            $this->modifiedYamlConfigs[] = $configName;
        }

        // Read the original file, modify and write it out:
        $config = $replace ? [] : Yaml::parseFile($local);
        $config = array_replace_recursive($config, $settings);
        file_put_contents($local, Yaml::dump($config));
    }

    /**
     * Get configuration from an ini file.
     *
     * Note: This is just a simple ini file reader and does not handle inheritance
     *
     * @param string $configName Configuration name (without file suffix)
     *
     * @return array
     */
    protected function getConfig(string $configName = 'config'): array
    {
        $file = $configName . '.ini';
        $configPath = $this->pathResolver->getLocalConfigPath($file, null, true);
        if (!file_exists($configPath)) {
            $configPath = $this->pathResolver->getBaseConfigPath($file);
            if (!file_exists($configPath)) {
                throw new \Exception("Configuration file $file does not exist");
            }
        }
        return parse_ini_file($configPath, true);
    }

    /**
     * Get current theme name.
     *
     * @return string
     */
    protected function getCurrentTheme(): string
    {
        $config = $this->getConfig();
        return $config['Site']['theme'] ?? '';
    }

    /**
     * Get the default timeout in milliseconds.
     *
     * @return int
     */
    protected function getDefaultTimeout(): int
    {
        return intval(
            $_SERVER['VUFIND_DEFAULT_TEST_TIMEOUT']
                ?? $_ENV['VUFIND_DEFAULT_TEST_TIMEOUT']
                ?? getenv('VUFIND_DEFAULT_TEST_TIMEOUT')
                ?: self::DEFAULT_TIMEOUT
        );
    }

    /**
     * Get the default retry delay in milliseconds.
     *
     * @return int
     */
    protected function getDefaultRetryDelay(): int
    {
        return intval(
            $_SERVER['VUFIND_DEFAULT_TEST_RETRY_DELAY']
                ?? $_ENV['VUFIND_DEFAULT_TEST_RETRY_DELAY']
                ?? getenv('VUFIND_DEFAULT_TEST_RETRY_DELAY')
                ?: self::DEFAULT_RETRY_DELAY
        );
    }

    /**
     * Get the default retry count.
     *
     * @return int
     */
    protected function getDefaultRetryCount(): int
    {
        return intval(
            $_SERVER['VUFIND_DEFAULT_TEST_RETRY_COUNT']
                ?? $_ENV['VUFIND_DEFAULT_TEST_RETRY_COUNT']
                ?? getenv('VUFIND_DEFAULT_TEST_RETRY_COUNT')
                ?: self::DEFAULT_RETRY_COUNT
        );
    }

    /**
     * Test an element for visibility.
     *
     * @param NodeElement $element Element to test
     *
     * @return bool
     */
    protected function checkVisibility(NodeElement $element): bool
    {
        return $element->isVisible();
    }

    /**
     * Get the Mink driver, initializing it if necessary.
     *
     * @return CoreDriver
     */
    protected function getMinkDriver(): CoreDriver
    {
        $driver = $_SERVER['VUFIND_MINK_DRIVER']
            ?? $_ENV['VUFIND_MINK_DRIVER']
            ?? getenv('VUFIND_MINK_DRIVER')
            ?? 'selenium';
        if ($driver === 'chrome') {
            return new ChromeDriver('http://localhost:9222', null, 'data:;');
        }
        $browser = $_SERVER['VUFIND_SELENIUM_BROWSER']
            ?? $_ENV['VUFIND_SELENIUM_BROWSER']
            ?? getenv('VUFIND_SELENIUM_BROWSER')
            ?? 'firefox';
        return new Selenium2Driver($browser);
    }

    /**
     * Get a Mink session.
     *
     * @return Session
     */
    protected function getMinkSession(): Session
    {
        if (!$this->session) {
            if (!static::$sharedSession) {
                static::$sharedSession = new Session($this->getMinkDriver());
                static::$sharedSession->start();
            }
            $this->session = static::$sharedSession;
            if ($coverageDir = $this->getRemoteCoverageDirectory()) {
                $this->session->setRemoteCoverageConfig(
                    $this->getTestName(),
                    $coverageDir
                );
            }
        }
        return $this->session;
    }

    /**
     * Reset the Mink session.
     *
     * @param bool $clearLocalStorage   Should we clear out local storage as part of reset?
     * @param bool $clearSessionStorage Should we clear out session storage as part of reset?
     *
     * @return void
     */
    protected function resetMinkSession(bool $clearLocalStorage = true, bool $clearSessionStorage = true): void
    {
        if ($this->session) {
            // If requested, make sure we don't carry local storage forward to the next test:
            if ($clearLocalStorage) {
                $this->clearBrowserLocalStorage();
            }
            // If requested, make sure we don't carry session storage forward to the next test:
            if ($clearSessionStorage) {
                $this->clearBrowserSessionStorage();
            }
            // Navigate to about:blank to stop any AJAX requests:
            $this->session->visit('about:blank');
            try {
                $this->session->reset();
            } catch (ConnectionException $e) {
                $this->logWarning('Session reset failed in ' . $this->getTestName() . '. Resetting connection.');
                try {
                    $this->session->stop();
                } catch (ConnectionException $e) {
                    // Do nothing
                }
                $this->session = null;
                static::$sharedSession = null;
            }
        }
    }

    /**
     * Shut down the Mink session.
     *
     * @param bool $clearLocalStorage Should we clear out local storage as part of shutdown?
     *
     * @return void
     */
    protected function stopMinkSession(bool $clearLocalStorage = true): void
    {
        if ($this->session) {
            // If requested, make sure we don't carry local storage forward to the next test:
            if ($clearLocalStorage) {
                $this->clearBrowserLocalStorage();
            }
            $this->session->stop();
            $this->session = null;
        }
    }

    /**
     * Get base URL of running VuFind instance.
     *
     * @param string $path     Relative or absolute path to add to base URL/hostname.
     * @param bool   $relative Is $path relative to the base URL (true), or an absolute path on the hostname (false)?
     *
     * @return string
     */
    protected function getVuFindUrl(string $path = '', bool $relative = true): string
    {
        $base = $_SERVER['VUFIND_URL'] ?? $_ENV['VUFIND_URL'] ?? getenv('VUFIND_URL');
        if (empty($base)) {
            $base = 'http://localhost/vufind';
        }
        if (!$relative) {
            $urlParts = parse_url($base);
            $port = empty($urlParts['port']) ? '' : ":{urlParts['port']}";
            return "{$urlParts['scheme']}://{$urlParts['host']}{$port}{$path}";
        }
        return $base . $path;
    }

    /**
     * Load the Search/Home page as a foundation for searching.
     *
     * @param ?Session $session Mink session (will be automatically established if not provided).
     *
     * @return Element
     */
    protected function getSearchHomePage(?Session $session = null): Element
    {
        $session ??= $this->getMinkSession();
        $session->visit($this->getVuFindUrl() . '/Search/Home');
        return $session->getPage();
    }

    /**
     * Get query string for the current page.
     *
     * @param bool $excludeSid Whether to remove any sid from the query string
     *
     * @return string
     */
    protected function getCurrentQueryString(bool $excludeSid = false): string
    {
        return str_replace(
            ['%5B', '%5D', '%7C'],
            ['[', ']', '|'],
            parse_url(
                $excludeSid ? $this->getCurrentUrlWithoutSid()
                    : $this->getMinkSession()->getCurrentUrl(),
                PHP_URL_QUERY
            )
        );
    }

    /**
     * Get current URL without any sid parameter in the query string.
     *
     * @return string
     */
    protected function getCurrentUrlWithoutSid(): string
    {
        $this->getMinkSession();
        $url = $this->getMinkSession()->getCurrentUrl();
        $url = preg_replace('/([&?])sid=[^&]*&?/', '$1', $url);
        $url = rtrim($url, '?&');
        return $url;
    }

    /**
     * Restore configurations to the state they were in prior to a call to
     * changeConfig().
     *
     * @return void
     */
    protected function restoreConfigs(): void
    {
        $configs = [
            '.ini' => $this->modifiedConfigs,
            '.yaml' => $this->modifiedYamlConfigs,
        ];
        foreach ($configs as $extension => $files) {
            foreach ($files as $current) {
                $file = $current . $extension;
                $local = $this->pathResolver->getLocalConfigPath($file, null, true);
                $backup = $local . '.bak';

                // Do we have a backup? If so, restore from it; otherwise, just
                // delete the local file, as it did not previously exist:
                unlink($local);
                if (file_exists($backup)) {
                    rename($backup, $local);
                }
            }
        }
        $this->modifiedConfigs = [];
        $this->modifiedYamlConfigs = [];
    }

    /**
     * Wait for an element to exist, then retrieve it.
     *
     * @param Element $page     Page element
     * @param string  $selector CSS selector
     * @param ?int    $timeout  Wait timeout (in ms)
     * @param int     $index    Index of the element (0-based)
     *
     * @return NodeElement
     */
    protected function findCss(
        Element $page,
        string $selector,
        ?int $timeout = null,
        int $index = 0
    ): NodeElement {
        $timeout ??= $this->getDefaultTimeout();
        $session = $this->getMinkSession();
        $session->wait(
            $timeout,
            "document.querySelectorAll('$selector').length > $index"
        );
        $results = $page->findAll('css', $selector);
        $this->assertIsArray($results, "Selector not found: $selector");
        $result = $results[$index] ?? null;
        $this->assertIsObject(
            $result,
            "Element not found: $selector index $index"
        );
        return $result;
    }

    /**
     * Open the lightbox and return the requested element; retry as needed.
     *
     * @param Element $page                 Page containing open lightbox selector
     * @param string  $openLightboxSelector CSS selector for element to click for lightbox access
     * @param string  $targetSelector       Element to select from open lightbox
     * @param ?int    $maxRetries           Maximum number of retries to open lightbox (in case initial click fails),
     * or null for default
     *
     * @return NodeElement
     */
    protected function openLightboxAndFindCss(
        Element $page,
        string $openLightboxSelector,
        string $targetSelector,
        ?int $maxRetries = null
    ): NodeElement {
        $maxRetries ??= $this->getDefaultRetryCount();
        for ($try = 1; $try < $maxRetries + 1; $try++) {
            $this->clickCss($page, $openLightboxSelector);
            $this->waitForPageLoad($page);
            try {
                return $this->findCss($page, $targetSelector);
            } catch (\Exception $e) {
                $this->logWarning('Lightbox failed to open on attempt #' . $try);
            }
        }
        throw new \Exception("Ran out of retries looking for $targetSelector in lightbox using $openLightboxSelector");
    }

    /**
     * Wait for a JavaScript statement to result in true.
     *
     * Includes a check for $ to be available to make sure jQuery has been loaded.
     *
     * @param string $statement JavaScript statement to evaluate
     * @param ?int   $timeout   Wait timeout (in ms)
     *
     * @return void
     */
    protected function waitStatement(string $statement, ?int $timeout = null): void
    {
        $timeout ??= $this->getDefaultTimeout();
        $session = $this->getMinkSession();
        $this->assertTrue(
            $session->wait(
                $timeout,
                "(typeof $ !== 'undefined') && ($statement)"
            ),
            "Statement '$statement'"
        );
    }

    /**
     * Wait for an element to NOT exist.
     *
     * @param Element $page     Page element
     * @param string  $selector CSS selector
     * @param ?int    $timeout  Wait timeout (in ms)
     * @param int     $index    Index of the element (0-based)
     *
     * @return void
     */
    protected function unFindCss(
        Element $page,
        string $selector,
        ?int $timeout = null,
        int $index = 0
    ): void {
        $timeout ??= $this->getDefaultTimeout();
        $startTime = microtime(true);
        $exception = null;
        while ((microtime(true) - $startTime) * 1000 <= $timeout) {
            try {
                $elements = $page->findAll('css', $selector);
                if (!isset($elements[$index])) {
                    // Assert so that this method can be the only check in a test
                    // without it being marked as risky with the message
                    // "This test did not perform any assertions". Also makes this
                    // check count as an assertion in test statistics.
                    $this->assertNull(null);
                    return;
                }
            } catch (\Exception $e) {
                // This may happen e.g. if the page is reloaded right in the middle
                // due to an event. Store the exception and throw later if we don't
                // succeed with retries:
                $exception ??= $e;
            }
            usleep(50000);
        }
        if (null !== $exception) {
            throw $exception;
        }

        throw new \Exception("Selector '$selector' remains accessible");
    }

    /**
     * Click on a CSS element.
     *
     * @param Element $page     Page element
     * @param string  $selector CSS selector
     * @param ?int    $timeout  Wait timeout (in ms)
     * @param int     $index    Index of the element (0-based)
     *
     * @return NodeElement
     * @throws \Exception
     */
    protected function clickCss(
        Element $page,
        string $selector,
        ?int $timeout = null,
        int $index = 0
    ): NodeElement {
        $maxTries = $this->getDefaultRetryCount() + 1;
        for ($tries = 1; $tries <= $maxTries; $tries++) {
            try {
                $result = $this->findCss($page, $selector, $timeout, $index);
                $result->click();
                return $result;
            } catch (\Exception $e) {
                // This may happen e.g. if the page is reloaded right in the middle
                // due to an event. Snooze and retry unless this is the last loop:
                if ($tries === $maxTries) {
                    throw $e;
                }
                usleep(1000 * $this->getDefaultRetryDelay());
            }
        }
        throw new \Exception('Unexpected state reached.');
    }

    /**
     * Set a value within an element selected via CSS; retry if set fails
     * due to browser bugs.
     *
     * @param Element $page        Page element
     * @param string  $selector    CSS selector
     * @param string  $value       Value to set
     * @param ?int    $timeout     Wait timeout for CSS selection (in ms)
     * @param ?int    $maxRetries  Maximum number of retries for the set loop, or null for default
     * @param bool    $verifyValue Whether to verify that the value was written
     * @param bool    $reFocus     Whether to focus the element when done setting the value
     *
     * @return void
     */
    protected function findCssAndSetValue(
        Element $page,
        string $selector,
        string $value,
        ?int $timeout = null,
        ?int $maxRetries = null,
        bool $verifyValue = true,
        bool $reFocus = false
    ): void {
        $timeout ??= $this->getDefaultTimeout();
        $maxRetries ??= $this->getDefaultRetryCount();

        // Workaround for Chromedriver bug; sometimes setting a value
        // doesn't work on the first try.
        for ($i = 1; $i <= $maxRetries + 1; $i++) {
            try {
                $field = $this->findCss($page, $selector, $timeout, 0);
                $field->setValue($value);
                // Did it work? If so, we're done and can leave....
                if (
                    !$verifyValue
                    || $field->getValue() === $value
                ) {
                    if ($reFocus) {
                        $field->focus();
                    }
                    return;
                }

                $this->logWarning(
                    'RETRY setValue after failure in ' . $this->getTestName()
                    . " (try $i)."
                );
            } catch (\Exception $e) {
                $this->logWarning(
                    'RETRY setValue after exception in ' . $this->getTestName()
                    . " (try $i): " . (string)$e
                );
            }

            usleep(1000 * $this->getDefaultRetryDelay());
        }

        throw new \Exception('Failed to set value using ' . $selector . ' after ' . ($maxRetries + 1) . ' attempts.');
    }

    /**
     * Get text of an element selected via CSS; retry if it fails due to DOM change.
     *
     * @param Element $page       Page element
     * @param string  $selector   CSS selector
     * @param ?int    $timeout    Wait timeout for CSS selection (in ms)
     * @param int     $index      Index of the element (0-based)
     * @param ?int    $maxRetries Maximum number of retries, or null for default
     *
     * @return string
     */
    protected function findCssAndGetText(
        Element $page,
        string $selector,
        ?int $timeout = null,
        int $index = 0,
        ?int $maxRetries = null
    ): string {
        return $this->findCssAndCallMethod($page, $selector, 'getText', $timeout, $index, $maxRetries);
    }

    /**
     * Get value of an element selected via CSS; retry if it fails due to DOM change.
     *
     * @param Element $page       Page element
     * @param string  $selector   CSS selector
     * @param ?int    $timeout    Wait timeout for CSS selection (in ms)
     * @param int     $index      Index of the element (0-based)
     * @param ?int    $maxRetries Maximum number of retries, or null for default
     *
     * @return string
     */
    protected function findCssAndGetValue(
        Element $page,
        string $selector,
        ?int $timeout = null,
        int $index = 0,
        ?int $maxRetries = null
    ): string {
        return $this->findCssAndCallMethod($page, $selector, 'getValue', $timeout, $index, $maxRetries);
    }

    /**
     * Get text of an element selected via CSS; retry if it fails due to DOM change.
     *
     * @param Element $page       Page element
     * @param string  $selector   CSS selector
     * @param ?int    $timeout    Wait timeout for CSS selection (in ms)
     * @param int     $index      Index of the element (0-based)
     * @param ?int    $maxRetries Maximum number of retries, or null for default
     *
     * @return string
     */
    protected function findCssAndGetHtml(
        Element $page,
        string $selector,
        ?int $timeout = null,
        int $index = 0,
        ?int $maxRetries = null
    ): string {
        return $this->findCssAndCallMethod($page, $selector, 'getHtml', $timeout, $index, $maxRetries);
    }

    /**
     * Return value of a method of an element selected via CSS; retry if it fails due to DOM change.
     *
     * @param Element         $page       Page element
     * @param string          $selector   CSS selector
     * @param string|callable $method     Node's method to call (string) or callable that gets the node as parameter
     * @param ?int            $timeout    Wait timeout for CSS selection (in ms)
     * @param int             $index      Index of the element (0-based)
     * @param ?int            $maxRetries Maximum number of retries, or null for default
     *
     * @return mixed
     */
    protected function findCssAndCallMethod(
        Element $page,
        string $selector,
        string|callable $method,
        ?int $timeout = null,
        int $index = 0,
        ?int $maxRetries = null
    ) {
        $timeout ??= $this->getDefaultTimeout();
        $maxRetries ??= $this->getDefaultRetryCount();

        for ($i = 1; $i <= $maxRetries + 1; $i++) {
            try {
                $element = $this->findCss($page, $selector, $timeout, $index);
                return is_string($method) ? call_user_func([$element, $method]) : $method($element);
            } catch (\Exception $e) {
                $this->logWarning(
                    'RETRY findCssAndGetText after exception in ' . $this->getTestName()
                    . " (try $i): " . (string)$e
                );
            }

            usleep(1000 * $this->getDefaultRetryDelay());
        }

        throw new \Exception("Failed to call $method on '$selector' after " . ($maxRetries + 1) . ' attempts.');
    }

    /**
     * Retrieve a link and assert that it exists before returning it.
     *
     * @param TraversableElement $page Page element
     * @param string             $text Link text to match
     *
     * @return NodeElement
     */
    protected function findAndAssertLink(TraversableElement $page, string $text): NodeElement
    {
        $link = $page->findLink($text);
        $this->assertIsObject($link);
        return $link;
    }

    /**
     * Check whether an element containing the specified text exists.
     *
     * @param Element $page     Page element
     * @param string  $selector CSS selector
     * @param string  $text     Expected text
     *
     * @return bool
     */
    protected function hasElementsMatchingText(Element $page, string $selector, string $text): bool
    {
        foreach ($page->findAll('css', $selector) as $current) {
            if ($text === $current->getText()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check that a field content is valid (does not have the :invalid pseudo class).
     *
     * @param Element $page     Page element (not currently used)
     * @param string  $selector CSS selector
     *
     * @return void
     */
    #[\PHPMD\Attribute\SuppressWarnings(\PHPMD\Rule\UnusedFormalParameter::class)]
    protected function checkFieldIsValid(Element $page, string $selector): void
    {
        $session = $this->getMinkSession();
        $session->wait(
            $this->getDefaultTimeout(),
            "document.querySelector('$selector:invalid') === null"
        );
    }

    /**
     * Check that a field content is invalid (has the :invalid pseudo class).
     *
     * @param Element $page     Page element (not currently used)
     * @param string  $selector CSS selector
     *
     * @return void
     */
    #[\PHPMD\Attribute\SuppressWarnings(\PHPMD\Rule\UnusedFormalParameter::class)]
    protected function checkFieldIsInvalid(Element $page, string $selector): void
    {
        $session = $this->getMinkSession();
        $session->wait(
            $this->getDefaultTimeout(),
            "document.querySelector('$selector:invalid') !== null"
        );
    }

    /**
     * Wait for a callback to return the expected value.
     *
     * @param mixed    $expected    Expected value
     * @param callable $callback    Callback used to get the results
     * @param callable $compareFunc Callback used to compare the results
     * @param callable $assertion   Assertion to make
     * @param ?int     $timeout     Wait timeout (in ms)
     *
     * @return void
     */
    protected function assertWithTimeout(
        $expected,
        callable $callback,
        callable $compareFunc,
        callable $assertion,
        ?int $timeout = null
    ): void {
        $timeout ??= $this->getDefaultTimeout();
        $result = null;
        $startTime = microtime(true);
        $exception = null;
        while ((microtime(true) - $startTime) * 1000 <= $timeout) {
            try {
                $result = $callback();
                if (call_user_func($compareFunc, $expected, $result)) {
                    // Ignore any previous exception since the callback succeeded eventually:
                    $exception = null;
                    break;
                }
            } catch (\Exception $e) {
                // Defer throwing the exception:
                $exception = $e;
            }
            usleep(50000);
        }
        if ($exception) {
            throw $exception;
        }
        call_user_func($assertion, $expected, $result);
    }

    /**
     * Wait for a callback to return the expected value (non-strict comparison).
     *
     * @param mixed    $expected Expected value
     * @param callable $callback Callback
     * @param ?int     $timeout  Wait timeout (in ms)
     *
     * @return void
     */
    protected function assertEqualsWithTimeout(
        $expected,
        callable $callback,
        ?int $timeout = null
    ): void {
        $this->assertWithTimeout(
            $expected,
            $callback,
            function ($expected, $result): bool {
                return $expected == $result;
            },
            [$this, 'assertEquals'],
            $timeout
        );
    }

    /**
     * Wait for a callback to return the expected value (strict comparison).
     *
     * @param mixed    $expected Expected value
     * @param callable $callback Callback
     * @param ?int     $timeout  Wait timeout (in ms)
     *
     * @return void
     */
    protected function assertSameWithTimeout(
        $expected,
        callable $callback,
        ?int $timeout = null
    ): void {
        $this->assertWithTimeout(
            $expected,
            $callback,
            function ($expected, $result): bool {
                return $expected === $result;
            },
            [$this, 'assertSame'],
            $timeout
        );
    }

    /**
     * Wait for a callback to return a string containing the expected value.
     *
     * @param string   $expected Expected value
     * @param callable $callback Callback
     * @param ?int     $timeout  Wait timeout (in ms)
     *
     * @return void
     */
    protected function assertStringContainsStringWithTimeout(
        string $expected,
        callable $callback,
        ?int $timeout = null
    ): void {
        $this->assertWithTimeout(
            $expected,
            $callback,
            function (string $expected, string $result): bool {
                return str_contains($result, $expected);
            },
            [$this, 'assertStringContainsString'],
            $timeout
        );
    }

    /**
     * Wait for a callback to return the expected number of elements.
     *
     * @param int      $expected Expected count
     * @param callable $callback Callback
     * @param ?int     $timeout  Wait timeout (in ms)
     *
     * @return void
     */
    protected function assertCountWithTimeout(
        int $expected,
        callable $callback,
        ?int $timeout = null
    ): void {
        $this->assertWithTimeout(
            $expected,
            $callback,
            function ($expected, $result): bool {
                return $expected === count($result);
            },
            [$this, 'assertCount'],
            $timeout
        );
    }

    /**
     * Search for the specified query.
     *
     * @param string  $query   Search term(s)
     * @param ?string $handler Search type (optional)
     * @param string  $path    Path to use as search starting point (optional)
     *
     * @return DocumentElement
     */
    protected function performSearch(string $query, ?string $handler = null, string $path = '/Search'): DocumentElement
    {
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl() . $path);
        $page = $session->getPage();
        $this->submitSearchForm($page, $query, $handler);
        return $page;
    }

    /**
     * Submit a search on the provided page.
     *
     * @param Element $page    Current page object
     * @param string  $query   Search term(s)
     * @param string  $handler Search type (optional)
     *
     * @return void
     *
     * @throws \Exception
     */
    protected function submitSearchForm(
        Element $page,
        string $query,
        ?string $handler = null
    ): void {
        $this->findCssAndSetValue($page, '#searchForm_lookfor', $query);
        if ($handler) {
            $this->findCssAndSetValue($page, '#searchForm_type', $handler);
        }
        $this->clickCss($page, '.btn.btn-primary[type=submit]');
        $this->waitForPageLoad($page);
    }

    /**
     * Wait for page load (full page or any element) to complete.
     *
     * @param Element $page    Page element
     * @param ?int    $timeout Wait timeout (in ms)
     *
     * @return void
     */
    protected function waitForPageLoad(
        Element $page,
        ?int $timeout = null
    ): void {
        $timeout ??= $this->getDefaultTimeout();
        $maxRetries = $this->getDefaultRetryCount();
        $session = $this->getMinkSession();
        $exception = null;

        for ($i = 1; $i <= $maxRetries + 1; $i++) {
            try {
                // Wait for page load to complete:
                $session->wait($timeout, "document.readyState === 'complete'");
                // Wait for any AJAX requests to complete (and that jQuery is loaded):
                $session->wait(
                    $timeout,
                    "typeof $ !== 'undefined' && $.active === 0"
                );
                // Wait for modal load to complete:
                $this->unFindCss($page, '.modal-loading-overlay', $timeout);
                // Wait for page load to complete again in case it was triggered by
                // lightbox refresh or similar:
                $session->wait($timeout, "document.readyState === 'complete'");
                // Make sure any loading spinners are not visible (and jQuery is still loaded):
                $session->wait(
                    $timeout,
                    "typeof $ !== 'undefined' && $('.loading-spinner:visible').length === 0"
                );
                // Make sure nothing is being animated (and jQuery is still loaded):
                $jqueryOk = $session->wait(
                    $timeout,
                    "typeof $ !== 'undefined' && $(':animated').length === 0"
                );
                if ($jqueryOk) {
                    // Finally, make sure all jQuery ready handlers are done:
                    $session->evaluateScript(
                        <<<EOS
                            if (window.__documentIsReady !== true) {
                                $(document).ready(function() { window.__documentIsReady = true; });
                            }
                            EOS
                    );
                    $session->wait(
                        $timeout,
                        'window.__documentIsReady === true'
                    );
                }
                return;
            } catch (\Exception $e) {
                if (null === $exception) {
                    $exception = $e;
                }
                usleep(1000 * $this->getDefaultRetryDelay());
            }
        }
        throw $exception;
    }

    /**
     * Verify that lightbox title contains the expected value.
     *
     * @param Element $page        Page element
     * @param bool    $closeButton Whether there should be a close button in the
     * modal body
     *
     * @return void
     */
    protected function closeLightbox(Element $page, bool $closeButton = false): void
    {
        if ($closeButton) {
            $button = $this->findCss($page, '#modal .modal-body .btn');
            $this->assertEquals('close', $button->getText());
        } else {
            $button = $this->findCss($page, '#modal .modal-content > button.close');
        }
        $button->click();
        // Try twice just in case we missed the first click:
        try {
            $this->waitForLightboxHidden();
        } catch (\Exception $e) {
            $button->click();
            $this->waitForLightboxHidden();
        }
    }

    /**
     * Wait for Lightbox to become hidden if it isn't already.
     *
     * @return void
     */
    protected function waitForLightboxHidden(): void
    {
        $this->waitStatement(
            '$("#modal:visible").length === 0'
            . ' && $("#modal .modal-body").html() === ""'
        );
    }

    /**
     * Verify that lightbox title contains the expected value.
     *
     * @param Element $page  Page element
     * @param string  $title Expected title
     *
     * @return void
     */
    protected function assertLightboxTitle(Element $page, string $title): void
    {
        $this->assertEquals(
            $title,
            $this->findCss($page, '#lightbox-title')->getText()
        );
    }

    /**
     * Mink support function: assert a warning message in the lightbox.
     *
     * @param Element $page    Page element
     * @param string  $message Expected message
     *
     * @return void
     */
    protected function assertLightboxWarning(Element $page, string $message): void
    {
        $warning = $page->find('css', '.modal-body .alert-danger .message');
        if (!$warning || strlen(trim($warning->getText())) === 0) {
            $warning = $this->findCss($page, '.modal-body .alert-danger');
        }
        $this->assertEquals($message, $warning->getText());
    }

    /**
     * Log a warning message.
     *
     * @param string $consoleMsg Message to output to console
     * @param string $logMsg     Message to output to PHP error log
     *
     * @return void
     */
    protected function logWarning(string $consoleMsg, string $logMsg = ''): void
    {
        file_put_contents('php://stderr', PHP_EOL . $consoleMsg . PHP_EOL);
        if ($logMsg) {
            error_log($logMsg);
        }
    }

    /**
     * Extract the first parameter of the first attribute matching the specified
     * criteria.
     *
     * @param string $method    Method name to check for attributes
     * @param string $attribute Attribute class name to look up
     * @param mixed  $default   Default value to use if no match found
     *
     * @return mixed
     * @throws ReflectionException
     */
    protected function getFirstMethodAttributeValue(
        string $method,
        string $attribute,
        mixed $default = null
    ): mixed {
        $reflection = new \ReflectionObject($this);
        $matches = $reflection->getMethod($method)->getAttributes($attribute);
        $args = ($matches[0] ?? null)?->getArguments() ?? [];
        return $args[0] ?? $default;
    }

    /**
     * Validate current page HTML if validation is enabled and a session exists.
     *
     * @param ?Element $page Page to check (optional; uses the page from session by
     * default)
     *
     * @return void
     *
     * @throws \RuntimeException
     */
    protected function validateHtml(?Element $page = null): void
    {
        $validatorEnabled = $this->getFirstMethodAttributeValue(
            $this->name(),
            \VuFindTest\Attribute\HtmlValidation::class,
            true
        );
        $nuAddress = $_SERVER['VUFIND_HTML_VALIDATOR']
            ?? $_ENV['VUFIND_HTML_VALIDATOR']
            ?? getenv('VUFIND_HTML_VALIDATOR');
        if (
            !$validatorEnabled
            || (!$this->session && !$page)
            || !$nuAddress
        ) {
            return;
        }

        $page ??= $this->session->getPage();
        // Don't validate Whoops error pages:
        if (str_contains($page->getOuterHtml(), '<div class="Whoops container')) {
            return;
        }

        $this->waitForPageLoad($page);

        $http = new \VuFindHttp\HttpService();
        $client = $http->createClient(
            $nuAddress,
            \Laminas\Http\Request::METHOD_POST
        );
        $client->setEncType(\Laminas\Http\Client::ENC_FORMDATA);
        $client->setParameterPost(
            [
                'out' => 'json',
            ]
        );
        $client->setFileUpload(
            $this->session->getCurrentUrl(),
            'file',
            "<!DOCTYPE html>\n" . $page->getOuterHtml(),
            'text/html'
        );
        $response = $client->send();
        if (!$response->isSuccess()) {
            throw new \RuntimeException(
                'Could not validate HTML: '
                . $response->getStatusCode() . ', '
                . $response->getBody()
            );
        }
        $result = json_decode($response->getBody(), true);
        if (!empty($result['messages'])) {
            $errors = [];
            $info = [];
            foreach ($result['messages'] as $message) {
                if ('info' === $message['type']) {
                    $info[] = $this->htmlValidationMsgToStr($message);
                } else {
                    $errors[] = $this->htmlValidationMsgToStr($message);
                }
            }
            $logFile = (string)($_SERVER['VUFIND_HTML_VALIDATOR_LOG_FILE']
                ?? $_ENV['VUFIND_HTML_VALIDATOR_LOG_FILE']
                ?? getenv('VUFIND_HTML_VALIDATOR_LOG_FILE'));
            $quiet = (bool)($_SERVER['VUFIND_HTML_VALIDATOR_QUIET']
                ?? $_ENV['VUFIND_HTML_VALIDATOR_QUIET']
                ?? getenv('VUFIND_HTML_VALIDATOR_QUIET'));
            if ($info) {
                $this->outputHtmlValidationMessages($info, 'info', $logFile, $quiet);
            }
            if ($errors) {
                $this->outputHtmlValidationMessages(
                    $errors,
                    'error',
                    $logFile,
                    $quiet
                );
                $failTests = $_SERVER['VUFIND_HTML_VALIDATOR_FAIL_TESTS']
                    ?? $_ENV['VUFIND_HTML_VALIDATOR_FAIL_TESTS']
                    ?? getenv('VUFIND_HTML_VALIDATOR_FAIL_TESTS');
                if ($failTests !== '0') {
                    throw new \RuntimeException('HTML validation failed');
                }
            }
        }
    }

    /**
     * Convert a NU HTML Validator message to a string.
     *
     * @param array $message Validation message
     *
     * @return string
     */
    protected function htmlValidationMsgToStr(array $message): string
    {
        $result = '  [' . ($message['firstLine'] ?? $message['lastLine'] ?? 0) . ':'
            . ($message['firstColumn'] ?? 0)
            . '] ';
        $stampLen = strlen($result);
        $result .= $message['message'];
        if (!empty($message['extract'])) {
            $result .= PHP_EOL . str_pad('', $stampLen) . 'Extract: '
                . $message['extract'];
        }
        return $result;
    }

    /**
     * Output HTML validation messages to log file and/or console.
     *
     * @param array  $messages Messages
     * @param string $level    Message level (info or error)
     * @param string $logFile  Log file name
     * @param bool   $quiet    Whether the console output should be quiet
     *
     * @return void
     */
    protected function outputHtmlValidationMessages(
        array $messages,
        string $level,
        string $logFile,
        bool $quiet
    ): void {
        $logMessage = $this->session->getCurrentUrl() . ': ' . PHP_EOL . PHP_EOL
            . implode(PHP_EOL . PHP_EOL, $messages);

        if ($logFile) {
            $method = $this->getTestName();
            file_put_contents(
                $logFile,
                date('Y-m-d H:i:s') . ' [' . strtoupper($level) . "] [$method] "
                . $logMessage . PHP_EOL . PHP_EOL,
                FILE_APPEND
            );
        }
        if (!$quiet) {
            $this->logWarning(
                'HTML validation ' . ('info' === $level ? 'messages' : 'errors')
                . " for $logMessage"
            );
        }
    }

    /**
     * Clear the browser's local storage.
     *
     * @return void
     */
    protected function clearBrowserLocalStorage(): void
    {
        $this->getMinkSession()->evaluateScript('window.localStorage.clear();');
    }

    /**
     * Clear the browser's session storage.
     *
     * @return void
     */
    protected function clearBrowserSessionStorage(): void
    {
        $this->getMinkSession()->evaluateScript('window.sessionStorage.clear();');
        // Also clear on unload to ensure we remove everything that could be added on unload (note: it would be nice
        // to be able to trigger any page unload handlers here and then clear the storage, but loading another page
        // would slow things down, and about:blank loaded in resetMinkSession won't allow access to VuFind's session
        // storage).
        $this->getMinkSession()
            ->evaluateScript('window.addEventListener("beforeunload", () => window.sessionStorage.clear());');
    }

    /**
     * Get config settings for activating the admin module.
     *
     * @return array
     */
    protected function getAdminPermissionConfig(): array
    {
        return [
            'permissions' => [
                'default.adminModule' => [
                    'permission' => 'access.AdminModule',
                    'role' => ['guest', 'loggedin'],
                ],
            ],
        ];
    }

    /**
     * Standard setup method.
     *
     * @return void
     */
    public function setUp(): void
    {
        // Give up if we're not running in CI (throws, so no problem with any
        // further actions in any setUp methods of child classes):
        if (!$this->continuousIntegrationRunning()) {
            $this->markTestSkipped('Continuous integration not running.');
        }

        // Reset the modified configs list.
        $this->modifiedConfigs = [];

        // Create a pathResolver:
        $this->pathResolver = $this->getPathResolver();

        // Change theme if requested:
        $theme = (string)($_SERVER['VUFIND_TEST_THEME']
            ?? $_ENV['VUFIND_TEST_THEME']
            ?? getenv('VUFIND_TEST_THEME'));
        if ($theme) {
            $this->changeConfigs(
                [
                    'config' => [
                        'Site' => [
                            'theme' => $theme,
                        ],
                    ],
                ]
            );
        }
    }

    /**
     * Standard teardown method.
     *
     * @return void
     */
    public function tearDown(): void
    {
        // Take screenshot of failed test, if we have a screenshot directory set:
        $imageDir = $_SERVER['VUFIND_SCREENSHOT_DIR']
            ?? $_ENV['VUFIND_SCREENSHOT_DIR']
            ?? getenv('VUFIND_SCREENSHOT_DIR');
        if (
            ($this->status()->isError() || $this->status()->isFailure())
            && $imageDir
        ) {
            $filename = $this->name() . '-' . hrtime(true);

            // Save HTML snapshot
            $snapshot = $this->getMinkSession()->getPage()->getOuterHtml();
            if (!empty($snapshot)) {
                if (!file_exists($imageDir)) {
                    mkdir($imageDir);
                }

                file_put_contents($imageDir . '/' . $filename . '.html', $snapshot);
            }

            // Save image screenshot
            $imageData = $this->getMinkSession()->getDriver()->getScreenshot();
            if (!empty($imageData)) {
                if (!file_exists($imageDir)) {
                    mkdir($imageDir);
                }

                file_put_contents($imageDir . '/' . $filename . '.png', $imageData);
            }
        }

        $htmlValidationException = null;
        if (!$this->status()->isFailure()) {
            try {
                $this->validateHtml();
            } catch (\Exception $e) {
                // Store the exception and throw after cleanup:
                $htmlValidationException = $e;
            }
        }

        $this->resetMinkSession();
        $this->restoreConfigs();

        if (($this->hasLiveDatabaseTrait ?? false) && is_callable([$this, 'tearDownLiveDatabaseContainer'])) {
            $this->tearDownLiveDatabaseContainer();
        }

        if (null !== $htmlValidationException) {
            throw $htmlValidationException;
        }
    }

    /**
     * Standard tear-down.
     *
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        // No teardown actions at this time.
    }
}
