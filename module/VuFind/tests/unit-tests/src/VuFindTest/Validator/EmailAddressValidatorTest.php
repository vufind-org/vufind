<?php

/**
 * EmailAddressValidator Test Class.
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
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */

namespace VuFindTest\Validator;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use VuFind\Validator\EmailAddressValidator;

/**
 * EmailAddressValidator Test Class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class EmailAddressValidatorTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Data provider for testValidation().
     *
     * @return Generator
     */
    public static function addressProvider(): Generator
    {
        yield 'good address' => ['info@vufind.org', true];
        yield 'not an address' => ['bad', false];
    }

    /**
     * Test email address validation.
     *
     * @param string $address        Address to check
     * @param bool   $expectedResult Expected result of validation
     *
     * @return void
     */
    #[DataProvider('addressProvider')]
    public function testValidation(string $address, bool $expectedResult): void
    {
        $validator = new EmailAddressValidator();
        $this->assertSame($expectedResult, $validator->isValid($address));
    }
}
