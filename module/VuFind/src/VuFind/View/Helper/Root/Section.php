<?php

/**
 * Section view helper.
 *
 * PHP version 8
 *
 * Copyright (C) The National Library of Finland 2025.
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
 * @author   Aleksi Peebles <aleksi.peebles@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */

namespace VuFind\View\Helper\Root;

use Exception;
use Laminas\View\Resolver\ResolverInterface;
use VuFind\Section\PageRegion;
use VuFind\Section\Plugin\SectionInterface;
use VuFind\Section\SectionServiceInterface;
use VuFind\ServiceManager\Factory\Autowire;
use VuFind\View\Renderer\TemplateRendererInterface;

use function call_user_func_array;
use function is_callable;
use function is_string;

/**
 * Section view helper.
 *
 * @category VuFind
 * @package  View_Helpers
 * @author   Aleksi Peebles <aleksi.peebles@helsinki.fi>
 * @license  http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @link     https://vufind.org/wiki/development Wiki
 */
class Section
{
    use ClassBasedTemplateRendererTrait;

    /**
     * Section context key.
     */
    public const SECTION_PLUGIN_KEY = '__sectionPlugin';

    /**
     * Section context key.
     */
    public const SECTION_CONTEXT_KEY = '__sectionContext';

    /**
     * Additional context key.
     */
    public const ADDITIONAL_CONTEXT_KEY = '__additionalContext';

    /**
     * Default template directory.
     *
     * @var string
     */
    protected string $defaultTemplateDir = 'Section';

    /**
     * Key.
     *
     * @var string
     */
    protected string $key;

    /**
     * Section.
     *
     * @var SectionInterface
     */
    protected SectionInterface $section;

    /**
     * Template to use for the section.
     *
     * @var ?string
     */
    protected ?string $template;

    /**
     * Constructor.
     *
     * @param SectionServiceInterface   $sectionService   Section service
     * @param Context                   $contextHelper    Context helper
     * @param TemplateRendererInterface $templateRenderer Template renderer
     * @param ResolverInterface         $viewResolver     View resolver
     */
    public function __construct(
        protected SectionServiceInterface $sectionService,
        #[Autowire(container: 'ViewHelperManager')]
        Context $contextHelper,
        TemplateRendererInterface $templateRenderer,
        ResolverInterface $viewResolver
    ) {
        $this->setClassBasedTemplateRendererDependencies($templateRenderer, $viewResolver, $contextHelper);
    }

    /**
     * Store a section object and return this object.
     *
     * @param string       $key      Section key
     * @param array|string $config   Configuration or configuration path (optional)
     * @param ?string      $template File name of template used to render section (persistent, optional)
     *
     * @return static
     */
    public function __invoke(
        string $key,
        array|string $config = SectionServiceInterface::DEFAULT_CONFIG_NAME,
        ?string $template = null
    ): static {
        $this->key = $key;
        // Always call section service as the configuration might be different.
        if (is_string($config)) {
            $config = $this->sectionService->getSectionConfig($key, $config);
        }
        $this->section = $this->sectionService->getSection($key, $config);
        $this->template = $template;
        return $this;
    }

    /**
     * By default, proxy method calls to the section class.
     *
     * @param string $methodName The name of the called method.
     * @param array  $params     Array of passed parameters.
     *
     * @return mixed             Varies by method (null if undefined method)
     */
    public function __call($methodName, $params)
    {
        $method = [$this->section, $methodName];
        if (is_callable($method)) {
            return call_user_func_array($method, $params);
        }
        return null;
    }

    /**
     * Render a section.
     *
     * The template used will be the first existing template from the following:
     *   - render call specific template
     *   - invoke call specific template
     *   - key and region based template
     *   - class and region based template
     *   - region based template.
     *
     * Keys and brief class names are mapped to folder names.
     *
     * @param array             $context    Additional context to be merged with section context (optional)
     * @param PageRegion|string $pageRegion Page region in which the section is used (optional)
     * @param ?string           $template   File name of template used to render section (call specific, optional)
     *
     * @return string
     */
    public function render(
        array $context = [],
        PageRegion|string $pageRegion = PageRegion::Default,
        ?string $template = null
    ): string {
        if (null === ($sectionContext = $this->section->getSectionContext($pageRegion))) {
            return '';
        }
        $mergedContext = array_merge($sectionContext, $context);
        $mergedContext[self::SECTION_PLUGIN_KEY] = $this->section;
        $mergedContext[self::SECTION_CONTEXT_KEY] = $sectionContext;
        $mergedContext[self::ADDITIONAL_CONTEXT_KEY] = $context;

        // Render or invoke call specific template.
        $template ??= $this->template;
        if ($template && $this->viewResolver->resolve($template)) {
            return $this->templateRenderer->renderTemplateAsString(template: $template, params: $mergedContext);
        }

        // Key and region based template.
        $template = "{$this->defaultTemplateDir}/{$this->key}/region-{$pageRegion->value}.phtml";
        if ($this->viewResolver->resolve($template)) {
            return $this->templateRenderer->renderTemplateAsString(template: $template, params: $mergedContext);
        }

        // Class and region based template
        $briefClass = $this->getBriefClass($this->section::class);
        $template = "{$this->defaultTemplateDir}/$briefClass/region-{$pageRegion->value}.phtml";
        if ($this->viewResolver->resolve($template)) {
            return $this->templateRenderer->renderTemplateAsString(template: $template, params: $mergedContext);
        }

        // Region based template.
        $template = "{$this->defaultTemplateDir}/region-{$pageRegion->value}.phtml";
        if ($this->viewResolver->resolve($template)) {
            return $this->templateRenderer->renderTemplateAsString(template: $template, params: $mergedContext);
        }

        throw new Exception('No matching template found');
    }
}
