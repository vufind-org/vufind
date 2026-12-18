<?php
return [
    'extends' => false,
    'helpers' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'factories' => [
            \Laminas\View\Helper\EscapeHtmlAttr::class => \VuFind\View\Helper\Root\EscapeHtmlAttrFactory::class,
            \Laminas\View\Helper\HeadTitle::class => \VuFind\View\Helper\Root\HeadTitleFactory::class,
            'authorNotes' => \VuFind\View\Helper\Root\ContentLoaderFactory::class,
            'summaries' => \VuFind\View\Helper\Root\ContentLoaderFactory::class,
        ],
        'initializers' => [
            \VuFind\View\Helper\Root\HelperInitializer::class,
        ],
        'aliases' => [
            'accountCapabilities' => \VuFind\View\Helper\Root\AccountCapabilities::class,
            'addEllipsis' => \VuFind\View\Helper\Root\AddEllipsis::class,
            'alphabrowse' => \VuFind\View\Helper\Root\AlphaBrowse::class,
            'auth' => \VuFind\View\Helper\Root\Auth::class,
            'availabilityStatus' => \VuFind\View\Helper\Root\AvailabilityStatus::class,
            'breadcrumbs' => \VuFind\View\Helper\Root\Breadcrumbs::class,
            'browse' => \VuFind\View\Helper\Root\Browse::class,
            'bulkAction' => \VuFind\View\Helper\Root\BulkAction::class,
            'captcha' => \VuFind\View\Helper\Root\Captcha::class,
            'cart' => \VuFind\View\Helper\Root\Cart::class,
            'citation' => \VuFind\View\Helper\Root\Citation::class,
            'cleanHtml' => \VuFind\View\Helper\Root\CleanHtml::class,
            'component' => \VuFind\View\Helper\Root\Component::class,
            'config' => \VuFind\View\Helper\Root\Config::class,
            'content' => \VuFind\View\Helper\Root\Content::class,
            'contentBlock' => \VuFind\View\Helper\Root\ContentBlock::class,
            'context' => \VuFind\View\Helper\Root\Context::class,
            'cookieConsent' => \VuFind\View\Helper\Root\CookieConsent::class,
            'cookieManager' => \VuFind\View\Helper\Root\CookieManager::class,
            'csp' => \VuFind\View\Helper\Root\Csp::class,
            'currentPath' => \VuFind\View\Helper\Root\CurrentPath::class,
            'dateTime' => \VuFind\View\Helper\Root\DateTime::class,
            'developerSettings' => \VuFind\View\Helper\Root\DeveloperSettings::class,
            'displayLanguageOption' => \VuFind\View\Helper\Root\DisplayLanguageOption::class,
            'escapeOrCleanHtml' => \VuFind\View\Helper\Root\EscapeOrCleanHtml::class,
            'explainElement' => \VuFind\View\Helper\Root\ExplainElement::class,
            'export' => \VuFind\View\Helper\Root\Export::class,
            'feedback' => \VuFind\View\Helper\Root\Feedback::class,
            'flashmessages' => \VuFind\View\Helper\Root\Flashmessages::class,
            'geocoords' => \VuFind\View\Helper\Root\GeoCoords::class,
            'globals' => \VuFind\View\Helper\Root\Globals::class,
            'googleanalytics' => \VuFind\View\Helper\Root\GoogleAnalytics::class,
            'googleTagManager' => \VuFind\View\Helper\Root\GoogleTagManager::class,
            'helpText' => \VuFind\View\Helper\Root\HelpText::class,
            'highlight' => \VuFind\View\Helper\Root\Highlight::class,
            'historylabel' => \VuFind\View\Helper\Root\HistoryLabel::class,
            'holdings' => \VuFind\View\Helper\Root\Holdings::class,
            'htmlSafeJsonEncode' => \VuFind\View\Helper\Root\HtmlSafeJsonEncode::class,
            'identifierLinker' => \VuFind\View\Helper\Root\IdentifierLinker::class,
            'ils' => \VuFind\View\Helper\Root\Ils::class,
            'icon' => \VuFind\View\Helper\Root\Icon::class,
            'jsConfigs' => \VuFind\View\Helper\Root\JsConfigs::class,
            'jsIcons' => \VuFind\View\Helper\Root\JsIcons::class,
            'jsTranslations' => \VuFind\View\Helper\Root\JsTranslations::class,
            'keepAlive' => \VuFind\View\Helper\Root\KeepAlive::class,
            'libraryCards' => \VuFind\View\Helper\Root\LibraryCards::class,
            'linkify' => \VuFind\View\Helper\Root\Linkify::class,
            'localizedNumber' => \VuFind\View\Helper\Root\LocalizedNumber::class,
            'makeLink' => \VuFind\View\Helper\Root\MakeLink::class,
            'makeTag' => \VuFind\View\Helper\Root\MakeTag::class,
            'markdown' => \VuFind\View\Helper\Root\Markdown::class,
            'matomo' => \VuFind\View\Helper\Root\Matomo::class,
            'metadata' => \VuFind\View\Helper\Root\Metadata::class,
            'methodTimedBlocks' => \VuFind\View\Helper\Root\MethodTimedBlocks::class,
            'notices' => \VuFind\View\Helper\Root\Notices::class,
            'openUrl' => \VuFind\View\Helper\Root\OpenUrl::class,
            'operatorToFieldPrefix' => \VuFind\View\Helper\Root\OperatorToFieldPrefix::class,
            'overdrive' => \VuFind\View\Helper\Root\Overdrive::class,
            'paginationControl' => \VuFind\View\Helper\Root\PaginationControl::class,
            'permission' => \VuFind\View\Helper\Root\Permission::class,
            'printArrayHtml' => \VuFind\View\Helper\Root\PrintArrayHtml::class,
            'printms' => \VuFind\View\Helper\Root\Printms::class,
            'proxyUrl' => \VuFind\View\Helper\Root\ProxyUrl::class,
            'ratings' => \VuFind\View\Helper\Root\Ratings::class,
            'recommend' => \VuFind\View\Helper\Root\Recommend::class,
            'record' => \VuFind\View\Helper\Root\Record::class,
            'recordDataFormatter' => \VuFind\View\Helper\Root\RecordDataFormatter::class,
            'recordLinker' => \VuFind\View\Helper\Root\RecordLinker::class,
            'recordTabs' => \VuFind\View\Helper\Root\RecordTabs::class,
            'relais' => \VuFind\View\Helper\Root\Relais::class,
            'related' => \VuFind\View\Helper\Root\Related::class,
            'render' => \VuFind\View\Helper\Root\Render::class,
            'renderArray' => \VuFind\View\Helper\Root\RenderArray::class,
            'resultfeed' => \VuFind\View\Helper\Root\ResultFeed::class,
            'safeMoneyFormat' => \VuFind\View\Helper\Root\SafeMoneyFormat::class,
            'schemaOrg' => \VuFind\View\Helper\Root\SchemaOrg::class,
            'searchMemory' => \VuFind\View\Helper\Root\SearchMemory::class,
            'searchOptions' => \VuFind\View\Helper\Root\SearchOptions::class,
            'searchParams' => \VuFind\View\Helper\Root\SearchParams::class,
            'searchSettings' => \VuFind\View\Helper\Root\SearchSettings::class,
            'searchTabs' => \VuFind\View\Helper\Root\SearchTabs::class,
            'searchbox' => \VuFind\View\Helper\Root\SearchBox::class,
            'section' => \VuFind\View\Helper\Root\Section::class,
            'serverUrl' => \VuFind\View\Helper\Root\ServerUrl::class,
            'shortenUrl' => \VuFind\View\Helper\Root\ShortenUrl::class,
            'sorter' => \VuFind\View\Helper\Root\Sorter::class,
            'sortFacetList' => \VuFind\View\Helper\Root\SortFacetList::class,
            'summon' => \VuFind\View\Helper\Root\Summon::class,
            'systemEmail' => \VuFind\View\Helper\Root\SystemEmail::class,
            'themeConfig' => \VuFind\View\Helper\Root\ThemeConfig::class,
            'transEsc' => \VuFind\View\Helper\Root\TransEsc::class,
            'transEscAttr' => \VuFind\View\Helper\Root\TransEscAttr::class,
            'transEscWithPrefix' => \VuFind\View\Helper\Root\TransEscWithPrefix::class,
            'translate' => \VuFind\View\Helper\Root\Translate::class,
            'translationEmpty' => \VuFind\View\Helper\Root\TranslationEmpty::class,
            'truncate' => \VuFind\View\Helper\Root\Truncate::class,
            'userlist' => \VuFind\View\Helper\Root\UserList::class,
            'usertags' => \VuFind\View\Helper\Root\UserTags::class,

            'Laminas\View\Helper\Url' => \VuFind\View\Helper\Root\Url::class,
        ],
    ],
    'icons' => [
        'sets' => [
            /**
             * Define icon sets here.
             *
             * All sets need:
             * - 'template': which template the icon renders with
             * - 'src': the location of the relevant resource (font, css, images)
             * - 'prefix': prefix to place before each icon name for convenience
             *             (ie. fa fa- for FontAwesome, default "")
             */

            // Automates toggling between 'collapse-close' and 'collapse-open'.
            'Collapse' => [
                'template' => 'collapse',
            ],
            // Unicode symbol characters. Icons are defined as hex code points.
            'Unicode' => [
                'template' => 'unicode',
            ],
        ],
        'aliases' => [
            /**
             * Icons can be assigned or overridden here
             *
             * Format: 'icon' => [set:]icon[.extra.classes]
             * Icons assigned without set will use the defaultSet.
             * In order to specify extra CSS classes, you must also specify a set.
             *
             * All of the items below have been specified with Unicode to allow
             * for a strong inheritance safety net but this is not required.
             */
            'cites' => 'Unicode:275D',
            'cited-by' => 'Unicode:275E',

            'collapse' => 'Collapse:_',
            'collapse-close' => 'Unicode:2303',
            'collapse-open' => 'Unicode:2304',
        ],
    ],
];
