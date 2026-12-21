<?php

/**
 * Unit tests for Primo Permission Handler.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2015.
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
 * @package  Search
 * @author   Oliver Goldschmidt <o.goldschmidt@tuhh.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */

namespace VuFindTest\Search\Primo;

use VuFind\Search\Primo\PrimoPermissionHandler;
use VuFind\Service\AuthorizationServiceInterface;

/**
 * Unit tests for Primo Permission Handler.
 *
 * @category VuFind
 * @package  Search
 * @author   Oliver Goldschmidt <o.goldschmidt@tuhh.de>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Site
 */
class PrimoPermissionHandlerTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Backend.
     *
     * @var BackendInterface
     */
    protected $backend;

    /**
     * Sample configuration.
     *
     * @var array
     */
    protected $primoConfig = [
        'onCampusRule' => [
            'MEMBER' => 'primo.MEMBER',
            'DEFAULT' => 'primo.defaultRule',
        ],
        'defaultCode' => 'DEFAULT',
    ];

    /**
     * Sample configuration without default.
     *
     * @var array
     */
    protected $primoConfigWithoutDefault = [
        'onCampusRule' => [
            'MEMBER' => 'primo.MEMBER',
        ],
    ];

    /**
     * Sample configuration with default with onCampusRule.
     *
     * @var array
     */
    protected $primoConfigDefaultOnly = [
        'defaultCode' => 'DEFAULT',
        'onCampusRule' => [
            'DEFAULT' => 'primo.defaultRule',
        ],
    ];

    /**
     * Sample configuration with institution code.
     *
     * @var array
     */
    protected $primoConfigInstitutionCode = [
        'defaultCode' => 'DEFAULT',
        'onCampusRule' => [
            'DEFAULT' => 'primo.defaultRule',
            'MEMBER' => 'primo.isOnCampusAtMEMBER',
        ],
        'institutionCode' => [
            'MEMBER' => 'primo.isAtMEMBER',
        ],
    ];

    /**
     * Sample configuration without default, but with institutionCode setting.
     *
     * @var array
     */
    protected $primoConfigWithoutDefaultWithInstCode = [
        'onCampusRule' => [
            'MEMBER' => 'primo.isOnCampusAtMEMBER',
        ],
        'institutionCode' => [
            'MEMBER' => 'primo.isAtMEMBER',
        ],
    ];

    /**
     * Sample configuration with default only.
     *
     * @var array
     */
    protected $primoConfigDefaultOnlyNoOnCampusRule = [
        'defaultCode' => 'DEFAULT',
    ];

    /**
     * Setup.
     */
    protected function setUp(): void
    {
    }

    /**
     * Test the handler without configuration.
     * This should throw an Exception.
     */
    public function testWithoutConfig(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('No institutionCode found.');

        new PrimoPermissionHandler([]);
    }

    /**
     * Test the handler without setting an authorization service.
     * This should always return false.
     */
    public function testWithoutAuthorizationService(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler code if permission matches
     * This should return the actual institution code (depending on config).
     */
    public function testHandlerCodeSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with('primo.MEMBER')
            ->willReturn(true);
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('MEMBER', $handler->getInstCode());
    }

    /**
     * Test the handler if permission does not match
     * This should return the default institution code
     * (if this is configured, for this test it is configured).
     */
    public function testHandlerDefaultCode(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('DEFAULT', $handler->getInstCode());
    }

    /**
     * Test the institution code setter.
     */
    public function testSetInstCode(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $handler->setInstCode('MEMBER');
        $this->assertSame('MEMBER', $handler->getInstCode());
    }

    /**
     * Test the handler if permission via member code matches.
     */
    public function testHandlerMemberAuthSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberAuthSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(true, $handler->hasPermission());
    }

    /**
     * Test the handler if permission (member and default) does not match.
     */
    public function testHandlerMemberAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerDefaultAuthSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerDefaultAuthSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(true, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerDefaultAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerDefaultAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not exist.
     */
    public function testAuthNotExisting(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfig);
        $handler->setInstCode('NOTEXISTING');
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')->willReturn(false);
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->getInstCode());
        $this->assertEquals(false, $handler->hasPermission());
    }

    /*****************
     * Tests with configuration without default
     ************/
    /**
     * Test the handler if permission matches.
     */
    public function testHandlerWithoutDefaultAuthSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigWithoutDefault);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberAuthSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(true, $handler->hasPermission());
    }

    /**
     * Test the handler if permission (member and default) does not match.
     */
    public function testHandlerWithoutDefaultAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigWithoutDefault);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler code if permission matches.
     */
    public function testHandlerWithoutDefaultCodeSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigWithoutDefault);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with('primo.MEMBER')
            ->willReturn(true);
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('MEMBER', $handler->getInstCode());
    }

    /**
     * Test the handler if permission does not match
     * This should return the default PrimoInstance code
     * (if this is configured, for this test it is configured).
     */
    public function testHandlerWithoutDefaultCodeAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigWithoutDefault);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with('primo.MEMBER')
            ->willReturn(false);
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->getInstCode());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerWithoutDefaultDefaultAuthSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigWithoutDefault);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerDefaultAuthSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerWithoutDefaultDefaultAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigWithoutDefault);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerDefaultAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /*****************
     * Tests with configuration with default and onCampusRule for default
     ************/
    /**
     * Test the handler if permission (member and default) does not match.
     */
    public function testHandlerDefaultOnlyAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigDefaultOnly);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match
     * This should return the default PrimoInstance code
     * (if this is configured, for this test it is configured).
     */
    public function testHandlerDefaultOnlyCodeAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigDefaultOnly);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerDefaultAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('DEFAULT', $handler->getInstCode());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerDefaultOnlyDefaultAuthSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigDefaultOnly);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerDefaultAuthSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(true, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerDefaultOnlyDefaultAuthNotSuccessfull(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigDefaultOnly);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.MEMBER'),
                    $this->equalTo('primo.defaultRule')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerDefaultAuthNotSuccessfullCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /*****************
     * Tests with configuration with one member and onCampusRule
     ************/
    /**
     * Test the handler if permission (member and default) does not match.
     */
    public function testHandlerMemberIsOnCampusWithDefault(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigInstitutionCode);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.defaultRule'),
                    $this->equalTo('primo.isAtMEMBER'),
                    $this->equalTo('primo.isOnCampusAtMEMBER')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberIsOnCampusCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('MEMBER', $handler->getInstCode());
        $this->assertEquals(true, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match
     * This should return the default PrimoInstance code
     * (if this is configured, for this test it is configured).
     */
    public function testHandlerMemberIsNotOnCampusWithDefault(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigInstitutionCode);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.defaultRule'),
                    $this->equalTo('primo.isAtMEMBER'),
                    $this->equalTo('primo.isOnCampusAtMEMBER')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberIsNotOnCampusCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('MEMBER', $handler->getInstCode());
        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerIsNotAMemberAndNotDefaultOnCampus(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigInstitutionCode);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.defaultRule'),
                    $this->equalTo('primo.isAtMEMBER'),
                    $this->equalTo('primo.isOnCampusAtMEMBER')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerIsNotAMemberCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('DEFAULT', $handler->getInstCode());
        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not exist.
     */
    public function testHandlerIsNotAMemberButOnDefaultCampus(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigInstitutionCode);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.defaultRule'),
                    $this->equalTo('primo.isAtMEMBER'),
                    $this->equalTo('primo.isOnCampusAtMEMBER')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerIsOnDefaultCampusCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('DEFAULT', $handler->getInstCode());
        $this->assertEquals(true, $handler->hasPermission());
    }

    /*****************
     * Tests with configuration with one member and onCampusRule
     ************/
    /**
     * Test the handler if permission (member and default) does not match.
     */
    public function testHandlerMemberIsOnCampus(): void
    {
        $handler = new PrimoPermissionHandler(
            $this->primoConfigWithoutDefaultWithInstCode
        );
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.isAtMEMBER'),
                    $this->equalTo('primo.isOnCampusAtMEMBER')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberIsOnCampusCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('MEMBER', $handler->getInstCode());
        $this->assertEquals(true, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match
     * This should return the default PrimoInstance code
     * (if this is configured, for this test it is configured).
     */
    public function testHandlerMemberIsNotOnCampus(): void
    {
        $handler = new PrimoPermissionHandler(
            $this->primoConfigWithoutDefaultWithInstCode
        );
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.isAtMEMBER'),
                    $this->equalTo('primo.isOnCampusAtMEMBER')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerMemberIsNotOnCampusCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('MEMBER', $handler->getInstCode());
        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match.
     */
    public function testHandlerIsNotAMember(): void
    {
        $handler = new PrimoPermissionHandler(
            $this->primoConfigWithoutDefaultWithInstCode
        );
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->with(
                $this->logicalOr(
                    $this->equalTo('primo.isAtMEMBER'),
                    $this->equalTo('primo.isOnCampusAtMEMBER')
                )
            )
            ->willReturnCallback(
                [$this,
                'handlerIsNotAMemberCallback']
            );
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->getInstCode());
        $this->assertEquals(false, $handler->hasPermission());
    }

    /*****************
     * Tests with configuration with default only (no default onCampusRule)
     ************/
    /**
     * Permission cannot be granted without an onCampusRule.
     */
    public function testHandlerDefaultOnlyNoOncampus(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigDefaultOnlyNoOnCampusRule);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->willReturn(false);
        $handler->setAuthorizationService($mockAuth);

        $this->assertEquals(false, $handler->hasPermission());
    }

    /**
     * Test the handler if permission does not match
     * This should return the default PrimoInstance code
     * (if this is configured, for this test it is configured).
     */
    public function testHandlerDefaultOnlyCodeNoOncampus(): void
    {
        $handler = new PrimoPermissionHandler($this->primoConfigDefaultOnlyNoOnCampusRule);
        $mockAuth = $this->createMock(AuthorizationServiceInterface::class);
        $mockAuth->method('isGranted')
            ->willReturn(false);
        $handler->setAuthorizationService($mockAuth);

        $this->assertSame('DEFAULT', $handler->getInstCode());
    }

    /*****************
     * Callback helper functions
     ************/

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     */
    public function handlerMemberAuthNotSuccessfullCallback(): bool
    {
        return false;
    }

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     *
     * @param string $param Parameter name
     */
    public function handlerMemberAuthSuccessfullCallback($param): bool
    {
        return $param == 'primo.MEMBER';
    }

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     *
     * @param string $param Parameter name
     */
    public function handlerDefaultAuthSuccessfullCallback($param): bool
    {
        return $param == 'primo.defaultRule';
    }

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     */
    public function handlerDefaultAuthNotSuccessfullCallback(): bool
    {
        return false;
    }

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     *
     * @param string $param Parameter name
     */
    public function handlerMemberIsOnCampusCallback($param): bool
    {
        if ($param == 'primo.defaultRule') {
            return false;
        }
        if ($param == 'primo.isAtMEMBER') {
            return true;
        }
        return $param == 'primo.isOnCampusAtMEMBER';
    }

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     *
     * @param string $param Parameter name
     */
    public function handlerMemberIsNotOnCampusCallback($param): bool
    {
        if ($param == 'primo.defaultRule') {
            return false;
        }
        return $param == 'primo.isAtMEMBER';
    }

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     */
    public function handlerIsNotAMemberCallback(): bool
    {
        return false;
    }

    /**
     * Helper function (Callback) to inject different return values
     * for the mock object with different parameters.
     *
     * @param string $param Parameter name
     */
    public function handlerIsOnDefaultCampusCallback($param): bool
    {
        return $param == 'primo.defaultRule';
    }
}
