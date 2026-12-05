<?php

/**
 * Unit tests for the MCP server provider.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2026.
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
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */

namespace VuFindTest\Mcp;

use Generator;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\Stream;
use Mcp\Server\Server;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Transport\StreamableHttpTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use VuFind\Cache\Manager as CacheManager;
use VuFind\Config\ConfigManagerInterface;
use VuFind\Config\Version;
use VuFind\Exception\ConfigException;
use VuFind\Http\RouteHelper;
use VuFind\Http\ServerUrlHelper;
use VuFind\Record\Loader;
use VuFind\Search\SearchRunner;
use VuFindApi\Formatter\RecordFormatter;
use VuFindApi\Mcp\Capabilities\SearchSolr;
use VuFindApi\Mcp\ServerProvider;
use VuFindTest\Feature\ReflectionTrait;

/**
 * Unit tests for the MCP server provider.
 *
 * @category VuFind
 * @package  Tests
 * @author   Maccabee Levine <msl321@lehigh.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */
class ServerProviderTest extends TestCase
{
    use ReflectionTrait;

    /**
     * Data provider for testGetServerReturnsNullWhenDisabled().
     *
     * @return Generator
     */
    public static function getDisabledConfigData(): Generator
    {
        yield 'no General section at all' => [[]];
        yield 'enabled explicitly false' => [['General' => ['enabled' => false]]];
    }

    /**
     * Test that the real constructor never touches the MCP SDK (and, in particular, never tries to
     * create the session directory) when the server is disabled -- the default configuration.
     *
     * @param array $mcpConfig MCP configuration
     *
     * @return void
     */
    #[DataProvider('getDisabledConfigData')]
    public function testGetServerReturnsNullWhenDisabled(array $mcpConfig): void
    {
        $provider = new ServerProvider(
            $mcpConfig,
            [],
            $this->createMock(ContainerInterface::class),
            new NullLogger(),
            $this->createMock(CacheManager::class),
        );
        $this->assertNotInstanceOf(\Mcp\Server\Server::class, $provider->getServer());
    }

    /**
     * Test that buildContainer() returns a container from which the MCP SDK can auto-wire an
     * actual capability class's constructor -- not just look up the allowed services
     * individually. This is how tool/resource execution builds each capability instance
     * (Mcp\Server\Capability\Registry\ReferenceHandler::getClassInstance()), and previously
     * threw an ArgumentCountError because the container's has() did not recognize capability
     * classes as buildable, only the allowed services themselves.
     *
     * @return void
     */
    public function testBuildContainerAllowsCapabilityClassToBeAutowired(): void
    {
        $services = [
            ConfigManagerInterface::class => $this->createConfiguredMock(
                ConfigManagerInterface::class,
                ['getConfigArray' => []]
            ),
            Loader::class => $this->createMock(Loader::class),
            RecordFormatter::class => $this->createMock(RecordFormatter::class),
            SearchRunner::class => $this->createMock(SearchRunner::class),
            RouteHelper::class => $this->createMock(RouteHelper::class),
            ServerUrlHelper::class => $this->createMock(ServerUrlHelper::class),
        ];
        $serviceManager = $this->createMock(ContainerInterface::class);
        $serviceManager->method('has')->willReturn(true);
        $serviceManager->method('get')->willReturnCallback(fn (string $id) => $services[$id]);

        $provider = $this->getProviderWithoutConstructor([], []);
        $container = $this->callMethod($provider, 'buildContainer', [$serviceManager]);

        $this->assertInstanceOf(SearchSolr::class, $container->get(SearchSolr::class));
    }

    /**
     * Test that buildContainer() merges ModelContextProtocol.yaml's AllowedServices setting into
     * the core list of services capability classes may depend on -- so a site can deliberately
     * expand what a custom capability class is allowed to use, without forking this class, while
     * the core services remain allowed regardless of what (if anything) is configured.
     *
     * @return void
     */
    public function testBuildContainerMergesConfiguredAllowedServices(): void
    {
        $serviceManager = $this->createMock(ContainerInterface::class);
        $serviceManager->method('has')->willReturn(true);

        $provider = $this->getProviderWithoutConstructor(['AllowedServices' => ['Extra\Service']], []);
        $container = $this->callMethod($provider, 'buildContainer', [$serviceManager]);

        $this->assertTrue($container->has('Extra\Service'));
        $this->assertTrue($container->has(SearchRunner::class));
    }

