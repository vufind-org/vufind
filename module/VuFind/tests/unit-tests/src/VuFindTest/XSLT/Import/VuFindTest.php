<?php

/**
 * XSLT helper tests.
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2019.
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

namespace VuFindTest\XSLT\Import;

use VuFind\XSLT\Import\VuFind;

use function chr;

/**
 * XSLT helper tests.
 *
 * @category VuFind
 * @package  Tests
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development:testing:unit_tests Wiki
 */
class VuFindTest extends \PHPUnit\Framework\TestCase
{
    use \VuFindTest\Feature\ConfigRelatedServicesTrait;

    /**
     * Support method -- set up a mock container for testing the class.
     *
     * @return \VuFindTest\Container\MockContainer
     */
    protected function getMockContainer()
    {
        $container = new \VuFindTest\Container\MockContainer($this);
        $serviceManager = new \VuFindTest\Container\MockDbServicePluginManager($this);
        $container->set(\VuFind\Db\Service\PluginManager::class, $serviceManager);
        return $container;
    }

    /**
     * Test the getChangeTracker helper.
     *
     * @return void
     */
    public function testGetChangeTracker()
    {
        VuFind::setServiceLocator($this->getMockContainer());
        $this->assertInstanceOf(\VuFind\Db\Service\ChangeTrackerServiceInterface::class, VuFind::getChangeTracker());
    }

    /**
     * Test the getConfig helper.
     *
     * @return void
     */
    public function testGetConfig()
    {
        $container = $this->getMockContainer();
        $this->addConfigRelatedServicesToContainer($container);
        $config = $container->get(\VuFind\Config\ConfigManagerInterface::class)->getConfigObject('config');
        VuFind::setServiceLocator($container);
        $this->assertEquals($config, VuFind::getConfig());
    }

    /**
     * Test the harvestTextFile helper.
     *
     * @return void
     */
    public function testHarvestTextFile()
    {
        $this->assertEquals(
            file_get_contents(__FILE__),
            VuFind::harvestTextFile('file://' . __FILE__)
        );
    }

    /**
     * Data provider for testStripBadChars.
     *
     * @return \Iterator
     */
    public static function stripBadCharsProvider(): \Iterator
    {
        yield 'control character' => ['f' . chr(8) . 'oo', 'f oo'];
        yield 'null character' => ['f' . chr(0) . 'oo', 'f oo'];
        yield 'punctuation' => ['a.b, (c) d-e/f & "g"!', 'a.b, (c) d-e/f & "g"!'];
        yield 'white space' => ["a\tb\r\nc", "a\tb\r\nc"];
        yield 'multi-byte characters' => ['Äpfel 漢字 😀', 'Äpfel 漢字 😀'];
        yield 'illegal multi-byte character' => ["a\u{FFFF}b", 'a b'];
        yield 'invalid UTF-8' => ["Äpfel\xFF, b", 'Äpfel?, b'];
    }

    /**
     * Test the stripBadChars helper.
     *
     * @param string $input    Input to test
     * @param string $expected Expected output of test
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('stripBadCharsProvider')]
    public function testStripBadChars(string $input, string $expected): void
    {
        $this->assertSame($expected, VuFind::stripBadChars($input));
    }

    /**
     * Test the mapString helper.
     *
     * @return void
     */
    public function testMapString()
    {
        $this->assertEquals(
            'CD',
            VuFind::mapString('SoundDisc', 'format_map.properties')
        );
    }

    /**
     * Test the stripArticles helper.
     *
     * @return void
     */
    public function testStripArticles()
    {
        $this->assertEquals('title', VuFind::stripArticles('The Title'));
        $this->assertEquals('title', VuFind::stripArticles('A Title'));
        $this->assertEquals('odd title', VuFind::stripArticles('An Odd Title'));
    }

    /**
     * Test the xmlAsText helper.
     *
     * @return void
     */
    public function testXmlAsText()
    {
        $doc = new \DOMDocument('1.0');
        $node = new \DOMElement('bar', 'foo');
        $doc->appendChild($node);
        $expected = '<?xml version="1.0"?>' . "\n<bar>foo</bar>\n";
        $this->assertEquals($expected, VuFind::xmlAsText([$node]));
    }

