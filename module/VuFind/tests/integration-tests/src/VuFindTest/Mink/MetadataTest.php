<?php

/**
 * Mink test class for embedded metadata.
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
 * @link     https://vufind.org Main Page
 */

namespace VuFindTest\Mink;

use VuFind\Http\GuzzleService;
use VuFind\RecordDriver\SolrMarc;

/**
 * Mink test class for embedded metadata.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org Main Page
 */
class MetadataTest extends \VuFindTest\Integration\MinkTestCase
{
    /**
     * Data provider for testMetadata.
     */
    public static function metadataProvider(): \Generator
    {
        $jtitle = 'Arithmetic Facts';
        $atitle = 'Adding is Commutative';
        yield 'BEPress' => [
            'BEPress',
            ['bepress_citation_journal_title' => $jtitle, 'bepress_citation_title' => $atitle],
        ];
        yield 'DublinCore' => [
            'DublinCore',
            ['DC.language' => 'English', 'DC.relation.ispartof' => $jtitle, 'DC.title' => $atitle],
        ];
        yield 'Eprints' => [
            'Eprints',
            ['eprints.publication' => $jtitle, 'eprints.title' => $atitle],
        ];
        yield 'HighwirePress' => [
            'HighwirePress',
            ['citation_journal_title' => $jtitle, 'citation_language' => 'English', 'citation_title' => $atitle],
        ];
        yield 'OpenGraph' => [
            'OpenGraph',
            [
                'og:image' => '%%baseUrl%%/Cover/Show?author=&amp;callnumber=&amp;size=small&amp;title=Adding%20is'
                    . '%20Commutative&amp;recordid=jnl1-1&amp;source=Solr',
                'og:site_name' => 'Library Catalog',
                'og:title' => $atitle,
                'og:type' => 'article',
                'og:url' => '%%baseUrl%%/Record/jnl1-1',
            ],
        ];
        yield 'PRISM' => ['PRISM', ['prism.title' => $atitle]];
    }

    /**
     * Test that metadata plugins inject expected meta tags.
     *
     * @param string $format           Metadata format to test
     * @param array  $expectedMetadata Expected metadata (name => content format); content may contain %%baseUrl%%
     * placeholder, which will be substituted automatically with current base URL
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('metadataProvider')]
    public function testMetadata(string $format, array $expectedMetadata): void
    {
        $this->changeConfigs(['metadata' => ['Vocabularies' => [SolrMarc::class => [$format]]]]);
        $http = new GuzzleService([]);
        $response = $http->get($this->getVuFindUrl('/Record/jnl1-1'));
        $body = (string)$response->getBody();
        preg_match_all('/meta name="([^"]*)" content="([^"]*)"/', $body, $matches);
        $metadata = [];
        foreach ($matches[1] as $i => $key) {
            $metadata[$key] = $matches[2][$i] ?? null;
        }
        $fieldsToCheck = array_intersect_key($metadata, $expectedMetadata);
        $baseUrl = $this->getVuFindUrl();
        $expectedMetadata = array_map(
            fn ($val) => str_replace('%%baseUrl%%', $baseUrl, $val),
            $expectedMetadata
        );
        $this->assertSame($expectedMetadata, $fieldsToCheck, 'Actual metadata: ' . var_export($metadata, true));
    }

    /**
     * Standard teardown method.
     */
    public function tearDown(): void
    {
        // This test uses tools from the Mink base class but doesn't actually use Mink; thus, we only need to
        // clean up custom configurations in the tearDown method:
        $this->restoreConfigs();
    }
}
