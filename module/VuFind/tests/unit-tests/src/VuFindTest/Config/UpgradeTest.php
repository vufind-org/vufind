<?php

/**
 * Config Upgrade Test Class.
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

namespace VuFindTest\Config;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use VuFind\Config\ConfigManagerInterface;
use VuFind\Config\ConfigSettingCaseChecker;
use VuFind\Config\PathResolver;
use VuFind\Config\Upgrade;
use VuFindTest\Feature\ConfigRelatedServicesTrait;

/**
 * Config Upgrade Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Chris Hallberg <challber@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class UpgradeTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\FixtureTrait;
    use \VuFindTest\Feature\ReflectionTrait;
    use ConfigRelatedServicesTrait;

    /**
     * Target upgrade version.
     */
    protected string $targetVersion = '11.1';

    /**
     * Assert that the upgrader produced the expected warning(s).
     *
     * @param Upgrade         $upgrader Upgrade object
     * @param string|string[] $expected Warning or warnings expected
     * @param string          $message  Custom error message (empty by default)
     *
     * @return void
     */
    protected function assertContainsWarnings(Upgrade $upgrader, string|array $expected, string $message = ''): void
    {
        $actualWarnings = $upgrader->getWarnings();
        foreach ((array)$expected as $expectedWarning) {
            $this->assertContains($expectedWarning, $actualWarnings, $message);
        }
    }

    /**
     * Get an upgrade object for the specified source version:
     *
     * @param string $fixture Fixture
     *
     * @return Upgrade
     */
    protected function getUpgrader(string $fixture): Upgrade
    {
        $container = $this->getContainerWithConfigRelatedServices(
            localDir: $this->getFixtureDir() . 'configs/' . $fixture,
            localSubDir: ''
        );
        $moduleConfig = include APPLICATION_PATH . '/module/VuFind/config/module.config.php';
        return new Upgrade(
            $container->get(PathResolver::class),
            $container->get(ConfigManagerInterface::class),
            new ConfigSettingCaseChecker($moduleConfig)
        );
    }

    /**
     * Run config upgrader with fixture.
     *
     * @param string $fixture Fixture
     *
     * @return Upgrade
     */
    protected function runAndGetConfigUpgrader(string $fixture): Upgrade
    {
        $upgrader = $this->getUpgrader($fixture);
        $upgrader->setWriteMode(false);
        $upgrader->run($this->targetVersion);
        return $upgrader;
    }

    /**
     * Data provider for testDatabaseUpgrade().
     *
     * @return \Iterator
     */
    public static function databaseUpgradeProvider(): \Iterator
    {
        yield 'legacy and new formats' => [
            'database-both-formats',
            // New format should take precedence:
            [
                'use_ssl' => '',
                'verify_server_certificate' => '',
                'database_driver' => 'mysql',
                'database_username' => 'notroot',
                'database_password' => 'password',
                'database_host' => 'localhost',
                'database_port' => '3306',
                'database_name' => 'vufind',
            ],
        ];
        yield 'legacy format only' => [
            'database-legacy-format',
            [
                'use_ssl' => '',
                'verify_server_certificate' => '',
                'database' => 'mysql://user:pass@localhost/vufind_custom',
            ],
        ];
        yield 'new format only' => [
            'database-new-format',
            [
                'use_ssl' => '',
                'verify_server_certificate' => '',
                'database_driver' => 'mysql',
                'database_username' => 'notroot',
                'database_password' => 'password',
                'database_host' => 'localhost',
                'database_port' => '3306',
                'database_name' => 'vufind',
            ],
        ];
        yield 'new format only, with file-based password' => [
            'database-new-format-password-file',
            [
                'use_ssl' => '',
                'verify_server_certificate' => '',
                'database_driver' => 'mysql',
                'database_username' => 'notroot',
                'database_password_file' => '/path/to/secret',
                'database_host' => 'localhost',
                'database_port' => '3306',
                'database_name' => 'vufind',
            ],
        ];
    }

    /**
     * Test database upgrade in config.ini.
     *
     * @param string $fixture  Fixture file
     * @param array  $expected Expected result
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('databaseUpgradeProvider')]
    public function testDatabaseUpgrade(string $fixture, array $expected): void
    {
        $upgrader = $this->runAndGetConfigUpgrader($fixture);
        $results = $upgrader->getNewConfigs();
        $this->assertEquals($expected, $results['config']['Database']);
    }

    /**
     * Test generator upgrade.
     *
     * @return void
     */
    public function testDefaultGenerator(): void
    {
        // We expect the upgrader to switch default values:
        $upgrader = $this->runAndGetConfigUpgrader('defaultgenerator');
        $results = $upgrader->getNewConfigs();
        $this->assertEquals(
            'VuFind ' . $this->targetVersion,
            $results['config']['Site']['generator']
        );

        // We expect the upgrader not to change custom values:
        $upgrader = $this->runAndGetConfigUpgrader('customgenerator');
        $results = $upgrader->getNewConfigs();
        $this->assertEquals(
            'Custom Generator',
            $results['config']['Site']['generator']
        );
    }

    /**
     * Test searches cache setting migration.
     *
     * @return void
     */
    public function testSearchCacheUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('search-cache-disabled');
        $results = $upgrader->getNewConfigs();
        $this->assertNull($results['searches']['Cache'] ?? null);
        $this->assertTrue((bool)$results['config']['CacheConfigName_searchspecs']['disabled']);

        $upgrader = $this->runAndGetConfigUpgrader('search-cache-enabled');
        $results = $upgrader->getNewConfigs();
        $this->assertNull($results['searches']['Cache'] ?? null);
        $this->assertNull($results['config']['CacheConfigName_searchspecs']['disabled'] ?? null);
    }

    /**
     * Test spellchecker changes.
     *
     * @return void
     */
    public function testSpelling(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('spelling');
        $results = $upgrader->getNewConfigs();

        // Make sure spellcheck 'simple' is replaced by 'dictionaries'
        $this->assertFalse(isset($results['config']['Spelling']['simple']));
        $this->assertTrue(isset($results['config']['Spelling']['dictionaries']));
    }

    /**
     * Test new items ILS method removal.
     *
     * @return void
     */
    public function testIlsNewItems(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('ilsnewitems');
        $results = $upgrader->getNewConfigs();

        // Make sure the ILS method is switched to disabled and the deprecated setting is removed:
        $expectedNewItemDeprecationWarning = 'The searches.ini [NewItem] method setting of "ils" has been '
        . 'removed; you should enable change tracking (if not already done) and switch to "solr". For now, new '
        . 'item search has been disabled.';
        $this->assertSame([$expectedNewItemDeprecationWarning], $upgrader->getWarnings());
        $this->assertSame('disabled', $results['searches']['NewItem']['method']);
        $this->assertFalse(isset($results['searches']['NewItem']['result_pages']));
    }

    /**
     * Data provider for testSyndetics.
     *
     * @return \Iterator
     */
    public static function syndeticsProvider(): \Iterator
    {
        yield 'syndeticsurl' => ['syndeticsurl'];
        yield 'syndeticsplus' => ['syndeticsplus'];
    }

    /**
     * Test Syndetics upgrade.
     *
     * @param string $fixtureDir Fixture directory
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('syndeticsProvider')]
    public function testSyndetics(string $fixtureDir): void
    {
        // Test upgrading an SSL URL
        $upgrader = $this->runAndGetConfigUpgrader($fixtureDir);
        $results = $upgrader->getNewConfigs();
        $this->assertFalse(isset($results['config']['Syndetics']['url']));
        $this->assertFalse(isset($results['config']['Syndetics']['use_ssl']));
        $this->assertFalse(isset($results['config']['Syndetics']['plus']));
        $this->assertFalse(isset($results['config']['Syndetics']['plus_id']));
    }

    /**
     * Test Google preview setting upgrade.
     *
     * @return void
     */
    public function testGooglePreviewUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('googlepreview');
        $results = $upgrader->getNewConfigs();
        $this->assertEquals(
            'noview,full',
            $results['config']['Content']['GoogleOptions']['link']
        );
    }

    /**
     * Test permission upgrade.
     *
     * @return void
     */
    public function testPermissionUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('permissions');
        $results = $upgrader->getNewConfigs();

        // Admin assertions:
        $this->assertFalse(isset($results['config']['AdminAuth']));
        $adminConfig = [
            'ipRegEx' => '/1\.2\.3\.4|1\.2\.3\.5/',
            'username' => ['username1', 'username2'],
            'permission' => 'access.AdminModule',
        ];
        $this->assertEquals(
            $adminConfig,
            $results['permissions']['access.AdminModule']
        );

        // Summon assertions
        $this->assertFalse(isset($results['Summon']['Auth']));
        $summonConfig = [
            'role' => ['loggedin'],
            'ipRegEx' => '/1\.2\.3\.4|1\.2\.3\.5/',
            'boolean' => 'OR',
            'permission' => 'access.SummonExtendedResults',
        ];
        $this->assertEquals(
            $summonConfig,
            $results['permissions']['access.SummonExtendedResults']
        );

        // EDS assertions:
        $eitConfig = ['role' => ['guest', 'loggedin'], 'permission' => 'access.EDSModule'];
        $this->assertEquals(
            $eitConfig,
            $results['permissions']['default.EDSModuleAccess']
        );

        // EIT assertions:
        $eitConfig = ['role' => 'loggedin', 'permission' => 'access.EITModule'];
        $this->assertEquals(
            $eitConfig,
            $results['permissions']['default.EITModule']
        );

        // EPF assertions:
        $eitConfig = ['role' => ['guest', 'loggedin'], 'permission' => 'access.EPFModule'];
        $this->assertEquals(
            $eitConfig,
            $results['permissions']['default.EPFModule']
        );

        // Primo assertions:
        $this->assertFalse(isset($results['Primo']['Institutions']['code']));
        $this->assertFalse(isset($results['Primo']['Institutions']['regex']));
        $this->assertEquals(
            'DEFAULT',
            $results['Primo']['Institutions']['defaultCode']
        );
        $expectedRegex = [
            'MEMBER1' => '/^1\.2\..*/',
            'MEMBER2' => ['/^2\.3\..*/', '/^3\.4\..*/'],
        ];
        foreach ($expectedRegex as $code => $regex) {
            $perm = "access.PrimoInstitution.$code";
            $this->assertEquals(
                $perm,
                $results['Primo']['Institutions']["onCampusRule['$code']"]
            );
            $permDetails = [
                'ipRegEx' => $regex,
                'permission' => $perm,
            ];
            $this->assertEquals($permDetails, $results['permissions'][$perm]);
        }

        $this->assertEquals(
            [
                'defaultDeniedActionBehavior' => 'message:Unavailable',
                'defaultDeniedTemplateBehavior' => '',
                'controllerAccess' => [
                    'VuFind\Controller\SearchController' => 'Default.search',
                    '*' => 'Default.all',
                ],
                'actionAccess' => [
                    '*' => 'Default.all',
                ],
            ],
            $results['permissionBehavior']['global']
        );
        $this->assertEquals(
            [
                'deniedActionBehavior' => 'promptLogin',
            ],
            $results['permissionBehavior']['Foo']
        );
        $this->assertSame(
            [
                'WARNING: You have at least one controllerAccess setting in permissionBehavior.ini that VuFind no'
                . ' longer supports. You should replace any controllerAccess setting with a corresponding'
                . ' actionAccess setting.',
            ],
            $upgrader->getWarnings()
        );
    }

    /**
     * Data provider for testSimpleWarnings().
     *
     * @return \Iterator<(int | string), array<mixed>>
     */
    public static function simpleWarningsProvider(): \Iterator
    {
        yield 'booksite' => [
            'booksite',
            'The [Booksite] section of config.ini is no longer supported.',
        ];
        yield 'umask' => [
            'umaskwarning',
            'The Cache umask setting never worked as intended and is no longer supported; '
            . 'if you need a custom umask, please configure it at the operating system level.',
        ];
        yield 'worldcat' => [
            'worldcatwarnings',
            'The [WorldCat] section of config.ini has been removed following'
            . ' the shutdown of the v1 WorldCat search API; use WorldCat2.ini instead.',
        ];
    }

    /**
     * Test upgrades that are expected to trigger a single warning.
     *
     * @param string $fixture         Fixture to load
     * @param string $expectedWarning Expected warning
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('simpleWarningsProvider')]
    public function testSimpleWarnings(string $fixture, string $expectedWarning): void
    {
        $upgrader = $this->runAndGetConfigUpgrader($fixture);
        $this->assertSame([$expectedWarning], $upgrader->getWarnings());
    }

    /**
     * Test [Piwik] / [Matomo] section conflict handling.
     *
     * @return void
     */
    public function testPiwikAndMatomoConflict(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('piwik-and-matomo');
        $configs = $upgrader->getNewConfigs();
        $this->assertEquals(
            ['url' => 'bar', 'site_id' => 2],
            $configs['config']['Matomo']
        );
        $this->assertContainsWarnings(
            $upgrader,
            'You are using the deprecated [Piwik] section for analytics but also have [Matomo] settings.'
            . ' The [Piwik] settings have been removed.'
        );
    }

    /**
     * Test [Piwik] getting upgraded to [Matomo].
     *
     * @return void
     */
    public function testPiwikUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('piwik');
        $configs = $upgrader->getNewConfigs();
        $this->assertEquals(
            ['url' => 'foo', 'site_id' => 1],
            $configs['config']['Matomo']
        );
    }

    /**
     * Test Google-related warnings.
     *
     * @return void
     */
    public function testGoogleWarnings(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('googlewarnings');
        $this->assertContainsWarnings(
            $upgrader,
            [
                'The [GoogleSearch] section of config.ini is no longer supported due to changes in Google APIs.',
                'Google Maps is no longer a supported Content/recordMap option; please review your config.ini.',
            ]
        );
        $results = $upgrader->getNewConfigs();
        $this->assertFalse(isset($results['config']['Content']['recordMap']));
        $this->assertFalse(
            isset($results['config']['Content']['googleMapApiKey'])
        );
    }

    /**
     * Data provider for testEbscoUpgrades.
     *
     * @return \Iterator
     */
    public static function ebscoUpgradeProvider(): \Iterator
    {
        yield [
            'eds',
            'EDS',
        ];
        yield [
            'epf',
            'EPF',
        ];
    }

    /**
     * Test EDS and EPF upgrades.
     *
     * @param string $backend    Name of the backend
     * @param string $configName Configuration name, EDS or EPF
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('ebscoUpgradeProvider')]
    public function testEbscoUpgrade(string $backend, string $configName): void
    {
        $upgrader = $this->runAndGetConfigUpgrader($backend);
        $this->assertSame([], $upgrader->getWarnings());
        $results = $upgrader->getNewConfigs();
        $this->assertEquals(
            ['foo' => 'bar'],
            $results[$configName]['Facets']
        );
        $this->assertEquals(
            'list_test',
            $results[$configName]['General']['default_view']
        );
        $this->assertEquals(
            'result_list_top,record_view',
            $results[$configName]['General']['show_restricted_view_warning']
        );
    }

    /**
     * Test EDS record data formatter upgrade with legacy default configs in EDS.ini.
     *
     * @return void
     */
    public function testEDSRecordDataFormatterUpgradeSimple(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('eds-record-data-formatter-default');
        $this->assertSame([], $upgrader->getWarnings());
        $results = $upgrader->getNewConfigs();
        $edsConfig = $results['EDS'];
        $this->assertArrayNotHasKey('ItemCoreFilter', $edsConfig);
        $this->assertArrayNotHasKey('ItemResultListFilter', $edsConfig);
        $this->assertArrayNotHasKey('AuthorDisplay', $edsConfig);
    }

    /**
     * Test EDS record data formatter upgrade with changes to legacy configs in EDS.ini.
     *
     * @return void
     */
    public function testEDSRecordDataFormatterUpgradeAdvanced(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('eds-record-data-formatter-advanced');
        $this->assertSame([], $upgrader->getWarnings());
        $results = $upgrader->getNewConfigs();
        $edsConfig = $results['EDS'];
        $edsRecordDataFormatterConfig = $results['RecordDataFormatter/EDS'];
        $this->assertArrayNotHasKey('ItemCoreFilter', $edsConfig);
        $this->assertArrayNotHasKey('ItemResultListFilter', $edsConfig);
        $this->assertArrayNotHasKey('AuthorDisplay', $edsConfig);
        $this->assertContains(
            'CoreAuthors',
            $edsRecordDataFormatterConfig['CoreItems']['extraLineOptions']
        );

        $this->checkFilterConfig($edsRecordDataFormatterConfig, 'CoreItems', 'Label', 'Availability');
        $this->checkFilterConfig($edsRecordDataFormatterConfig, 'CoreItems', 'Group', 'URL');
        $this->checkFilterConfig($edsRecordDataFormatterConfig, 'CoreItems', 'Group', 'AuInfo');
        $this->checkFilterConfig($edsRecordDataFormatterConfig, 'ResultListItems', 'Label', 'Availability');
        $this->checkFilterConfig($edsRecordDataFormatterConfig, 'ResultListItems', 'Group', 'Su');
        $this->checkFilterConfig($edsRecordDataFormatterConfig, 'ResultListItems', 'Group', 'URL');

        $this->assertEquals(
            'getPrimaryAuthorsWithHighlighting',
            $edsRecordDataFormatterConfig['CoreAuthors']['multiAltDataMethod']
        );
        $this->assertEquals(
            5,
            $edsRecordDataFormatterConfig['CoreAuthors']['limit']
        );
        $this->assertArrayNotHasKey('multiAltDataMethod', $edsRecordDataFormatterConfig['ResultListAuthors']);
        $this->assertArrayNotHasKey('limit', $edsRecordDataFormatterConfig['ResultListAuthors']);
    }

    /**
     * Check filter config.
     *
     * @param array  $recordDataFormatterConfig RecordDataFormatter config
     * @param string $section                   Section to check
     * @param string $lineIdentifierKey         Expected identifier key
     * @param string $lineIdentifierValue       Expected identifier value
     *
     * @return void
     */
    protected function checkFilterConfig(
        array $recordDataFormatterConfig,
        string $section,
        string $lineIdentifierKey,
        string $lineIdentifierValue
    ): void {
        $filterSection = "{$section}_Filter_{$lineIdentifierKey}_$lineIdentifierValue";
        $this->assertContains(
            $filterSection,
            $recordDataFormatterConfig[$section]['extraLineOptions']
        );
        $this->assertEquals(
            [
                'lineIdentifierKey' => $lineIdentifierKey,
                'lineIdentifierValue' => $lineIdentifierValue,
                'multiEnabled' => false,
            ],
            $recordDataFormatterConfig[$filterSection]
        );
    }

    /**
     * Test Primo upgrade.
     *
     * @return void
     */
    public function testPrimoUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('primo');
        $this->assertSame([], $upgrader->getWarnings());
        $results = $upgrader->getNewConfigs();
        $this->assertEquals(
            'http://my-id.hosted.exlibrisgroup.com:1701',
            $results['Primo']['General']['url']
        );
    }

    /**
     * Test bad theme warning.
     *
     * @return void
     */
    public function testBadThemeWarning(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('badtheme');
        $expectedWarning = 'WARNING: This version of VuFind does not support the doesnotexist theme. '
            . 'Your config.ini [Site] theme setting has been reset to the default: sandal5. '
            . 'You may need to reimplement your custom theme.';
        $this->assertContainsWarnings($upgrader, $expectedWarning);
        $results = $upgrader->getNewConfigs();
        $this->assertEquals(
            'sandal5',
            $results['config']['Site']['theme']
        );
        // Ensure that the sandal5 theme still exists; if we get rid of it in future, this
        // test will fail as a reminder to update the default in the Upgrade class.
        $this->assertDirectoryExists(APPLICATION_PATH . '/themes/sandal5');
    }

    /**
     * Test deprecated Amazon/Booksite cover content warnings.
     *
     * @return void
     */
    public function testObsoleteCoverWarning(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('amazoncover');
        foreach (['Amazon', 'Booksite'] as $service) {
            $this->assertContainsWarnings(
                $upgrader,
                "WARNING: You have $service content enabled, but VuFind no longer sup"
                . "ports it. You should remove $service references from config.ini.",
                "Missing $service warning"
            );
        }
    }

    /**
     * Data provider for testObsoleteCaptchaSettingWarning().
     *
     * @return Generator<string, array<string>>
     */
    public static function obsoleteCaptchaSettingProvider(): Generator
    {
        yield 'image_fontSize' => ['captcha-fontsize'];
        yield 'image_dotNoiseLevel' => ['captcha-dotnoiselevel'];
        yield 'image_lineNoiseLevel' => ['captcha-linenoiselevel'];
    }

    /**
     * Test that deprecated image CAPTCHA settings trigger a warning.
     *
     * @param string $fixture Fixture to load for test
     *
     * @return void
     */
    #[DataProvider('obsoleteCaptchaSettingProvider')]
    public function testObsoleteCaptchaSettingWarning(string $fixture): void
    {
        $upgrader = $this->runAndGetConfigUpgrader($fixture);
        $this->assertContainsWarnings(
            $upgrader,
            'The image captcha settings in the [Captcha] section of config.ini have changed. Please review and'
            . ' adjust as required.',
            'Missing image CAPTCHA warning for fixture: ' . $fixture
        );
    }

    /**
     * Test deprecated Amazon/Booksite review content warnings.
     *
     * @return void
     */
    public function testObsoleteReviewWarnings(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('amazonreview');
        foreach (['Amazon', 'Booksite'] as $service) {
            $this->assertContainsWarnings(
                $upgrader,
                "WARNING: You have $service content enabled, but VuFind no longer sup"
                . "ports it. You should remove $service references from config.ini.",
                "Missing $service warning"
            );
        }
    }

    /**
     * Test ReCaptcha setting migration.
     *
     * @return void
     */
    public function testReCaptcha(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('recaptcha');
        $results = $upgrader->getNewConfigs();
        $captcha = $results['config']['Captcha'];
        $this->assertEquals('public', $captcha['recaptcha_siteKey']);
        $this->assertEquals('private', $captcha['recaptcha_secretKey']);
        $this->assertEquals('theme', $captcha['recaptcha_theme']);
        $this->assertEquals(['recaptcha'], $captcha['types']);
    }

    /**
     * Data provider for testMailRequireLoginMigration().
     *
     * @return \Iterator
     */
    public static function mailRequireLoginProvider(): \Iterator
    {
        yield 'false' => ['email-require-login-false', 'enabled'];
        yield 'true' => ['email-require-login-true', 'require_login'];
    }

    /**
     * Test migration of [Mail] require_login setting.
     *
     * @param string $fixture  Fixture to load
     * @param string $expected Expected migrated setting
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('mailRequireLoginProvider')]
    public function testMailRequireLoginMigration(string $fixture, string $expected): void
    {
        $upgrader = $this->runAndGetConfigUpgrader($fixture);
        $results = $upgrader->getNewConfigs();
        $this->assertFalse(isset($results['config']['Mail']['require_login']));
        $this->assertEquals($expected, $results['config']['Mail']['email_action']);
    }

    /**
     * Data provider for testLdapUriMigration.
     *
     * @return \Iterator
     */
    public static function ldapUriMigrationProvider(): \Iterator
    {
        yield 'host and port' => ['ldaphostandport', 'ldap://foo:123'];
        yield 'uri already present' => ['ldapuri', 'ldap://foo'];
        yield 'host only' => ['ldaphost', 'ldap://foo:389'];
        yield 'port only' => ['ldapport', 'ldap://localhost:123'];
    }

    /**
     * Test migration of [LDAP] host/port settings.
     *
     * @param string $fixture  Fixture to load
     * @param string $expected Expected migrated uri setting
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('ldapUriMigrationProvider')]
    public function testLdapUriMigration(string $fixture, string $expected): void
    {
        $upgrader = $this->runAndGetConfigUpgrader($fixture);
        $results = $upgrader->getNewConfigs();
        $this->assertFalse(isset($results['config']['LDAP']['host']));
        $this->assertFalse(isset($results['config']['LDAP']['port']));
        $this->assertEquals($expected, $results['config']['LDAP']['uri']);
    }

    /**
     * Test upgrades without a special logic.
     *
     * @return void
     */
    public function testDefaultUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('default-upgrade');
        $results = $upgrader->getNewConfigs();
        $authorityConfig = $results['authority'];
        $this->assertEquals('CustomHandler', $authorityConfig['General']['default_handler']);
        $this->assertEquals('relevance', $authorityConfig['General']['default_sort']);
        // check that only default full sections included in the base config are added
        $this->assertFalse(isset($authorityConfig['Sort']));
    }

    /**
     * Test citation format upgrade.
     *
     * @return void
     */
    public function testCitationFormatUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('citation-format');
        $configs = $upgrader->getNewConfigs();
        $this->assertEquals(
            'APA,Chicago',
            $configs['config']['Citation']['formats']
        );
        $this->assertFalse(isset($configs['config']['Record']['citation_formats']));
    }

    /**
     * Test upgrades for subject limit config.
     *
     * @return void
     */
    public function testSubjectLimitUpgrade(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('subject-limit');
        $results = $upgrader->getNewConfigs();
        $config = $results['config'];
        $this->assertFalse(isset($config['Record']['subjectLimit']));
        $recordDataFormatterConfig = $results['RecordDataFormatter/DefaultRecord'];
        $this->assertEquals(
            [
                'truncateRows' => 5,
                'truncateTopToggle' => 30,
                'truncateElement' => '.subject-line',
            ],
            $recordDataFormatterConfig['Field_Subjects']
        );
    }

    /**
     * Test character case normalization.
     *
     * @return void
     */
    public function testCaseNormalization(): void
    {
        $upgrader = $this->runAndGetConfigUpgrader('case-normalization');
        $results = $upgrader->getNewConfigs();

        // config.ini
        $config = $results['config'] ?? [];
        $this->assertSame('bar', $config['Site']['foo'] ?? null);
        $this->assertSame('ILS', $config['Authentication']['method'] ?? null);
        $this->assertSame('MultiBackend', $config['Catalog']['driver'] ?? null);
        $this->assertSame(['demo', 'dumb'], $config['Captcha']['types'] ?? null);
        $this->assertSame('Syndetics:foo', $config['Content']['summaries'] ?? null);
        $this->assertSame('Syndetics:foo,Demo', $config['Content']['toc'] ?? null);
        $this->assertSame('Demo,custom', $config['Content']['authorNotes'] ?? null);
        $this->assertSame('OpenLibrary,HathiTrust', $config['Content']['previews'] ?? null);

        // RecordTabs.ini
        $tabConfig = $results['RecordTabs'] ?? [];
        $this->assertSame(
            [
                'Holdings' => 'HoldingsILS',
                'TOC' => 'TOC',
            ],
            $tabConfig['VuFind\RecordDriver\DefaultRecord']['tabs'] ?? null
        );
        $this->assertArrayHasKey('defaultTab', $tabConfig['VuFind\RecordDriver\DefaultRecord']);
        // This would be null, but we don't currently use INI_SCANNER_TYPED with parse_ini_file:
        $this->assertSame('', $tabConfig['VuFind\RecordDriver\DefaultRecord']['defaultTab']);
        $this->assertSame(
            [
                'Holdings' => 'HoldingsILS',
                'TOC' => 'TOC',
            ],
            $tabConfig['VuFind\RecordDriver\DefaultRecord']['tabs'] ?? null
        );
        $this->assertSame('TOC', $tabConfig['VuFind\RecordDriver\Foo']['defaultTab'] ?? null);
        $this->assertSame(
            [
                'UserComments',
            ],
            $tabConfig['VuFind\RecordDriver\Foo']['backgroundLoadedTabs'] ?? null
        );

        // HierarchyDefault.ini
        $this->assertSame('Solr', $results['HierarchyDefault']['HierarchyTree']['treeSource'] ?? null);
        $this->assertSame('HTMLTree', $results['HierarchyDefault']['HierarchyTree']['treeRenderer'] ?? null);

        // HierarchyFlat.ini
        $this->assertSame('HTMLTree', $results['HierarchyFlat']['HierarchyTree']['treeRenderer'] ?? null);

        // searches.ini
        $searches = $results['searches'] ?? [];
        $this->assertSame('Solr', $searches['Autocomplete']['default_handler'] ?? null);
        $this->assertSame('Solr:Title', $searches['Autocomplete_Types']['Title'] ?? null);
        $this->assertSame('None', $searches['Autocomplete_Types']['Author'] ?? null);
        $this->assertSame('SolrCN', $searches['Autocomplete_Types']['CallNumber'] ?? null);
        $this->assertSame(
            [
                'TopFacets:ResultsTop',
                'SpellingSuggestions',
            ],
            $searches['General']['default_top_recommend'] ?? null
        );
        $this->assertSame(
            [
                'SwitchQuery::wildcard:truncatechar',
                'RemoveFilters',
            ],
            $searches['NoResultsRecommendations']['CallNumber'] ?? null
        );

        // permissions.ini
        $this->assertSame(
            [
                'require' => 'ANY',
                'role' => 'loggedin',
                'permission' => 'primoOnCampus.MYINSTITUTION',
                'ipRange' => ['1.2.3.1-1.2.3.254'],
            ],
            $results['permissions']['default.primoOnCampusRule'] ?? null
        );

        // channels.ini
        $channels = $results['channels'] ?? [];
        $this->assertSame('Solr', $channels['General']['default_home_source'] ?? null);

        $this->assertSame(['Facets:provider.Facets.home'], $channels['source.Solr']['home'] ?? null);
        $this->assertSame(['SimilarItems', 'Facets'], $channels['source.Solr']['record'] ?? null);
        $this->assertArrayNotHasKey('source.solr', $channels);

        $this->assertArrayHasKey('provider.Facets.home', $channels);
        $this->assertArrayNotHasKey('provider.facets.home', $channels);

        $this->assertArrayHasKey('provider.Facets.Summon.home', $channels);
        $this->assertArrayNotHasKey('provider.facets.Summon.home', $channels);
    }
}