    /**
     * Test the removeTagAndReturnXMLasText helper.
     *
     * @return void
     */
    public function testRemoveTagAndReturnXMLasText()
    {
        $doc = new \DOMDocument('1.0');
        $node = new \DOMElement('bar', 'foo');
        $doc->appendChild($node);
        $node->appendChild(new \DOMElement('xyzzy', 'baz'));
        $expected = '<?xml version="1.0"?>' . "\n<bar>foo</bar>\n";
        $this->assertEquals(
            $expected,
            VuFind::removeTagAndReturnXMLasText([$node], 'xyzzy')
        );
    }

    /**
     * Test the explode helper.
     *
     * @return void
     */
    public function testExplode()
    {
        $expected = '<?xml version="1.0" encoding="utf-8"?>'
            . "\n<part>a</part>\n<part>b</part>\n";
        $this->assertEquals(
            $expected,
            simplexml_import_dom(VuFind::explode(',', 'a,b'))->asXml()
        );
    }

    /**
     * Test the implode helper.
     *
     * @return void
     */
    public function testImplode()
    {
        $domify = function ($input): \DOMElement {
            return new \DOMElement('foo', $input);
        };
        $this->assertEquals(
            'a.b.c',
            VuFind::implode('.', array_map($domify, ['a', 'b', 'c']))
        );
    }

    /**
     * Test the extractBestDateOrRange helper.
     *
     * @return void
     */
    public function testExtractBestDateOrRange()
    {
        $data = [
            '1990' => ['foo', 'bar', '1990'],
            '1990-1991' => ['foo', '1990-1991', '1992'],
            'foo' => ['foo', 'bar', 'baz'],
        ];
        $domify = function ($input): \DOMElement {
            return new \DOMElement('foo', $input);
        };
        foreach ($data as $output => $input) {
            $this->assertEquals(
                $output,
                VuFind::extractBestDateOrRange(
                    array_map($domify, $input)
                )
            );
        }
    }

    /**
     * Test the extractEarliestYear helper.
     *
     * @return void
     */
    public function testExtractEarliestYear()
    {
        $data = [
            'October 9, 1990 (approx)' => '1990',
            'the year 0' => '0',
            'published 1927-1929' => '1927',
            '2005-1999' => '1999',
            'there is no year to be found here' => '',
        ];
        foreach ($data as $input => $output) {
            $this->assertEquals(
                $output,
                VuFind::extractEarliestYear(
                    [new \DOMElement('foo', $input)]
                )
            );
        }
    }

    /**
     * DataProvider for name-related tests.
     *
     * @return array
     */
    public static function nameProvider(): array
    {
        return [
            'single name' => ['foo', 'foo'],
            'two-part name' => ['foo bar', 'bar, foo'],
            'long name' => ['foo bar baz xyzzy', 'xyzzy, foo bar baz'],
        ];
    }

    /**
     * DataProvider for testIsInvertedName().
     *
     * @return \Iterator
     */
    public static function isInvertedNameProvider(): \Iterator
    {
        yield ['foo bar', false];
        yield ['foo bar, jr.', false];
        yield ['bar, foo', true];
        yield ['bar, foo, jr.', true];
    }

    /**
     * Test the isInvertedName helper.
     *
     * @param string $input  Input to test
     * @param bool   $output Expected output of test
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('isInvertedNameProvider')]
    public function testIsInvertedName(string $input, bool $output): void
    {
        $this->assertSame($output, VuFind::isInvertedName($input));
    }

    /**
     * Test the invertName helper.
     *
     * @param string $input  Input to test
     * @param string $output Expected output of test
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('nameProvider')]
    public function testInvertName(string $input, string $output): void
    {
        $this->assertSame($output, VuFind::invertName($input));
    }

    /**
     * Test the invertNames helper.
     *
     * @return void
     */
    public function testInvertNames(): void
    {
        $input = [];
        $output = new \DOMDocument('1.0', 'utf-8');
        // Leverage the data provider to create an array of input elements and
        // an expected output document to compare against real output:
        foreach ($this->nameProvider() as $current) {
            $input[] = new \DOMElement('name', $current[0]);
            $output->appendChild(new \DOMElement('name', $current[1]));
        }
        $this->assertEquals(
            $output->saveXML(),
            VuFind::invertNames($input)->saveXML()
        );
    }

