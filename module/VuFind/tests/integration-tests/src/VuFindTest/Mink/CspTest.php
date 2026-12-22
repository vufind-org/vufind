<?php

/**
 * Content Security Policy test class.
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
 * @package  Tests
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */

declare(strict_types=1);

namespace VuFindTest\Mink;

/**
 * Content Security Policy test class.
 *
 * @category VuFind
 * @package  Tests
 * @author   Ere Maijala <ere.maijala@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */
class CspTest extends \VuFindTest\Integration\MinkTestCase
{
    use \VuFindTest\Feature\HttpRequestTrait;

    /**
     * Test content security policy headers in report-only mode (default).
     */
    #[\VuFindTest\Attribute\HtmlValidation(false)]
    public function testReportOnly(): void
    {
        $this->changeConfigs([
            'contentsecuritypolicy' => [
                'CSP' => [
                    'use_nonce' => true,
                    'enabled' => [
                        'development' => 'report_only',
                        'production' => 'report_only',
                        'testing' => 'report_only',
                    ],
                ],
            ],
        ]);

        $response = $this->httpGet($this->getVuFindUrl());
        $this->assertSame([], $response->getHeader('Content-Security-Policy'));
        $headers = $response->getHeader('Content-Security-Policy-Report-Only');
        $this->assertCount(1, $headers);
        $this->assertStringContainsString("https: 'nonce-", $headers[0]);
        $this->assertSame([], $response->getHeader('Report-To'));
        $this->assertSame([], $response->getHeader('NEL'));
    }

    /**
     * Test content security policy headers in enabled mode with Report-To and NEL.
     */
    #[\VuFindTest\Attribute\HtmlValidation(false)]
    public function testEnabled(): void
    {
        $this->changeConfigs([
            'contentsecuritypolicy' => [
                'CSP' => [
                    'use_nonce' => true,
                    'enabled' => [
                        'development' => true,
                        'production' => true,
                        'testing' => true,
                    ],
                ],
                'ReportTo' => [
                    'groups' => ['CSPReportingEndpoint'],
                ],
                'ReportToCSPReportingEndpoint' => [
                    'endpoints_url' => ['https://example.report-uri.com'],
                ],
                'NetworkErrorLogging' => [
                    'report_to' => 'CSPReportingEndpoint',
                ],
            ],
        ]);

        $response = $this->httpGet($this->getVuFindUrl());
        $headers = $response->getHeader('Content-Security-Policy');
        $this->assertCount(1, $headers);
        $this->assertStringContainsString("https: 'nonce-", $headers[0]);
        $this->assertSame([], $response->getHeader('Content-Security-Policy-Report-Only'));
        $this->assertSame(
            ['{"group":"CSPReportingEndpoint","max_age":86400,"endpoints":[{"url":"https://example.report-uri.com"}]}'],
            $response->getHeader('Report-To')
        );
        $this->assertSame(['{"report_to":"CSPReportingEndpoint","max_age":86400}'], $response->getHeader('NEL'));
    }

    /**
     * Test disabled content security policy.
     */
    #[\VuFindTest\Attribute\HtmlValidation(false)]
    public function testDisabled(): void
    {
        $this->changeConfigs([
            'contentsecuritypolicy' => [
                'CSP' => [
                    'enabled' => [
                        'development' => false,
                        'production' => false,
                        'testing' => false,
                    ],
                ],
            ],
        ]);

        $response = $this->httpGet($this->getVuFindUrl());
        $this->assertSame([], $response->getHeader('Content-Security-Policy'));
        $this->assertSame([], $response->getHeader('Content-Security-Policy-Report-Only'));
        $this->assertSame([], $response->getHeader('Report-To'));
        $this->assertSame([], $response->getHeader('NEL'));
    }
}
