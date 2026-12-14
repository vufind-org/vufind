<?php

/**
 * Test class for holds-related functionality.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2021.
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
 * @link     https://vufind.org Main Page
 */

namespace VuFindTest\Mink;

use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\Element;
use Iterator;

/**
 * Test class for holds-related functionality.
 *
 * Class must be final due to use of "new static()" by LiveDatabaseTrait.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */
final class HoldsTest extends \VuFindTest\Integration\MinkTestCase
{
    use \VuFindTest\Feature\DemoDriverTestTrait;
    use \VuFindTest\Feature\LiveDatabaseTrait;
    use \VuFindTest\Feature\UserCreationTrait;

    /**
     * Sample record titles.
     *
     * @var array
     */
    protected array $sampleRecordTitles = [
        'Journal of rational emotive therapy : the journal of the Institute for Rational-Emotive Therapy.',
        'Rational living.',
        'Psychotherapy in private practice.',
        'Journal of quantitative criminology.',
        'The Journal of parapsychology.',
        'Journal of mathematics and mechanics.',
    ];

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
     * Get config.ini override settings for testing ILS functions.
     *
     * @param bool $pagination If pagination on holds is enabled
     *
     * @return array
     */
    public function getConfigIniOverrides(bool $pagination = false): array
    {
        return [
            'Catalog' => [
                'driver' => 'Demo',
                'holds_mode' => 'driver',
                'title_level_holds_mode' => 'driver',
                'holds_page_size' => $pagination ? 2 : 0,
            ],
        ];
    }

    /**
     * Get Demo.ini override settings for testing myHolds with multiple items.
     *
     * @param int  $itemCount Number of items to be set up
     * @param bool $ilsPaging If ils paging should be enabled
     *
     * @return array
     */
    public function getDemoIniOverridesForTestsWithMultipleItems(int $itemCount = 1, bool $ilsPaging = false): array
    {
        $config = $this->getDemoIniOverrides();
        // first two records are already set
        for ($i = 3; $i <= $itemCount; $i++) {
            $config['StaticHoldings']['testsample' . $i] = json_encode([$this->getFakeItem()]);
        }
        if ($ilsPaging) {
            $config['Holds']['paging'] = true;
            $config['Holds']['max_page_size'] = 2;
        }
        return $config;
    }

    /**
     * Move the current page to a record with a direct link.
     *
     * @param string $id ID of record to access.
     *
     * @return DocumentElement
     */
    protected function goToRecordById(string $id = 'testsample1'): DocumentElement
    {
        $session = $this->getMinkSession();
        $session->visit($this->getVuFindUrl() . '/Record/' . urlencode($id));
        $page = $session->getPage();
        $this->waitForPageLoad($page);
        return $page;
    }

    /**
     * Move the current page to a record by performing a search.
     *
     * @param string $id ID of record to access.
     *
     * @return DocumentElement
     */
    protected function goToRecordWithSearch(
        string $id = 'testsample1'
    ): DocumentElement {
        $session = $this->getMinkSession();
        $session->visit(
            $this->getVuFindUrl() . '/Search/Results?lookfor='
            . urlencode("id:($id)")
        );
        $page = $session->getPage();
        $this->clickCss($page, '#result0 a.getFull');
        $this->waitForPageLoad($page);
        return $page;
    }

    /**
     * Support method to place a hold and click through to "Your Holds and Recalls.".
     *
     * @param Element $page           Page element.
     * @param array   $extras         Associative array of selector => value for additional
     * form values to set.
     * @param ?string $expectedStatus The status value expected in the hold URL
     * (null to skip the check)
     *
     * @return void
     */
    protected function placeHold(
        Element $page,
        array $extras = [],
        ?string $expectedStatus = null
    ): void {
        $this->waitForPageLoad($page);
        // Wait for request checks to complete (they may affect layout):
        $this->unFindCss($page, '.request-check');
        // Open the "place hold" dialog
        $placeHold = $this->findCss($page, 'a.placehold');
        $href = $placeHold->getAttribute('href');
        if ($expectedStatus) {
            [, $query] = explode('?', $href);
            parse_str($query, $queryParams);
            $this->assertSame($expectedStatus, $queryParams['status']);
        }
        $placeHold->click();

        // Set pickup location to a non-default value so we can confirm that
        // the element is being passed through correctly, then submit form:
        if (!isset($extras['#pickUpLocation'])) {
            $extras['#pickUpLocation'] = 'B';
        }
        // Add extra form field values:
        $this->waitForPageLoad($page);
        foreach ($extras as $selector => $value) {
            $this->findCssAndSetValue($page, $selector, $value);
        }
        $this->clickCss($page, '.modal-body .btn.btn-primary');
        // Ensure that the page has loaded and the "place hold" dialog is no longer present:
        $this->waitForPageLoad($page);
    }