    /**
     * Test that buildContainer() merges ModelContextProtocol.yaml's CapabilityNamespaces setting
     * into the core capability namespace -- so a site can deliberately register a custom
     * capability class living in its own package, without forking this class, while core
     * capabilities remain buildable regardless of what (if anything) is configured.
     *
     * @return void
     */
    public function testBuildContainerMergesConfiguredCapabilityNamespaces(): void
    {
        $serviceManager = $this->createMock(ContainerInterface::class);
        $serviceManager->method('has')->willReturn(true);

        $provider = $this->getProviderWithoutConstructor(
            ['CapabilityNamespaces' => ['VuFindTest\Mcp\\']],
            []
        );
        $container = $this->callMethod($provider, 'buildContainer', [$serviceManager]);

        // self::class stands in for a real capability class from a site's own package: any real
        // class under the configured namespace works, and this test needs no fixture for one.
        $this->assertTrue($container->has(self::class));
        $this->assertTrue($container->has(SearchSolr::class));
    }

    /**
     * Data provider for testSetServerInfoUsesConfiguredOrDefaultValues().
     *
     * @return Generator
     */
    public static function getServerInfoData(): Generator
    {
        yield 'all defaults' => [
            [],
            ['Site' => ['title' => 'My Library']],
            ['name' => 'VuFind® Server', 'description' => 'My Library'],
        ];
        yield 'custom name and description' => [
            ['name' => 'MyLibrary VuFind® Server', 'description' => 'Custom description'],
            ['Site' => ['title' => 'My Library']],
            ['name' => 'MyLibrary VuFind® Server', 'description' => 'Custom description'],
        ];
    }

    /**
     * Test that setServerInfo() reports VuFind's build version, and falls back to Site->title for
     * the description when none is configured.
     *
     * @param array $general      ModelContextProtocol.yaml's General section
     * @param array $siteConfig   config.ini's Site section
     * @param array $expectedInfo Expected serverInfo returned by a real initialize call, apart from
     * the version (always the build version)
     *
     * @return void
     */
    #[DataProvider('getServerInfoData')]
    public function testSetServerInfoUsesConfiguredOrDefaultValues(
        array $general,
        array $siteConfig,
        array $expectedInfo
    ): void {
        $provider = $this->getProviderWithoutConstructor(['General' => $general], $siteConfig);
        $builder = Server::builder();
        $this->callMethod($provider, 'setServerInfo', [$builder]);
        $server = $builder->build();

        [$result] = $this->sendMcpRequest($server, $this->getInitializeRequest(), null);
        // assertEquals rather than assertSame: key order in the SDK's own response is an
        // implementation detail this test should not be coupled to.
        $this->assertEquals(
            $expectedInfo + ['version' => Version::getBuildVersion()],
            $result['result']['serverInfo']
        );
    }

    /**
     * Test that addResourceTemplates() registers a configured resource template, including passing
     * its config heading through as the template's name.
     *
     * @return void
     */
    public function testAddResourceTemplatesRegistersConfiguredTemplateWithNameAndMetadata(): void
    {
        $mcpConfig = [
            'ResourceTemplates' => [
                'getRecord' => [
                    'class' => SearchSolr::class,
                    'function' => 'getRecord',
                    'uriTemplate' => 'catalog://record/{recordId}',
                    'title' => 'Get Record by ID',
                    'description' => 'Retrieve a single record by its bibliographic id.',
                ],
            ],
        ];
        $provider = $this->getProviderWithoutConstructor($mcpConfig, []);
        $builder = Server::builder()
            ->setServerInfo(name: 'Test', version: '1.0')
            ->setSession(new InMemorySessionStore());
        $this->callMethod($provider, 'addResourceTemplates', [$builder]);
        $server = $builder->build();

        $sessionId = $this->initializeSession($server);
        [$result] = $this->sendMcpRequest(
            $server,
            ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'resources/templates/list', 'params' => []],
            $sessionId
        );

