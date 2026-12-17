<?php

/**
 * Asset manager view helper (for pre-processing, combining when appropriate, etc.).
 *
 * PHP version 8
 *
 * Copyright (C) Villanova University 2025.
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
 * @package  View_Helpers
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFindTheme\View\Helper;

use Laminas\View\Helper\HeadLink;
use Laminas\View\Helper\HeadScript;
use Laminas\View\Helper\HeadStyle;
use Laminas\View\Helper\InlineScript;
use VuFindTheme\AssetPipeline;
use VuFindTheme\ThemeInfo;

/**
 * Asset manager view helper (for pre-processing, combining when appropriate, etc.).
 *
 * @category VuFind
 * @package  View_Helpers
 * @author   Demian Katz <demian.katz@villanova.edu>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class AssetManager
{
    use RelativePathTrait;

    /**
     * Array of accumulated scripts, indexed by position (header/footer).
     *
     * @var array
     */
    protected $scripts;

    /**
     * Array of accumulated styles.
     *
     * @var array
     */
    protected $styles;

    /**
     * Array of accumulated stylesheets.
     *
     * @var array
     */
    protected $stylesheets;

    /**
     * Should we allow arbitrary attributes on scripts by default?
     */
    protected bool $allowArbitraryScriptAttributesByDefault = true;

    /**
     * Constructor.
     *
     * @param ThemeInfo     $themeInfo    Theme information service
     * @param AssetPipeline $pipeline     Asset pipeline helper
     * @param string        $baseUrlPath  Path part of the base URL
     * @param HeadLink      $headLink     HeadLink view helper
     * @param HeadStyle     $headStyle    HeadStyle view helper
     * @param InlineScript  $inlineScript InlineScript view helper
     * @param string        $cspNonce     Nonce from nonce generator (for content security policy)
     */
    public function __construct(
        protected ThemeInfo $themeInfo,
        protected AssetPipeline $pipeline,
        protected string $baseUrlPath,
        protected HeadLink $headLink,
        protected HeadStyle $headStyle,
        protected InlineScript $inlineScript,
        protected string $cspNonce = ''
    ) {
        $this->clearScriptList();
        $this->clearStyleList();
    }

    /**
     * Add raw CSS to the pipeline.
     *
     * @param string $css        Raw CSS.
     * @param array  $attributes Extra attributes for style tag
     * @param array  $options    Additional options (supported: exclude_from_pipeline)
     */
    public function appendStyleString(string $css, array $attributes = [], array $options = []): static
    {
        $this->styles[] = ['css' => $css, 'attributes' => $attributes, 'options' => $options];
        return $this;
    }

    /**
     * Add an entry to the list of stylesheets.
     *
     * @param string $href                  Stylesheet href
     * @param string $media                 Media
     * @param string $conditionalStylesheet Any conditions (no longer supported, but exists for back-compatibility)
     * @param array  $extras                Array of extra attributes
     * @param array  $options               Additional options (supported: exclude_from_pipeline)
     */
    public function appendStyleLink(
        string $href,
        string $media = 'screen',
        string $conditionalStylesheet = '',
        array $extras = [],
        array $options = []
    ): static {
        $this->stylesheets[] = ['href' => $href, 'media' => $media, 'conditionalStylesheet' => $conditionalStylesheet, 'extras' => $extras, 'options' => $options];
        return $this;
    }

    /**
     * Forcibly prepend a stylesheet, removing it from any existing position.
     *
     * @param string $href                  Stylesheet href
     * @param string $media                 Media
     * @param string $conditionalStylesheet Any conditions (no longer supported, but exists for back-compatibility)
     * @param array  $extras                Array of extra attributes
     * @param array  $options               Additional options (supported: exclude_from_pipeline)
     */
    public function forcePrependStyleLink(
        string $href,
        string $media = 'screen',
        string $conditionalStylesheet = '',
        array $extras = [],
        array $options = []
    ): static {
        $newSheets = [['href' => $href, 'media' => $media, 'conditionalStylesheet' => $conditionalStylesheet, 'extras' => $extras, 'options' => $options]];
        foreach ($this->stylesheets as $sheet) {
            if ($sheet['href'] !== $newSheets[0]['href']) {
                $newSheets[] = $sheet;
            }
        }
        $this->stylesheets = $newSheets;
        return $this;
    }

    /**
     * Clear the list of styles and stylesheets.
     */
    public function clearStyleList(): static
    {
        $this->styles = [];
        $this->stylesheets = [];
        return $this;
    }

    /**
     * Apply the appropriate arbitraryAttributesAllowed value to the provided view helper, using global
     * default and any override options. If the value was changed, return the original value that should be
     * restored after processing.
     *
     * @param HeadScript $helper  View helper to configure (note that InlineScript is a child of HeadScript)
     * @param array      $options Options array to evaluate
     */
    protected function applyArbitraryScriptAttributesOption(HeadScript $helper, array $options): ?bool
    {
        $newValue = $this->allowArbitraryScriptAttributesByDefault;
        $resetValue = null;
        if ($helper->arbitraryAttributesAllowed() !== $newValue) {
            $helper->setAllowArbitraryAttributes($newValue);
            $resetValue = !$newValue;
        }
        return $resetValue;
    }

    /**
     * Append raw script code.
     *
     * @param string $script   Script code
     * @param array  $attrs    Additional attributes for the script tag
     * @param string $position Position to output script (header or footer)
     * @param array  $options  Additional options (supported: exclude_from_pipeline)
     */
    public function appendScriptString(
        string $script,
        array $attrs = [],
        string $position = 'header',
        array $options = []
    ): static {
        $this->scripts[$position][] = ['script' => $script, 'attrs' => $attrs, 'options' => $options];
        return $this;
    }

    /**
     * Add an entry to the list of script files.
     *
     * @param string $src      Script src
     * @param array  $attrs    Additional attributes for the script tag
     * @param string $position Position to output script (header or footer)
     * @param array  $options  Additional options (supported: exclude_from_pipeline)
     */
    public function appendScriptLink(
        string $src,
        array $attrs = [],
        string $position = 'header',
        array $options = []
    ): static {
        $this->scripts[$position][] = ['src' => $src, 'attrs' => $attrs, 'options' => $options];
        return $this;
    }

    /**
     * Forcibly prepend a file, removing it from any existing position.
     *
     * @param string $src      Script src
     * @param array  $attrs    Additional attributes for the script tag
     * @param string $position Position to output script (header or footer)
     * @param array  $options  Additional options (supported: exclude_from_pipeline)
     */
    public function forcePrependScriptLink(
        string $src,
        array $attrs = [],
        string $position = 'header',
        array $options = []
    ): static {
        $newScripts = [['src' => $src, 'attrs' => $attrs, 'options' => $options]];
        foreach ($this->scripts[$position] as $script) {
            if (($script['src'] ?? null) !== $newScripts[0]['src']) {
                $newScripts[] = $script;
            }
        }
        $this->scripts[$position] = $newScripts;
        return $this;
    }

    /**
     * Prepend raw script code.
     *
     * @param string $script   Script code
     * @param array  $attrs    Additional attributes for the script tag
     * @param string $position Position to output script (header or footer)
     * @param array  $options  Additional options (supported: exclude_from_pipeline)
     */
    public function prependScriptString(
        string $script,
        array $attrs = [],
        string $position = 'header',
        array $options = []
    ): static {
        array_unshift($this->scripts[$position], ['script' => $script, 'attrs' => $attrs, 'options' => $options]);
        return $this;
    }

    /**
     * Clear the list of scripts.
     */
    public function clearScriptList(): static
    {
        $this->scripts = ['header' => [], 'footer' => []];
        return $this;
    }

    /**
     * Given a relative JS or CSS path, apply appropriate theme prefixing if possible; return null if
     * the resource could not be found in a theme.
     *
     * @param string $relPath Relative path to find in theme
     */
    protected function applyThemeToRelativePath(string $relPath): ?string
    {
        $details = $this->themeInfo->findContainingTheme($relPath, ThemeInfo::RETURN_ALL_DETAILS);
        if (!empty($details)) {
            $url = $this->baseUrlPath . "themes/{$details['theme']}/" . $relPath;
            $url .= str_contains($url, '?') ? '&_=' : '?_=';
            $url .= filemtime($details['path']);
            return $url;
        }
        // Cannot find in theme? Return null.
        return null;
    }

    /**
     * Return the HTML to output script assets in the requested position.
     *
     * @param mixed $position Position of assets (header or footer)
     */
    protected function outputScriptAssets($position): string
    {
        $output = [];
        $processedScripts = $this->pipeline->process($this->scripts[$position], 'js');
        foreach ($processedScripts as $script) {
            $options = $script['options'] ?? [];
            // Every $script will have either a script attribute (inline JS) or a src attribute (file):
            if (isset($script['script'])) {
                $output[] = $this->outputInlineScriptString($script['script'], $script['attrs'], $options);
            } else {
                if ($this->isRelativePath($script['src'])) {
                    if ($themePath = $this->applyThemeToRelativePath('js/' . $script['src'])) {
                        $script['src'] = $themePath;
                    }
                }
                $output[] = $this->outputInlineScriptLink($script['src'], $script['attrs'], $options);
            }
        }
        return implode("\n", $output);
    }

    /**
     * Return the HTML to output style assets.
     */
    protected function outputStyleAssets(): string
    {
        $processedStylesheets = $this->pipeline->process($this->stylesheets, 'css');
        foreach ($processedStylesheets as $sheet) {
            // Account for the theme system (when appropriate):
            if ($this->isRelativePath($sheet['href'])) {
                if ($themePath = $this->applyThemeToRelativePath('css/' . $sheet['href'])) {
                    $sheet['href'] = $themePath;
                }
            }

            $this->headLink->appendStylesheet(
                $sheet['href'],
                $sheet['media'],
                '',
                $sheet['extras']
            );
        }

        foreach ($this->styles as $style) {
            $this->headStyle->appendStyle($style['css'], $style['attributes']);
        }

        return ($this->headLink)() . "\n" . ($this->headStyle)();
    }

    /**
     * Output the collected assets for the header.
     */
    public function outputHeaderAssets(): string
    {
        return $this->outputStyleAssets() . "\n" . $this->outputScriptAssets('header');
    }

    /**
     * Output an inline script.
     *
     * @param string $script  Script code
     * @param array  $attrs   Additional attributes for the script tag
     * @param array  $options Additional options (none supported at the moment)
     */
    public function outputInlineScriptString(
        string $script,
        array $attrs = [],
        array $options = []
    ): string {
        if (!empty($this->cspNonce)) {
            $attrs['nonce'] = $this->cspNonce;
        }
        $resetArbitraryAttributes = $this->applyArbitraryScriptAttributesOption($this->inlineScript, $options);
        $type = $attrs['type'] ?? 'text/javascript';
        unset($attrs['type']);
        $this->inlineScript->setScript($script, $type, $attrs);
        $result = (string)($this->inlineScript)();
        if ($resetArbitraryAttributes !== null) {
            $this->inlineScript->setAllowArbitraryAttributes($resetArbitraryAttributes);
        }
        return $result;
    }

    /**
     * Output an inline script file.
     *
     * @param string $src     Script src
     * @param array  $attrs   Additional attributes for the script tag
     * @param array  $options Additional options (none supported at the moment)
     */
    public function outputInlineScriptLink(
        string $src,
        array $attrs = [],
        array $options = []
    ): string {
        if (!empty($this->cspNonce)) {
            $attrs['nonce'] = $this->cspNonce;
        }
        if ($this->isRelativePath($src)) {
            $src = $this->applyThemeToRelativePath('js/' . $src) ?? $src;
        }
        $resetArbitraryAttributes = $this->applyArbitraryScriptAttributesOption($this->inlineScript, $options);
        $type = $attrs['type'] ?? 'text/javascript';
        unset($attrs['type']);
        $this->inlineScript->setFile($src, $type, $attrs);
        $result = (string)($this->inlineScript)();
        if ($resetArbitraryAttributes !== null) {
            $this->inlineScript->setAllowArbitraryAttributes($resetArbitraryAttributes);
        }
        return $result;
    }

    /**
     * Output the collected assets for the footer.
     */
    public function outputFooterAssets(): string
    {
        return $this->outputScriptAssets('footer');
    }

    /**
     * Make helper invokable.
     */
    public function __invoke(): static
    {
        return $this;
    }
}