    /**
     * Support method to place a hold and click through to "Your Holds and Recalls.".
     *
     * @param Element $page           Page element.
     * @param array   $extras         Associative array of selector => value for additional
     * form values to set.
     * @param ?string $expectedStatus The status value expected in the hold URL
     * (null to skip the check)
     *
     * @return void
     */
    protected function placeHoldAndGoToHoldsScreen(
        Element $page,
        array $extras = [],
        ?string $expectedStatus = null
    ): void {
        $this->placeHold($page, $extras, $expectedStatus);

        // If successful, we should now have a link to review the hold:
        $link = $this->findCss($page, '.modal-body a');
        $this->assertEquals('Your Holds and Recalls', $link->getText());
        $link->click();

        // Make sure we arrived where we expected to:
        $this->assertSame(
            'Your Holds and Recalls',
            $this->findCssAndGetText($page, 'h1')
        );
    }

    /**
     * Test placing a hold.
     *
     * @return void
     */
    public function testPlaceHold(): void
    {
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides(),
                'Demo' => $this->getDemoIniOverrides(),
            ]
        );
        // Use search to find a record to simulate a typical use case:
        $page = $this->goToRecordWithSearch();
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals('Login for hold and recall information', $element->getText());
        $element->click();
        $this->clickCss($page, '.createAccountLink');
        $this->fillInAccountForm($page);
        $this->clickCss($page, 'input.btn.btn-primary');

        // Start establishing library catalog profile
        $this->waitForPageLoad($page);

        // Test invalid patron login
        $this->submitCatalogLoginForm($page, 'bad', 'incorrect');
        $this->assertSame(
            'Invalid Patron Login',
            $this->findCssAndGetText($page, '.alert.alert-danger')
        );

        // Test valid patron login
        $this->submitCatalogLoginForm($page, 'catuser', 'catpass');

        // Test placing a hold with an empty "required by" date:
        $this->placeHold($page, ['#requiredByDate' => '']);
        $this->assertSame(
            "Please enter a valid 'required by' date",
            $this->findCssAndGetText($page, '.alert.alert-danger')
        );
        $this->closeLightbox($page);

        // Test placing a hold with an invalid "required by" date:
        $this->placeHold($page, ['#requiredByDate' => '01-01-2023']);
        $this->assertSame(
            "Please enter a valid 'required by' date",
            $this->findCssAndGetText($page, '.alert.alert-danger')
        );
        // Verify the label for the "required by" field:
        $this->assertSame(
            'No longer required after:',
            $this->findCssAndGetText($page, '.hold-required-by label')
        );
        $this->closeLightbox($page);

        // Create the hold and go to the holds screen:
        $this->placeHoldAndGoToHoldsScreen($page);

        // Verify the hold is correct:
        $this->assertSame(
            'Journal of rational emotive therapy :'
            . ' the journal of the Institute for Rational-Emotive Therapy.',
            $this->findCssAndGetText($page, 'a.title')
        );
        $pageContent = $page->getContent();
        $this->assertStringContainsString('Campus B', $pageContent);
        $this->assertStringContainsString('Created:', $pageContent);
        $this->assertStringContainsString('Expires:', $pageContent);

        // Confirm that no cancel buttons appear, since they are not configured:
        $this->unFindCss($page, '#cancelSelected');
        $this->unFindCss($page, '#cancelAll');
    }

    /**
     * Test placing a hold using SSO.
     *
     * @return void
     */
    public function testPlaceHoldWithSSO(): void
    {
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides() + [
                    'Authentication' => [
                        'method' => 'SimulatedSSO',
                    ],
                ],
                'Demo' => $this->getDemoIniOverrides(),
            ]
        );
        // Use search to find a record to simulate a typical use case:
        $page = $this->goToRecordWithSearch();
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals('Login for hold and recall information', $element->getText());
        $element->click();

        // Log in:
        $this->waitForPageLoad($page);
        $element = $this->findCss($page, '.modal-body .btn');
        $this->assertEquals('Institutional Login', $element->getText());
        $element->click();

        // Start establishing library catalog profile
        $this->waitForPageLoad($page);
        $this->submitCatalogLoginForm($page, 'catuser', 'catpass');

        // Create the hold and go to the holds screen:
        $this->placeHoldAndGoToHoldsScreen($page);

        // Verify the hold is correct:
        $this->assertSame(
            'Journal of rational emotive therapy :'
            . ' the journal of the Institute for Rational-Emotive Therapy.',
            $this->findCssAndGetText($page, 'a.title')
        );
        $pageContent = $page->getContent();
        $this->assertNotFalse(strstr($pageContent, 'Campus B'));
        $this->assertNotFalse(strstr($pageContent, 'Created:'));
        $this->assertNotFalse(strstr($pageContent, 'Expires:'));
    }

    /**
     * Test placing a hold using SSO and an existing catalog account.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testPlaceHoldWithSSO')]
    public function testPlaceSecondHoldWithSSO(): void
    {
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides() + [
                    'Authentication' => [
                        'method' => 'SimulatedSSO',
                    ],
                ],
                'Demo' => $this->getDemoIniOverrides(),
            ]
        );
        // Use search to find a record to simulate a typical use case:
        $page = $this->goToRecordWithSearch('testsample2');
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals('Login for hold and recall information', $element->getText());
        $element->click();

        // Log in:
        $this->waitForPageLoad($page);
        $element = $this->findCss($page, '.modal-body .btn');
        $this->assertEquals('Institutional Login', $element->getText());
        $element->click();
        $this->waitForPageLoad($page);

        // Check to be sure we don't have a garbled lightbox at this stage; past bugs
        // could cause the whole record to open in the lightbox here.
        $this->waitForPageLoad($page);
        $this->unFindCss($page, '.modal-body nav');

        // Create the hold and go to the holds screen:
        $this->placeHoldAndGoToHoldsScreen($page);

        // Verify the hold is correct:
        $this->assertSame(
            'Rational living.',
            $this->findCssAndGetText($page, 'a.title')
        );
        $pageContent = $page->getContent();
        $this->assertNotFalse(strstr($pageContent, 'Campus B'));
        $this->assertNotFalse(strstr($pageContent, 'Created:'));
        $this->assertNotFalse(strstr($pageContent, 'Expires:'));
    }

    /**
     * Test placing a hold with an optional "required by" date, and with the
     * status included in the URL.
     *
     * @return void
     */
    public function testPlaceHoldWithOptionalRequiredBy(): void
    {
        $demoConfig = $this->getDemoIniOverrides();
        $demoConfig['Holds'] = [
            'HMACKeys' => 'record_id:item_id:level:status',
            'extraHoldFields' =>
                'comments:requestGroup:pickUpLocation:requiredByDateOptional',
            'defaultRequiredDate' => '',
        ];
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides(),
                'Demo' => $demoConfig,
            ]
        );
        // Use search to find a record to simulate a typical use case:
        $page = $this->goToRecordWithSearch();
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals(
            'Login for hold and recall information',
            $element->getText()
        );
        $element->click();
        $this->clickCss($page, '.createAccountLink');
        $this->fillInAccountForm(
            $page,
            [
                'username' => 'username4',
                'email' => 'username4@ignore.com',
            ]
        );
        $this->clickCss($page, 'input.btn.btn-primary');

        // Start establishing library catalog profile
        $this->waitForPageLoad($page);
        $this->submitCatalogLoginForm($page, 'catuser', 'catpass');

        // Test placing a hold with an invalid "required by" date:
        $this->placeHold($page, ['#requiredByDate' => '01-01-2023'], 'Available');
        $this->assertSame(
            "Please enter a valid 'required by' date",
            $this->findCssAndGetText($page, '.alert.alert-danger')
        );
        // Verify the label for the "required by" field:
        $this->assertSame(
            'No longer required after (optional):',
            $this->findCssAndGetText($page, '.hold-required-by label')
        );
        $this->closeLightbox($page);

        // Create the hold and go to the holds screen:
        $this->placeHoldAndGoToHoldsScreen($page, ['#requiredByDate' => ''], 'Available');

        // Verify the hold is correct:
        $this->assertSame(
            'Journal of rational emotive therapy :'
            . ' the journal of the Institute for Rational-Emotive Therapy.',
            $this->findCssAndGetText($page, 'a.title')
        );
        $pageContent = $page->getContent();
        $this->assertNotFalse(strstr($pageContent, 'Campus B'));
        $this->assertNotFalse(strstr($pageContent, 'Created:'));
        $this->assertFalse(strstr($pageContent, 'Expires:'));

        // Confirm that no cancel buttons appear, since they are not configured:
        $this->unFindCss($page, '#cancelSelected');
        $this->unFindCss($page, '#cancelAll');
    }

    /**
     * Click a link inside a drop down button group.
     *
     * @param Element $page Page element.
     * @param string  $text Text to match on link.
     *
     * @return void
     */
    protected function clickButtonGroupLink(Element $page, string $text): void
    {
        $link = $this->findCss($page, $this->btnGroupDropdownMenuSelector)->findLink($text);
        $this->assertIsObject($link);
        $link->click();
    }

    /**
     * Data provider for tests with multiple items and pagination.
     *
     * @return Iterator
     */
    public static function multipleItemsAndPaginationTestProvider(): Iterator
    {
        yield 'single' => [false, false, false];
        yield 'multiple' => [true, false, false];
        yield 'single-with-pagination' => [false, true, false];
        yield 'multiple-with-pagination' => [true, true, false];
        yield 'single-with-ils-pagination' => [false, true, true];
        yield 'multiple-with-ils-pagination' => [true, true, true];
    }

    /**
     * Test canceling a hold.
     *
     * @param bool $testWithMultipleItems If testing with multiple items
     * @param bool $pagination            If pagination on holds is enabled
     * @param bool $ilsPaging             If ILS paging should be enabled
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testPlaceHold')]
    #[\PHPUnit\Framework\Attributes\DataProvider('multipleItemsAndPaginationTestProvider')]
    public function testCancelHold(bool $testWithMultipleItems, bool $pagination, bool $ilsPaging): void
    {
        $itemCount = $testWithMultipleItems ? 6 : 1;

        // Turn on "cancel holds" in addition to normal defaults:
        $config = $this->getConfigIniOverrides($pagination);
        $config['Catalog']['cancel_holds_enabled'] = 1;
        $this->changeConfigs(
            [
                'config' => $config,
                'Demo' => $this->getDemoIniOverridesForTestsWithMultipleItems($itemCount, $ilsPaging),
            ]
        );

        // Log in the user on the record page:
        $page = $this->goToRecordById();
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals('Login for hold and recall information', $element->getText());
        $element->click();
        $this->fillInLoginForm($page, 'username1', 'test', false);
        $this->submitLoginForm($page, false);

        // Place hold on first items
        for ($i = 2; $i <= $itemCount; $i++) {
            $this->placeHold($page);
            $this->closeLightbox($page);
            $page = $this->goToRecordById('testsample' . $i);
        }

        // Place the hold on last item:
        $this->placeHoldAndGoToHoldsScreen($page);

        if (!$testWithMultipleItems) {
            // Test canceling one hold:
            $this->clickCss($page, '#cancelSelected');
            $this->unFindCss($page, '.btn-group.open');
            $this->unFindCss($page, '.pagination');

            // Test "cancel all" button -- first make sure item is there before
            // cancel is pushed:
            $this->assertSame(
                $this->sampleRecordTitles[0],
                $this->findCssAndGetText($page, 'a.title')
            );

            // Click cancel but bail out with no... item should still be there.
            $this->clickCss($page, '#cancelAll');
            $this->clickButtonGroupLink($page, 'No');
            $this->assertSame(
                $this->sampleRecordTitles[0],
                $this->findCssAndGetText($page, 'a.title')
            );

            // Now cancel for real:
            $this->clickCss($page, '#cancelAll');
            $this->clickButtonGroupLink($page, 'Yes');
            $this->assertSame(
                '1 request(s) were successfully canceled',
                $this->findCssAndGetText($page, '.alert.alert-success')
            );
            $this->unFindCss($page, 'a.title');
        } elseif (!$pagination) {
            // Test canceling multiple items without pagination:
            $this->clickCss($page, '#cancelSelected');
            $this->unFindCss($page, '.btn-group.open');
            $this->unFindCss($page, '.pagination');

            for ($i = 0; $i < $itemCount; $i++) {
                $this->assertSame(
                    $this->sampleRecordTitles[$i],
                    $this->findCssAndGetText($page, 'a.title', index: $i)
                );
            }

            $this->clickCss($page, '.checkbox-select-item', index: 2);
            $this->clickCss($page, '#cancelSelected');
            $this->clickButtonGroupLink($page, 'Yes');
            $this->assertSame(
                '1 request(s) were successfully canceled',
                $this->findCssAndGetText($page, '.alert.alert-success')
            );

            $reducedRecords = $this->sampleRecordTitles;
            unset($reducedRecords[2]);
            for ($i = 0; $i < $itemCount - 1; $i++) {
                $this->assertSame(
                    array_values($reducedRecords)[$i],
                    $this->findCssAndGetText($page, 'a.title', index: $i)
                );
            }

            $this->clickCss($page, '.checkbox-select-all');
            $this->clickCss($page, '#cancelSelected');
            $this->clickButtonGroupLink($page, 'Yes');
            $this->assertSame(
                '5 request(s) were successfully canceled',
                $this->findCssAndGetText($page, '.alert.alert-success')
            );
            $this->unFindCss($page, 'a.title');
        } else {
            // Test canceling multiple items with pagination:
            $this->assertStringStartsWith(
                'Showing 1 - 2 of 6 Items',
                trim($this->findCssAndGetText($page, '.search-stats'))
            );
            $this->clickCss($page, '#cancelSelected');
            $this->unFindCss($page, '.btn-group.open');
            $this->assertSame(
                $this->sampleRecordTitles[0],
                $this->findCssAndGetText($page, 'a.title')
            );
            $this->assertSame(
                $this->sampleRecordTitles[1],
                $this->findCssAndGetText($page, 'a.title', index: 1)
            );

            $this->clickCss($page, '.page-next .page-link');
            $this->waitForPageLoad($page);
            $this->assertStringStartsWith(
                'Showing 3 - 4 of 6 Items',
                trim($this->findCssAndGetText($page, '.search-stats'))
            );
            $this->assertSame(
                $this->sampleRecordTitles[2],
                $this->findCssAndGetText($page, 'a.title')
            );
            $this->assertSame(
                $this->sampleRecordTitles[3],
                $this->findCssAndGetText($page, 'a.title', index: 1)
            );

            $this->clickCss($page, '.checkbox-select-item', index: 1);
            $this->clickCss($page, '#cancelSelected');
            $this->clickButtonGroupLink($page, 'Yes');
            $this->assertSame(
                '1 request(s) were successfully canceled',
                $this->findCssAndGetText($page, '.alert.alert-success')
            );

            $this->assertStringStartsWith(
                'Showing 3 - 4 of 5 Items',
                trim($this->findCssAndGetText($page, '.search-stats'))
            );
            $this->assertSame(
                $this->sampleRecordTitles[2],
                $this->findCssAndGetText($page, 'a.title')
            );
            $this->assertSame(
                $this->sampleRecordTitles[4],
                $this->findCssAndGetText($page, 'a.title', index: 1)
            );
            $this->clickCss($page, '.checkbox-select-all');
            $this->clickCss($page, '#cancelSelected');
            $this->clickButtonGroupLink($page, 'Yes');
            $this->assertSame(
                '2 request(s) were successfully canceled',
                $this->findCssAndGetText($page, '.alert.alert-success')
            );

            $this->assertStringStartsWith(
                'Showing 3 - 3 of 3 Items',
                trim($this->findCssAndGetText($page, '.search-stats'))
            );
            $this->assertSame(
                $this->sampleRecordTitles[5],
                $this->findCssAndGetText($page, 'a.title')
            );
            $this->unFindCss($page, 'a.title', index: 1);
            if ($ilsPaging) {
                $this->unFindCss($page, '#cancelAll');
            } else {
                $this->clickCss($page, '#cancelAll');
                $this->clickButtonGroupLink($page, 'Yes');
                $this->assertSame(
                    '3 request(s) were successfully canceled',
                    $this->findCssAndGetText($page, '.alert.alert-success')
                );
                $this->unFindCss($page, 'a.title');
            }
        }
    }

    /**
     * Create a frozen hold and navigate to the holds list. Return the page
     * object that was set up during the process.
     *
     * @param int $itemCount Number of items to place holds on
     *
     * @return DocumentElement
     */
    protected function setUpFrozenHold(int $itemCount = 1): DocumentElement
    {
        // Log in the user on the record page:
        $page = $this->goToRecordById();
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals('Login for hold and recall information', $element->getText());
        $element->click();
        $this->fillInLoginForm($page, 'username1', 'test', false);
        $this->submitLoginForm($page, false);

        // Place the hold:
        $futureDate = date('m-d-Y', strtotime('+2 days'));
        $expectedDate = date('m-d-Y', strtotime('+1 day'));

        // Place hold on first items
        for ($i = 2; $i <= $itemCount; $i++) {
            $this->placeHold($page, ['#startDate' => $futureDate]);
            $this->closeLightbox($page);
            $page = $this->goToRecordById('testsample' . $i);
        }

        $this->placeHoldAndGoToHoldsScreen($page, ['#startDate' => $futureDate]);

        // Confirm that the hold is frozen, as expected (note that the expected
        // date differs from the date entered, because the date entered indicates
        // when the hold will start, and the freeze ends on the previous day):
        $expected = "Frozen (temporarily suspended) through $expectedDate";
        $elementText = $this->findCssAndGetText($page, '.media-body');
        $this->assertNotFalse(
            strstr($elementText, $expected),
            "Missing expected text: '$expected' in '$elementText'"
        );

        return $page;
    }

    /**
     * Test creating a frozen hold.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testPlaceHold')]
    public function testFrozenHoldCreation(): void
    {
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides(),
                'Demo' => $this->getDemoIniOverrides(),
            ]
        );

        $page = $this->setUpFrozenHold();

        // Confirm that no cancel buttons appear, since they are not configured:
        $this->unFindCss($page, '#cancelSelected');
        $this->unFindCss($page, '#cancelAll');

        // Confirm that there are no edit controls on the page, since we didn't
        // enable them:
        $this->unFindCss($page, '#update_selected');
        $this->unFindCss($page, '.hold-edit');
    }

    /**
     * Test creating, and then editing, a frozen hold.
     *
     * @param bool $testWithMultipleItems If testing with multiple items
     * @param bool $pagination            If pagination on holds is enabled
     * @param bool $ilsPaging             If ils paging should be enabled
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testPlaceHold')]
    #[\PHPUnit\Framework\Attributes\DataProvider('multipleItemsAndPaginationTestProvider')]
    public function testFrozenHoldEditing(bool $testWithMultipleItems, bool $pagination, bool $ilsPaging): void
    {
        $itemCount = $testWithMultipleItems ? 6 : 1;

        $demoConfig = $this->getDemoIniOverridesForTestsWithMultipleItems($itemCount, $ilsPaging);
        $demoConfig['Holds'] = ['updateFields' => 'frozen:frozenThrough:pickUpLocation'];
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides($pagination),
                'Demo' => $demoConfig,
            ]
        );

        $page = $this->setUpFrozenHold($itemCount);

        // Confirm that no cancel buttons appear, since they are not configured:
        $this->unFindCss($page, '#cancelSelected');
        $this->unFindCss($page, '#cancelAll');

        // Confirm that there are edit controls on the page:
        $this->findCss($page, '#update_selected');

        if ($pagination && $itemCount > 1) {
            $this->clickCss($page, '.page-next .page-link');
            $this->waitForPageLoad($page);
            $this->assertStringStartsWith(
                'Showing 3 - 4 of 6 Items',
                trim($this->findCssAndGetText($page, '.search-stats'))
            );
        }

        // Test editing one hold
        // Open the edit dialog box using the link:
        $this->clickCss($page, '.hold-edit');

        // Release the hold and change the pickup location
        $this->findCssAndSetValue($page, '#frozen', '0');
        $this->findCssAndSetValue($page, '#pickup_location', 'A');
        $this->findCss($page, '#modal .btn.btn-primary')->click();

        // Confirm that the values have changed
        $this->waitForPageLoad($page);
        $this->assertNotFalse(strstr($page->getContent(), 'Campus A'));
        $expectedFrozenCount = $itemCount - 1;
        if ($pagination && $itemCount > 1) {
            $expectedFrozenCount = 1;
        }
        $this->assertSame(
            $expectedFrozenCount,
            substr_count($page->getContent(), 'Frozen (temporarily suspended) through ')
        );

        if ($itemCount > 1) {
            if ($pagination) {
                $this->clickCss($page, '.page-next .page-link');
                $this->waitForPageLoad($page);
                $this->assertStringStartsWith(
                    'Showing 5 - 6 of 6 Items',
                    trim($this->findCssAndGetText($page, '.search-stats'))
                );
                $this->assertSame(
                    2,
                    substr_count($page->getContent(), 'Frozen (temporarily suspended) through ')
                );
            }

            // Edit all holds on page
            $this->clickCss($page, '.checkbox-select-all');
            $this->clickCss($page, '#update_selected');

            // Release the hold and change the pickup location
            $this->findCssAndSetValue($page, '#frozen', '0');
            $this->findCss($page, '#modal .btn.btn-primary')->click();
            $this->waitForPageLoad($page);

            $this->assertSame(
                0,
                substr_count($page->getContent(), 'Frozen (temporarily suspended) through ')
            );
        }
    }

    /**
     * Test editing two holds with different pickup locations.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testPlaceHold')]
    public function testEditingDifferentPickupLocations(): void
    {
        $demoConfig = $this->getDemoIniOverrides();
        $demoConfig['Holds'] = ['updateFields' => 'frozen:frozenThrough:pickUpLocation'];
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides(),
                'Demo' => $demoConfig,
            ]
        );

        // Place the first hold:
        $this->setUpFrozenHold();

        // Place the second hold:
        $page = $this->goToRecordById('dollar$ign/slashcombo');
        $this->placeHoldAndGoToHoldsScreen($page, ['#pickUpLocation' => 'C']);

        // Open the edit dialog box using the button:
        $this->clickCss($page, '.checkbox-select-all');
        $this->clickCss($page, '#update_selected');

        // Confirm that the popup contains a warning message about mismatched
        // pickup locations:
        $expectedMsg = 'Selected holds have different options for pick up location. '
            . 'Edit a single hold to change its pick up location.';
        $this->assertStringContainsString(
            $expectedMsg,
            $this->findCssAndGetText($page, '#modal .hold-pickup-location')
        );

        // Close the modal:
        $this->closeLightbox($page);

        // Change the first hold to location C so it matches the second one:
        $this->clickCss($page, '.hold-edit');
        $this->findCssAndSetValue($page, '#pickup_location', 'C');
        $this->findCss($page, '#modal .btn.btn-primary')->click();

        // Locations should now match:
        $this->waitForPageLoad($page);
        $this->assertNotFalse(strstr($page->getContent(), 'Campus C'));
        $this->assertFalse(strstr($page->getContent(), 'Campus B'));

        // Place a third hold:
        $page = $this->goToRecordById('dollar$ign/slashcombo');
        $this->placeHoldAndGoToHoldsScreen($page, ['#pickUpLocation' => 'A']);

        // Update the two holds that have same possible pick up locations to
        // change the pickup locations to campus C:
        $this->clickCss($page, '.checkbox-select-item', 1000, 0);
        $this->clickCss($page, '.checkbox-select-item', 1000, 2);
        $this->clickCss($page, '#update_selected');
        $this->findCssAndSetValue($page, '#pickup_location', 'C');
        $this->findCss($page, '#modal .btn.btn-primary')->click();

        // Confirm that it worked:
        $this->waitForPageLoad($page);
        $this->assertNotFalse(strstr($page->getContent(), 'Campus C'));
        $this->assertFalse(strstr($page->getContent(), 'Campus A'));
        $this->assertFalse(strstr($page->getContent(), 'Campus B'));
    }

    /**
     * Test creating, and then editing, and then canceling, a frozen hold.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testPlaceHold')]
    public function testFrozenHoldEditingWithCancellation(): void
    {
        $config = $this->getConfigIniOverrides();
        $config['Catalog']['cancel_holds_enabled'] = 1;
        $demoConfig = $this->getDemoIniOverrides();
        $demoConfig['Holds'] = ['updateFields' => 'frozen:frozenThrough:pickUpLocation'];
        $this->changeConfigs(['config' => $config, 'Demo' => $demoConfig]);

        $page = $this->setUpFrozenHold();

        // Open the edit dialog box using the button:
        $this->waitForPageLoad($page);
        $this->clickCss($page, '.checkbox-select-all');
        $this->clickCss($page, '#update_selected');

        // Revise the freeze date:
        $futureDate = date('m-d-Y', strtotime('+3 days'));
        $this->findCssAndSetValue($page, '#frozen', '1');
        $this->findCssAndSetValue($page, '#frozen_through', $futureDate);
        $this->findCss($page, '#modal .btn.btn-primary')->click();

        // Confirm that the values have changed
        $this->waitForPageLoad($page);
        $expected = "Frozen (temporarily suspended) through $futureDate";
        $elementText = $this->findCssAndGetText($page, '.media-body');
        $this->assertNotFalse(
            strstr($elementText, $expected),
            "Missing expected text: '$expected' in '$elementText'"
        );

        // Now cancel the hold (using the checkboxes, to test a variation on
        // what we do in the cancelProcedure method)
        $this->clickCss($page, '.checkbox-select-all');
        $this->clickCss($page, '#cancelSelected');
        $this->clickButtonGroupLink($page, 'Yes');
        $this->assertSame(
            '1 request(s) were successfully canceled',
            $this->findCssAndGetText($page, '.alert.alert-success')
        );
        $this->unFindCss($page, 'a.title');
    }

    /**
     * Test create account path when in holds_mode = "all".
     *
     * IMPORTANT: this test uses an ID with a slash in it; if it fails, ensure
     * that Apache is configured with "AllowEncodedSlashes on" inside the
     * VirtualHost used for your VuFind test instance!
     *
     * @return void
     */
    public function testHoldsAll(): void
    {
        $config = $this->getConfigIniOverrides();
        $config['Catalog']['holds_mode'] = 'all';
        $config['Catalog']['title_level_holds_mode'] = 'always';
        $this->changeConfigs(
            [
                'config' => $config,
                'Demo' => $this->getDemoIniOverrides(),
            ]
        );
        $page = $this->goToRecordById('dollar$ign/slashcombo');
        // No login at top
        $this->unFindCss($page, '.alert.alert-info a');
        // Hold links should be visible
        $element = $this->findCss($page, 'a.placehold');
        $element->click();
        // Since we're not logged in...
        $this->clickCss($page, '.createAccountLink');
        $this->fillInAccountForm(
            $page,
            ['username' => 'username2', 'email' => 'u2@vufind.org']
        );
        $this->clickCss($page, 'input.btn.btn-primary');

        // Test valid patron login
        $this->submitCatalogLoginForm($page, 'catuser', 'catpass');

        // Go directly to holds screen
        // Set pickup location to a non-default value so we can confirm that
        // the element is being passed through correctly, then submit form:
        $this->waitForPageLoad($page);
        $this->findCssAndSetValue($page, '#pickUpLocation', 'B');
        $this->clickCss($page, '.modal-body .btn.btn-primary');

        // If successful, we should now have a link to review the hold:
        $this->waitForPageLoad($page);
        $link = $this->findCss($page, '.modal-body a');
        $this->assertEquals('Your Holds and Recalls', $link->getText());
        $link->click();

        // Make sure we arrived where we expected to:
        $this->waitForPageLoad($page);
        $this->assertSame(
            'Your Holds and Recalls',
            $this->findCssAndGetText($page, 'h1')
        );
    }

    /**
     * Test placing a hold with no valid pick up locations.
     *
     * @return void
     */
    public function testPlaceHoldWithoutPickUpLocations(): void
    {
        $demoConfig = $this->getDemoIniOverrides();
        $demoConfig['Holds']['excludePickupLocations'] = 'A:B:C:D';
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides(),
                'Demo' => $demoConfig,
            ]
        );

        // Create account and log in the user on the record page:
        $page = $this->goToRecordById();
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals('Login for hold and recall information', $element->getText());
        $element->click();
        $this->clickCss($page, '.modal-body .createAccountLink');
        $this->fillInAccountForm(
            $page,
            [
                'username' => 'username3',
                'email' => 'username3@ignore.com',
            ]
        );
        $this->clickCss($page, 'input.btn.btn-primary');

        // Start establishing library catalog profile
        $this->waitForPageLoad($page);
        $this->submitCatalogLoginForm($page, 'catuser', 'catpass');

        // Open the "place hold" dialog and check for error message:
        $this->waitForPageLoad($page);
        $this->clickCss($page, 'a.placehold');
        $this->waitForPageLoad($page);
        $this->assertSame(
            'No pickup locations available',
            $this->findCssAndGetText($page, '.alert.alert-danger')
        );
    }

    /**
     * Test placing a hold for a proxy user.
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\Depends('testPlaceHoldWithoutPickUpLocations')]
    public function testPlaceHoldForProxyUser(): void
    {
        $demoConfig = $this->getDemoIniOverrides();
        $demoConfig['ProxiedUsers'] = [
            'user1' => 'Proxy User 1',
            'user2' => 'Proxy User 2',
        ];
        $this->changeConfigs(
            [
                'config' => $this->getConfigIniOverrides(),
                'Demo' => $demoConfig,
            ]
        );

        // Create account and log in the user on the record page:
        $page = $this->goToRecordById();
        $element = $this->findCss($page, '.alert.alert-info a');
        $this->assertEquals('Login for hold and recall information', $element->getText());
        $element->click();
        $this->fillInLoginForm($page, 'username3', 'test');
        $this->submitLoginForm($page);

        // Place the hold with the proxy user:
        $this->placeHoldAndGoToHoldsScreen($page, ['#proxiedUser' => 'user2']);

        // Make sure the item shows the appropriate proxy user:
        $this->assertSame(
            'Proxy User 2',
            $this->findCssAndGetText($page, '.hold-proxied-for')
        );
    }

    /**
     * Standard teardown method.
     *
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        static::removeUsers(['username1', 'username2', 'username3', 'username4', 'fakeuser1']);
    }
}