        // assertEquals rather than assertSame: key order in the SDK's own response is an
        // implementation detail this test should not be coupled to.
        $this->assertEquals(
            [
                'uriTemplate' => 'catalog://record/{recordId}',
                'name' => 'getRecord',
                'title' => 'Get Record by ID',
                'description' => 'Retrieve a single record by its bibliographic id.',
            ],
            $result['result']['resourceTemplates'][0] ?? null
        );
    }

    /**
     * Data provider for testAddResourceTemplatesThrowsWhenRequiredKeyMissing().
     *
     * @return Generator
     */
    public static function getResourceTemplateRequiredKeys(): Generator
    {
        yield 'class' => ['class'];
        yield 'function' => ['function'];
        yield 'uriTemplate' => ['uriTemplate'];
    }

    /**
     * Test that addResourceTemplates() validates every one of its required config keys via
     * getRequiredSetting(), not just some of them.
     *
     * @param string $missingKey Required key to omit from an otherwise-valid config entry
     *
     * @return void
     */
    #[DataProvider('getResourceTemplateRequiredKeys')]
    public function testAddResourceTemplatesThrowsWhenRequiredKeyMissing(string $missingKey): void
    {
        $resourceTemplate = [
            'class' => SearchSolr::class,
            'function' => 'getRecord',
            'uriTemplate' => 'catalog://record/{recordId}',
        ];
        unset($resourceTemplate[$missingKey]);
        $provider = $this->getProviderWithoutConstructor(
            ['ResourceTemplates' => ['getRecord' => $resourceTemplate]],
            []
        );

        $this->expectException(ConfigException::class);
        $this->callMethod($provider, 'addResourceTemplates', [Server::builder()]);
    }

    /**
     * Test that addTools() registers a configured tool, including its input schema.
     *
     * @return void
     */
    public function testAddToolsRegistersConfiguredToolWithNameAndInputSchema(): void
    {
        $inputSchema = [
            'type' => 'object',
            'properties' => [
                'keywords' => ['type' => 'string', 'description' => 'Keywords to search for'],
            ],
            'required' => ['keywords'],
        ];
        $mcpConfig = [
            'Tools' => [
                'searchRecordsAnyType' => [
                    'class' => SearchSolr::class,
                    'function' => 'searchRecords',
                    'title' => 'Search Records',
                    'description' => 'Search library catalog records of all content types by keywords.',
                    'inputSchema' => $inputSchema,
                ],
            ],
        ];
        $provider = $this->getProviderWithoutConstructor($mcpConfig, []);
        $builder = Server::builder()
            ->setServerInfo(name: 'Test', version: '1.0')
            ->setSession(new InMemorySessionStore());
        $this->callMethod($provider, 'addTools', [$builder]);
        $server = $builder->build();

        $sessionId = $this->initializeSession($server);
        [$result] = $this->sendMcpRequest(
            $server,
            ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list', 'params' => []],
            $sessionId
        );

        // assertEquals rather than assertSame: key order in the SDK's own response is an
        // implementation detail this test should not be coupled to.
        $this->assertEquals(
            [
                'name' => 'searchRecordsAnyType',
                'title' => 'Search Records',
                'description' => 'Search library catalog records of all content types by keywords.',
                'inputSchema' => $inputSchema,
            ],
            $result['result']['tools'][0] ?? null
        );
    }

    /**
     * Data provider for testAddToolsThrowsWhenRequiredKeyMissing().
     *
     * @return Generator
     */
    public static function getToolRequiredKeys(): Generator
    {
        yield 'class' => ['class'];
        yield 'function' => ['function'];
    }

    /**
     * Test that addTools() validates every one of its required config keys via getRequiredSetting(),
     * not just some of them.
     *
     * @param string $missingKey Required key to omit from an otherwise-valid config entry
     *
     * @return void
     */
    #[DataProvider('getToolRequiredKeys')]
    public function testAddToolsThrowsWhenRequiredKeyMissing(string $missingKey): void
    {
        $tool = [
            'class' => SearchSolr::class,
            'function' => 'searchRecords',
        ];
        unset($tool[$missingKey]);
        $provider = $this->getProviderWithoutConstructor(['Tools' => ['searchRecordsAnyType' => $tool]], []);

        $this->expectException(ConfigException::class);
        $this->callMethod($provider, 'addTools', [Server::builder()]);
    }

    /**
     * Data provider for testGetRequiredSettingThrowsForMissingValue().
     *
     * @return Generator
     */
    public static function getMissingSettingData(): Generator
    {
        yield 'key entirely absent' => [['class' => 'Foo']];
        yield 'value is null' => [['class' => 'Foo', 'function' => null]];
        yield 'value is an empty string' => [['class' => 'Foo', 'function' => '']];
    }

    /**
     * Test that getRequiredSetting() throws a clear ConfigException -- naming the entry and the
     * missing key -- rather than allowing a missing config value to reach the MCP SDK.
     *
     * @param array $entry A ResourceTemplate/Tool config entry missing its 'function' setting
     *
     * @return void
     */
    #[DataProvider('getMissingSettingData')]
    public function testGetRequiredSettingThrowsForMissingValue(array $entry): void
    {
        $provider = $this->getProviderWithoutConstructor([], []);

        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage(
            "ModelContextProtocol.yaml: 'someTool' is missing required setting 'function'."
        );
        $this->callMethod($provider, 'getRequiredSetting', [$entry, 'function', 'someTool']);
    }

    /**
     * Test that getRequiredSetting() returns the value when present.
     *
     * @return void
     */
    public function testGetRequiredSettingReturnsValueWhenPresent(): void
    {
        $provider = $this->getProviderWithoutConstructor([], []);
        $this->assertSame(
            'bar',
            $this->callMethod($provider, 'getRequiredSetting', [['foo' => 'bar'], 'foo', 'someTool'])
        );
    }

    /**
     * Test that addAutoDiscovery() registers no additional tools when no AutoDiscovery config is
     * present.
     *
     * @return void
     */
    public function testAddAutoDiscoveryRegistersNoToolsWhenNotConfigured(): void
    {
        $provider = $this->getProviderWithoutConstructor([], []);
        $builder = Server::builder()
            ->setServerInfo(name: 'Test', version: '1.0')
            ->setSession(new InMemorySessionStore());
        $this->callMethod($provider, 'addAutoDiscovery', [$builder]);
        $server = $builder->build();

        $sessionId = $this->initializeSession($server);
        [$result] = $this->sendMcpRequest(
            $server,
            ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list', 'params' => []],
            $sessionId
        );
        $this->assertSame([], $result['result']['tools'] ?? null);
    }

    /**
     * Test that addAutoDiscovery() picks up capabilities in the configured scanDirs, using the real
     * example capability shipped in Capabilities/AutoDiscovery/ExampleCapabilities.php as the fixture.
     *
     * @return void
     */
    public function testAddAutoDiscoveryRegistersToolsFoundInConfiguredScanDirs(): void
    {
        $mcpConfig = [
            'AutoDiscovery' => [
                'scanDirs' => ['Capabilities/AutoDiscovery'],
            ],
        ];
        $provider = $this->getProviderWithoutConstructor($mcpConfig, []);
        $builder = Server::builder()
            ->setServerInfo(name: 'Test', version: '1.0')
            ->setSession(new InMemorySessionStore());
        $this->callMethod($provider, 'addAutoDiscovery', [$builder]);
        $server = $builder->build();

        $sessionId = $this->initializeSession($server);
        [$result] = $this->sendMcpRequest(
            $server,
            ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list', 'params' => []],
            $sessionId
        );
        $toolNames = array_column($result['result']['tools'] ?? [], 'name');
        $this->assertContains('add', $toolNames);
    }

    /**
     * Build a ServerProvider without running its constructor (which would otherwise try to create a
     * FileSessionStore under the cache directory -- a real, shared directory this test should not depend
     * on being writable). Used by every test that exercises an individual protected method directly.
     *
     * @param array $mcpConfig  MCP configuration (ModelContextProtocol.yaml)
     * @param array $siteConfig config.ini's Site section
     *
     * @return ServerProvider
     */
    protected function getProviderWithoutConstructor(array $mcpConfig, array $siteConfig): ServerProvider
    {
        $provider = $this->getInstanceWithoutConstructor(ServerProvider::class);
        $this->setProperty($provider, 'mcpConfig', $mcpConfig);
        $this->setProperty($provider, 'topConfig', ['Site' => $siteConfig['Site'] ?? []]);
        return $provider;
    }

    /**
     * Build a minimal JSON-RPC "initialize" request payload.
     *
     * @return array
     */
    protected function getInitializeRequest(): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => [],
                'clientInfo' => ['name' => 'test', 'version' => '1.0'],
            ],
        ];
    }

    /**
     * Initialize a session against a real MCP server and return the resulting session id.
     *
     * @param Server $server Server to initialize a session against
     *
     * @return string
     */
    protected function initializeSession(Server $server): string
    {
        [, $sessionId] = $this->sendMcpRequest($server, $this->getInitializeRequest(), null);
        return $sessionId;
    }

    /**
     * Send a JSON-RPC request to a real MCP server via the Streamable HTTP transport (the same
     * transport McpAction uses), and return the decoded response plus the session id to reuse for any
     * follow-up request.
     *
     * @param Server  $server    Server to send the request to
     * @param array   $payload   JSON-RPC request payload
     * @param ?string $sessionId Session id from a prior initialize call, if any
     *
     * @return array{0: array, 1: ?string}
     */
    protected function sendMcpRequest(Server $server, array $payload, ?string $sessionId): array
    {
        $body = new Stream('php://temp', 'r+');
        $body->write(json_encode($payload));
        $body->rewind();

        $request = (new ServerRequest())
            ->withMethod('POST')
            ->withHeader('Host', 'localhost')
            ->withHeader('Content-Type', 'application/json')
            ->withBody($body);
        if ($sessionId) {
            $request = $request->withHeader('Mcp-Session-Id', $sessionId);
        }

        $response = $server->run(new StreamableHttpTransport($request));
        $decoded = json_decode((string)$response->getBody(), true) ?? [];
        $newSessionId = $response->getHeaderLine('Mcp-Session-Id') ?: $sessionId;
        return [$decoded, $newSessionId];
    }
}
