<?php

/**
 * Mink account actions test class.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2011.
 * Copyright (C) The National Library of Finland 2022-2025.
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
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */

namespace VuFindTest\Mink;

use Doctrine\ORM\EntityManager;
use VuFind\Db\Service\UserService;

use function count;

/**
 * Mink account actions test class.
 *
 * Class must be final due to use of "new static()" by LiveDatabaseTrait.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */
final class AccountActionsTest extends \VuFindTest\Integration\MinkTestCase
{
    use \VuFindTest\Feature\EmailTrait;
    use \VuFindTest\Feature\LiveDatabaseTrait;
    use \VuFindTest\Feature\UserCreationTrait;
    use \VuFindTest\Feature\DemoDriverTestTrait;

    /**
     * Standard setup method.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void
    {
        static::failIfDataExists();
    }

    /**
     * Test creating an account.
     *
     * @return void
     */
    public function testCreateAccount(): void
    {
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl());
        $page = $session->getPage();

        // Create account
        $this->clickCss($page, '#loginOptions a');
        $this->clickCss($page, '.modal-body .createAccountLink');
        $this->fillInAccountForm($page);
        $this->clickCss($page, '.modal-body .btn.btn-primary');

        // Log out
        $this->clickCss($page, '.logoutOptions a.logout');
    }

    /**
     * Data provider for testLogin().
     *
     * @return \Iterator
     */
    public static function loginTestProvider(): \Iterator
    {
        yield 'default behavior' => [];
        yield 'send to account' => [true];
        yield 'do not send to account' => [false];
    }

    /**
     * Test login.
     *
     * @param ?bool $sendUserToAccount Send user to account after login (null for default behavior)
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testCreateAccount')]
    #[\PHPUnit\Framework\Attributes\DataProvider('loginTestProvider')]
    public function testLogin(?bool $sendUserToAccount = null): void
    {
        // If $sendUserToAccount is null, we won't change any configurations, but since the default
        // expected behavior is "do not send," subsequent checks will work equivalently whether the
        // variable is set to false or null.
        if ($sendUserToAccount !== null) {
            $this->changeConfigs(
                [
                    'config' => [
                        'Site' => ['logInToAccount' => $sendUserToAccount],
                    ],
                ]
            );
        }

        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl() . '/Record/testsample1');
        $page = $session->getPage();

        // Log in
        $this->clickCss($page, '#loginOptions a');
        $this->fillInLoginForm($page, 'username1', 'test', !$sendUserToAccount);
        $this->submitLoginForm($page, !$sendUserToAccount);
        $this->waitForPageLoad($page);

        $currentUrl = $session->getCurrentUrl();
        if ($sendUserToAccount) {
            // Check that user is sent to account
            $this->assertStringContainsString('Account/Home', $currentUrl);
            $this->assertSame('Saved Items', $page->find('css', '.mainbody h1')->getText());
        } else {
            // Check that user is sent back to referrer.
            $this->assertStringContainsString('/Record/testsample1', $currentUrl);
            $this->assertStringContainsString(
                'Journal of rational emotive therapy',
                $page->find('css', '.mainbody h1')->getText()
            );
        }

        // Log out
        $this->clickCss($page, '.logoutOptions a.logout');
    }

    /**
     * Test changing a password.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testCreateAccount')]
    public function testChangePassword(): void
    {
        // Go to profile page:
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl('/Account/Profile'));
        $page = $session->getPage();

        // Log in
        $this->clickCss($page, '#loginOptions a');
        $this->fillInLoginForm($page, 'username1', 'test');
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        $this->waitForPageLoad($page);

        // Now click change password button:
        $this->findAndAssertLink($page, 'Change Password')->click();

        // Change the password (but get the old password wrong)
        $this->fillInChangePasswordForm($page, 'bad', 'good');
        $this->clickCss($page, '#newpassword .btn.btn-primary');
        $this->assertSame(
            'Invalid login -- please try again.',
            $this->findCssAndGetText($page, '.alert-danger')
        );

        // Change the password successfully:
        $this->fillInChangePasswordForm($page, 'test', 'good');
        $this->clickCss($page, '#newpassword .btn.btn-primary');
        $this->assertSame(
            'Your password has successfully been changed',
            $this->findCssAndGetText($page, '.alert-success')
        );

        // Log out
        $this->clickCss($page, '.logoutOptions a.logout');
        $this->waitForPageLoad($page);

        // Log back in (using old credentials, which should now fail):
        $this->clickCss($page, '#loginOptions a');
        $this->fillInLoginForm($page, 'username1', 'test');
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        $this->assertLightboxWarning($page, 'Invalid login -- please try again.');

        // Now log in successfully:
        $this->fillInLoginForm($page, 'username1', 'good');
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        $this->waitForPageLoad($page);

        // One final log out (to confirm that log in really worked).
        $this->clickCss($page, '.logoutOptions a.logout');
    }

    /**
     * Test username case-insensitivity.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testChangePassword')]
    public function testCaseInsensitiveUsername(): void
    {
        $session = $this->getMinkSession();
        $page = $session->getPage();

        // Go to profile page:
        $session->visit($this->getVuFindUrl('/Account/Profile'));

        // Log back in using UPPERCASE version of username (it was created in lowercase above).
        $this->clickCss($page, '#loginOptions a');
        $this->fillInLoginForm($page, 'USERNAME1', 'good');
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        $this->waitForPageLoad($page);

        // Confirm that we logged in based on the presence of a "change password" link.
        $this->findAndAssertLink($page, 'Change Password');
    }

    /**
     * Data provider for testLoginWithSessionSettings().
     *
     * @return \Iterator
     */
    public static function sessionSettingsProvider(): \Iterator
    {
        yield 'unencrypted file' => ['File', false];
        yield 'encrypted file' => ['File', true];
        yield 'unencrypted database' => ['Database', false];
        yield 'encrypted database' => ['Database', true];
    }

    /**
     * Test that we can log in successfully using various session settings.
     *
     * @param string $type   Session handler to use
     * @param bool   $secure Should we enable secure session mode?
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testChangePassword')]
    #[\PHPUnit\Framework\Attributes\DataProvider('sessionSettingsProvider')]
    public function testLoginWithSessionSettings(string $type, bool $secure): void
    {
        // Adjust session settings:
        $this->changeConfigs(
            [
                'config' => [
                    'Session' => compact('type', 'secure'),
                ],
            ]
        );

        // Go to profile page:
        $session = $this->getMinkSession();
        $page = $session->getPage();
        $session->visit($this->getVuFindUrl('/Account/Profile'));

        // Log in
        $this->clickCss($page, '#loginOptions a');
        $this->fillInLoginForm($page, 'username1', 'good');
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        $this->waitForPageLoad($page);

        // Confirm that we logged in based on the presence of a "change password" link.
        $this->findAndAssertLink($page, 'Change Password');
    }

    /**
     * Test that changing email is disabled by default.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testChangePassword')]
    public function testChangeEmailDisabledByDefault(): void
    {
        // Go to profile page:
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl('/Account/Profile'));
        $page = $session->getPage();

        // Log in
        $this->clickCss($page, '#loginOptions a');
        $this->fillInLoginForm($page, 'username1', 'good');
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        $this->waitForPageLoad($page);

        // Now confirm that email button is absent:
        $link = $page->findLink('Change Email Address');
        $this->assertIsNotObject($link);
    }

    /**
     * Test changing an email.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testChangePassword')]
    public function testChangeEmail(): void
    {
        // Turn on email change option:
        $this->changeConfigs(
            [
                'config' => [
                    'Authentication' => [
                        'change_email' => true,
                    ],
                ],
            ]
        );

        // Go to profile page:
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl('/Account/Profile'));
        $page = $session->getPage();

        // Log in
        $this->clickCss($page, '#loginOptions a');
        $this->fillInLoginForm($page, 'username1', 'good');
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        $this->waitForPageLoad($page);

        // Now click change email button:
        $this->findAndAssertLink($page, 'Change Email Address')->click();
        $this->waitForPageLoad($page);

        // Change the email:
        $this->findCssAndSetValue($page, '[name="email"]', 'new@email.com');
        $this->clickCss($page, '[name="submitButton"]');
        $this->waitForPageLoad($page);
        $this->assertSame(
            'Your email address has been changed successfully',
            $this->findCssAndGetText($page, '.alert-success')
        );

        // Now go to profile page and confirm that email has changed:
        $session->visit($this->getVuFindUrl('/Account/Profile'));
        $this->assertSame(
            'First Name: Tester Last Name: McTestenson Email: new@email.com',
            $this->findCssAndGetText($page, '.table-striped')
        );
    }

    /**
     * Test default pick up location.
     *
     * @return void
     */
    public function testDefaultPickUpLocation(): void
    {
        // Setup config
        $this->changeConfigs(
            [
                'Demo' => [
                    'Users' => ['catuser' => 'catpass'],
                ],
                'config' => [
                    'Catalog' => ['driver' => 'Demo'],
                ],
            ]
        );

        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl());
        $page = $session->getPage();

        // Create account
        $this->clickCss($page, '#loginOptions a');
        $this->clickCss($page, '.modal-body .createAccountLink');
        $this->fillInAccountForm(
            $page,
            [
                'username' => 'username2',
                'email' => 'username2@ignore.com',
            ]
        );
        $this->clickCss($page, '.modal-body .btn.btn-primary');

        // Go to profile page:
        $this->waitForPageLoad($page);
        $session->visit($this->getVuFindUrl('/Account/Profile'));

        // Do patron login:
        $this->submitCatalogLoginForm($page, 'catuser', 'catpass');

        // Check the default library and possible values:
        $userService = $this->getDbService(UserService::class);
        $this->assertSame('', $userService->getUserByUsername('username2')->getHomeLibrary());
        $this->assertSame(
            '',
            $this->findCssAndGetValue($page, '#home_library')
        );
        $expectedChoices = ['', ' ** ', 'A', 'B', 'C'];
        foreach ($expectedChoices as $i => $expected) {
            $this->assertEquals(
                $expected,
                $this->findCssAndGetValue($page, '#home_library option', null, $i)
            );
        }
        // Make sure there are no more pick up locations:
        $this->unFindCss(
            $page,
            '#home_library option',
            null,
            count($expectedChoices)
        );

        // Change the default and verify:
        $this->findCssAndSetValue($page, '#home_library', 'B');
        $this->clickCss($page, '#profile_form .btn');
        $this->waitForPageLoad($page);
        $this->assertSame('B', $this->findCssAndGetValue($page, '#home_library'));
        $entityManager = $this->getLiveDatabaseContainer()->get(EntityManager::class);
        $entityManager->clear();
        $this->assertSame(
            'B',
            $userService->getUserByUsername('username2')->getHomeLibrary()
        );

        // Change to "Always ask me":
        $this->findCssAndSetValue($page, '#home_library', ' ** ');
        $this->clickCss($page, '#profile_form .btn');
        $this->waitForPageLoad($page);
        $this->assertSame(
            ' ** ',
            $this->findCssAndGetValue($page, '#home_library')
        );
        $entityManager->clear();
        $this->assertNull($userService->getUserByUsername('username2')->getHomeLibrary());

        // Back to default:
        $this->findCssAndSetValue($page, '#home_library', '');
        $this->clickCss($page, '#profile_form .btn');
        $this->waitForPageLoad($page);
        $this->assertSame(
            '',
            $this->findCssAndGetValue($page, '#home_library')
        );
        $entityManager->clear();
        $this->assertSame('', $userService->getUserByUsername('username2')->getHomeLibrary());
    }

    /**
     * Test ILS authentication.
     *
     * @return void
     */
    public function testILSAuthentication(): void
    {
        // Setup config
        $this->changeConfigs(
            [
                'Demo' => [
                    'Users' => ['username3' => 'catpass'],
                ],
                'config' => [
                    'Catalog' => ['driver' => 'Demo'],
                    'Authentication' => ['method' => 'ILS'],
                ],
            ]
        );
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl('/Account/Profile'));
        $page = $session->getPage();

        // Log in
        $this->findCssAndSetValue($page, '#login_ILS_username', 'username3');
        $this->findCssAndSetValue($page, '#login_ILS_password', 'catpass');
        $this->clickCss($page, 'input.btn.btn-primary');

        // Check that profile page is displayed
        $this->findCss($page, '#home_library');

        // Log out
        $this->clickCss($page, '.logoutOptions a.logout');
    }

    /**
     * Test account deletion.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testDefaultPickUpLocation')]
    public function testAccountDeletion(): void
    {
        $this->changeConfigs(
            [
                'config' => [
                    'Authentication' => ['account_deletion' => true],
                ],
            ]
        );
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl('/Account/Profile'));
        $page = $session->getPage();

        // Log in
        $this->fillInLoginForm($page, 'username2', 'test', false);
        $this->submitLoginForm($page, false);
        $this->waitForPageLoad($page);

        // Delete the account
        $this->clickCss($page, '.fa-trash-can');
        $this->clickCss($page, '.modal #delete-account-submit');
        $this->waitForPageLoad($page);

        // Try to log back in; it shouldn't work:
        $session->visit($this->getVuFindUrl('/Account/Profile'));
        $page = $session->getPage();
        $this->fillInLoginForm($page, 'username2', 'test', false);
        $this->submitLoginForm($page, false);
        $this->waitForPageLoad($page);
        $this->assertSame('Invalid login -- please try again.', $this->findCssAndGetText($page, '.alert-danger'));
    }

    /**
     * Data provider for testRecoverPasswordByUsername().
     *
     * @return \Iterator
     */
    public static function honestyProvider(): \Iterator
    {
        yield 'be honest' => [true];
        yield 'be dishonest' => [false];
    }

    /**
     * Test attempting to recover a password with an invalid username.
     *
     * @param bool $beHonest Should the recovery error message be honest?
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testChangePassword')]
    #[\PHPUnit\Framework\Attributes\DataProvider('honestyProvider')]
    public function testRecoveryHonesty(bool $beHonest): void
    {
        $this->changeConfigs(
            [
                'config' => [
                    'Authentication' => [
                        'recover_password' => true,
                        'recover_interval' => 0,
                        'recover_be_honest' => $beHonest,
                    ],
                    'Mail' => [
                        'testOnly' => true,
                        'message_log' => $this->getEmailLogPath(),
                        'message_log_format' => $this->getEmailLogFormat(),
                    ],
                ],
            ]
        );

        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl());
        $page = $session->getPage();
        $this->resetEmailLog();

        // Recover account
        $this->clickCss($page, '#loginOptions a');
        $this->clickCss($page, '.modal-body .recover-account-link');
        $this->findCssAndSetValue($page, '#recovery_username', 'bad');
        $this->clickCss($page, '.modal-body input[type="submit"]');
        if ($beHonest) {
            $this->assertSame('We could not find your account', $this->findCssAndGetText($page, '.alert-danger'));
        } else {
            $this->assertSame(
                'Password recovery instructions have been sent to the email address registered with this account.',
                $this->findCssAndGetText($page, '.alert-info')
            );
        }

        // No email should have been sent
        $this->assertEmpty($this->getLoggedEmails(allowEmpty: true));
    }

    /**
     * Test recovering a password by username.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testChangePassword')]
    public function testRecoverPasswordByUsername(): void
    {
        $this->changeConfigs(
            [
                'config' => [
                    'Authentication' => [
                        'recover_password' => true,
                        'recover_interval' => 0,
                    ],
                    'Mail' => [
                        'testOnly' => true,
                        'message_log' => $this->getEmailLogPath(),
                        'message_log_format' => $this->getEmailLogFormat(),
                    ],
                ],
            ]
        );

        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl());
        $page = $session->getPage();
        $this->resetEmailLog();

        // Recover account
        $this->clickCss($page, '#loginOptions a');
        $this->clickCss($page, '.modal-body .recover-account-link');
        $this->findCssAndSetValue($page, '#recovery_username', 'username1');
        $this->clickCss($page, '.modal-body input[type="submit"]');
        $this->assertSame(
            'Password recovery instructions have been sent to the email address registered with this account.',
            $this->findCssAndGetText($page, '.alert-info')
        );

        // Try wrong code first:
        $this->findCssAndSetValue($page, '#recovery_password', '123');
        $this->clickCss($page, '.form-password-recovery .btn-primary');
        $this->assertSame(
            'Invalid login -- please try again.',
            $this->findCssAndGetText($page, '.modal .alert-danger')
        );

        // Enter the one-time code:
        $code = $this->extractRecoveryCodeFromEmail();
        $this->findCssAndSetValue($page, '#recovery_password', $code);
        $this->clickCss($page, '.form-password-recovery .btn-primary');

        // Reset the password:
        $this->assertSame('username1', $this->findCssAndGetText($page, '.form-control-static'));
        $this->findCssAndSetValue($page, '#password', 'recovered');
        $this->findCssAndSetValue($page, '#password2', 'recovered');
        $this->clickCss($page, '.form-new-password .btn-primary');
        $this->assertSame(
            'Your password has successfully been changed',
            $this->findCssAndGetText($page, '.alert-success')
        );

        $this->resetEmailLog();
    }

    /**
     * Data provider for testRecoverILSPassword.
     *
     * @return \Iterator
     */
    public static function recoverILSPasswordProvider(): \Iterator
    {
        yield [false, false];
        yield [false, true];
        yield [true, false];
        yield [true, true];
    }

    /**
     * Test recovering an ILS password.
     *
     * @param bool $multiBackend Test with MultiBackend driver?
     * @param bool $choiceAuth   Test with ChoiceAuth?
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('recoverILSPasswordProvider')]
    public function testRecoverILSPassword(bool $multiBackend, bool $choiceAuth): void
    {
        $configs = [
            'config' => [
                'Authentication' => [
                    'change_password' => false,
                    'recover_password' => true,
                    'recover_interval' => 0,
                ],
                'Catalog' => [
                    'driver' => 'Demo',
                ],
                'Mail' => [
                    'testOnly' => true,
                    'message_log' => $this->getEmailLogPath(),
                    'message_log_format' => $this->getEmailLogFormat(),
                ],
                'MultiAuth' => [
                    'method_order' => 'Database',
                ],
            ],
            'MultiBackend' => [
                'General' => [
                    'default_driver' => 'norecovery',
                ],
                'Drivers' => [
                    'norecovery' => 'Demo',
                    'recovery' => 'Demo',
                ],
                'Login' => [
                    'default_driver' => 'norecovery',
                    'drivers' => [
                        'norecovery',
                        'recovery',
                    ],
                ],
            ],
            'Demo' => $this->getDemoIniOverrides() + [
                'PasswordRecovery' => [
                    'enabled' => true,
                ],
            ],
            'Demo:norecovery' => $this->getDemoIniOverrides(),
            'Demo:recovery' => $this->getDemoIniOverrides() + [
                'PasswordRecovery' => [
                    'enabled' => true,
                ],
            ],
        ];
        if ($multiBackend) {
            $configs['config']['Authentication']['method'] = $choiceAuth ? 'ChoiceAuth' : 'MultiILS';
            // Use MultiAuth as default as it does not support password recovery:
            $configs['config']['ChoiceAuth']['choice_order'] = 'MultiAuth,MultiILS';
            $configs['config']['Catalog']['driver'] = 'MultiBackend';
        } else {
            $configs['config']['Authentication']['method'] = $choiceAuth ? 'ChoiceAuth' : 'ILS';
            // Use MultiAuth as default as it does not support password recovery:
            $configs['config']['ChoiceAuth']['choice_order'] = 'MultiAuth,ILS';
        }

        $this->changeConfigs($configs);

        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl());
        $page = $session->getPage();
        $this->resetEmailLog();

        // Open login dialog:
        $this->clickCss($page, '#loginOptions a');

        if ($multiBackend) {
            // Check that there's no visible recovery link for the default target:
            $this->findCss($page, '.modal-body #login_MultiILS_username');
            $this->assertSameWithTimeout(
                'btn btn-link recover-account-link hidden',
                function () use ($page) {
                    return $page->find('css', '.modal-body .recover-account-link')?->getAttribute('class');
                }
            );

            // Switch to demo2 and check that there's now a visible recovery link:
            $this->clickCss($page, '.modal-body #login_MultiILS_target option', null, 1);
            $this->assertSameWithTimeout(
                'btn btn-link recover-account-link',
                function () use ($page) {
                    return $page->find('css', '.modal-body .recover-account-link')?->getAttribute('class');
                }
            );
        }

        // Start recovery:
        $this->clickCss($page, '.modal-body .recover-account-link');

        // Missing username:
        $this->findCssAndSetValue($page, '#recovery_username', '');
        $this->clickCss($page, '.modal-body input[type="submit"]');
        $this->waitForPageLoad($page);
        $this->assertSameWithTimeout(
            'Username cannot be blank',
            fn () => $this->findCssAndGetText($page, '.alert-danger')
        );

        // Missing email address:
        $this->findCssAndSetValue($page, '#recovery_username', 'nonexistent');
        $this->findCssAndSetValue($page, '#recovery_email', '');
        $this->clickCss($page, '.modal-body input[type="submit"]');
        $this->assertSameWithTimeout(
            'Email address missing.',
            fn () => $this->findCssAndGetText($page, '.alert-danger')
        );

        // Invalid username:
        $this->findCssAndSetValue($page, '#recovery_username', 'nonexistent');
        $this->findCssAndSetValue($page, '#recovery_email', 'vufind@localhost');
        $this->clickCss($page, '.modal-body input[type="submit"]');
        $this->assertSameWithTimeout(
            'We could not find your account',
            fn () => $this->findCssAndGetText($page, '.alert-danger')
        );

        // Correct information:
        $this->findCssAndSetValue($page, '#recovery_username', 'catuser');
        $this->findCssAndSetValue($page, '#recovery_email', 'vufind@localhost');
        $this->clickCss($page, '.modal-body input[type="submit"]');
        $this->waitForPageLoad($page);
        $this->assertSameWithTimeout(
            'Password recovery instructions have been sent to the email address registered with this account.',
            fn () => $this->findCssAndGetText($page, '.alert-info')
        );

        // Try wrong code first:
        $this->findCssAndSetValue($page, '#recovery_password', '123');
        $this->clickCss($page, '.form-password-recovery .btn-primary');
        $this->assertSame(
            'Invalid login -- please try again.',
            $this->findCssAndGetText($page, '.modal .alert-danger')
        );

        // Enter the one-time code:
        $code = $this->extractRecoveryCodeFromEmail();
        $this->findCssAndSetValue($page, '#recovery_password', $code);
        $this->clickCss($page, '.form-password-recovery .btn-primary');

        // Reset the password:
        $this->assertSame('catuser', $this->findCssAndGetText($page, '.form-control-static'));
        $this->findCssAndSetValue($page, '#password', 'recovered');
        $this->findCssAndSetValue($page, '#password2', 'recovered');
        $this->clickCss($page, '.form-new-password .btn-primary');
        $this->assertSame(
            'Your password has successfully been changed',
            $this->findCssAndGetText($page, '.alert-success')
        );

        $this->resetEmailLog();
    }

    /**
     * Standard teardown method.
     *
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        static::removeUsers(['username1', 'username2', 'username3']);
    }
}