    /**
     * Data provider for testTitleSortLower().
     *
     * @return \Iterator
     */
    public static function titleSortLowerProvider(): \Iterator
    {
        yield 'basic lowercasing' => ['ABCDEF', 'abcdef'];
        yield 'Latin accent stripping' => ['çèñüĂ', 'cenua'];
        yield 'Punctuation stripping' => ['this:that:...!>!the other', 'this that the other'];
        yield 'Japanese text' => ['日本語テキスト', '日本語テキスト'];
        yield 'Leading bracket' => ['[foo', 'foo'];
        yield 'Trailing bracket' => ['foo]', 'foo'];
        yield 'Outer brackets' => ['[foo]', 'foo'];
        yield 'Stacked outer brackets' => ['[[foo]]', 'foo'];
        yield 'Tons of brackets' => ['[]foo][[', 'foo'];
        yield 'Inner brackets' => ['foo[]foo', 'foo foo'];
        yield 'Trailing whitespace' => ['foo   ', 'foo'];
        yield 'Trailing punctuation' => ['foo /.', 'foo'];
    }

    /**
     * Test the titleSortLower helper.
     *
     * @param string $input    Input to test
     * @param string $expected Expected output of test
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('titleSortLowerProvider')]
    public function testTitleSortLower($input, $expected): void
    {
        $this->assertEquals($expected, VuFind::titleSortLower($input));
    }

    /**
     * Test that the Tika command is built without exposing its input to a shell.
     *
     * @return void
     */
    public function testGetTikaCommand(): void
    {
        $container = $this->getMockContainer();
        $configManager = $this->createMock(\VuFind\Config\ConfigManagerInterface::class);
        $configManager->method('getConfigObject')->with('fulltext')
            ->willReturn(new \VuFind\Config\Config(['Tika' => ['path' => '/opt/my tika/tika.jar']]));
        $container->set(\VuFind\Config\ConfigManagerInterface::class, $configManager);
        VuFind::setServiceLocator($container);
        $url = 'http://localhost/a.pdf?x=1&y=2;echo $(id)';
        [$command] = VuFind::getTikaCommand($url, '/tmp/out', '--text  --foo');
        $this->assertSame(
            ['java', '-jar', '/opt/my tika/tika.jar', '--text', '--foo', '--encoding=UTF8', $url],
            $command
        );
    }

    /**
     * Data provider for testGetApertureCommand.
     *
     * @return \Iterator
     */
    public static function getApertureCommandProvider(): \Iterator
    {
        yield 'default method' => [[], '/opt/my aperture/webcrawler.sh'];
        yield 'file crawler' => [['filecrawler'], '/opt/my aperture/filecrawler.sh'];
    }

    /**
     * Test that the Aperture command passes on its arguments unchanged.
     *
     * @param array  $extraArgs       Extra arguments for getApertureCommand
     * @param string $expectedProgram Expected program to run
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('getApertureCommandProvider')]
    public function testGetApertureCommand(array $extraArgs, string $expectedProgram): void
    {
        $container = $this->getMockContainer();
        $configManager = $this->createMock(\VuFind\Config\ConfigManagerInterface::class);
        $config = ['Aperture' => ['webcrawler' => '/opt/my aperture/webcrawler.sh']];
        $configManager->method('getConfigObject')->with('fulltext')
            ->willReturn(new \VuFind\Config\Config($config));
        $container->set(\VuFind\Config\ConfigManagerInterface::class, $configManager);
        VuFind::setServiceLocator($container);
        $url = 'http://localhost/a file.pdf?x=1&y=2';
        [$command] = VuFind::getApertureCommand($url, '/tmp/out', ...$extraArgs);
        $this->assertSame([$expectedProgram, '-o', '/tmp/out', '-x', $url], $command);
    }
}
