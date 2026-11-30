<?php

namespace VuFind\Module\Config;

$config = [
    'router' => [
        'routes' => [
            'default' => [
                'type'    => 'Laminas\Router\Http\Segment',
                'options' => [
                    'route'    => '/[:controller[/[:action]]]',
                    'constraints' => [
                        'controller' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ],
                    'defaults' => [
                        'controller' => 'index',
                        'action'     => 'Home',
                    ],
                ],
            ],
            'alma-webhook' => [
                'type'    => 'Laminas\Router\Http\Segment',
                'options' => [
                    'route'    => '/Alma/Webhook/[:almaWebhookAction]',
                    'constraints' => [
                        'controller' => '[a-zA-Z][a-zA-Z0-9_-]*',
                        'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ],
                    'defaults' => [
                        'controller' => 'Alma',
                        'action' => 'Webhook',
                    ],
                ],
            ],
            'content-page' => [
                'type'    => 'Laminas\Router\Http\Regex',
                'options' => [
                    // Note: %2F is needed for encoded slashes to match the route regex:
                    'regex'    => '/[C|c]ontent/(?<page>[a-zA-Z]([a-zA-Z0-9/_-]|%2[fF])*)',
                    'defaults' => [
                        'controller' => 'Content',
                        'action'     => 'Content',
                    ],
                    'spec' => '/Content/%page%',
                ],
            ],
            'help' => [
                'type'    => 'Laminas\Router\Http\Segment',
                'options' => [
                    'route'    => '/Help/[:topic]',
                    'constraints' => [
                        'topic'     => '[a-zA-Z0-9_-]+',
                    ],
                    'defaults' => [
                        'controller' => 'Help',
                        'action'     => 'Home',
                    ],
                ],
            ],
            'shortlink' => [
                'type'    => 'Laminas\Router\Http\Segment',
                'options' => [
                    'route'    => '/short/[:id]',
                    'constraints' => [
                        'id'     => '[a-zA-Z0-9]+',
                    ],
                    'defaults' => [
                        'controller' => 'Shortlink',
                        'action'     => 'redirect',
                    ],
                ],
            ],
            'legacy-alphabrowse-results' => [
                'type' => 'Laminas\Router\Http\Literal',
                'options' => [
                    'route'    => '/AlphaBrowse/Results',
                    'defaults' => [
                        'controller' => 'Alphabrowse',
                        'action'     => 'Home',
                    ],
                ],
            ],
            'legacy-blender-results' => [
                'type' => 'Laminas\Router\Http\Literal',
                'options' => [
                    'route'    => '/Search/Blended',
                    'defaults' => [
                        'controller' => 'Blender',
                        'action'     => 'Results',
                    ],
                ],
            ],
            'legacy-bookcover' => [
                'type' => 'Laminas\Router\Http\Literal',
                'options' => [
                    'route'    => '/bookcover.php',
                    'defaults' => [
                        'controller' => 'Cover',
                        'action'     => 'Show',
                    ],
                ],
            ],
            'legacy-summonrecord' => [
                'type' => 'Laminas\Router\Http\Literal',
                'options' => [
                    'route'    => '/Summon/Record',
                    'defaults' => [
                        'controller' => 'SummonRecord',
                        'action'     => 'Home',
                    ],
                ],
            ],
            'legacy-worldcatrecord' => [
                'type' => 'Laminas\Router\Http\Literal',
                'options' => [
                    'route'    => '/WorldCat/Record',
                    'defaults' => [
                        'controller' => 'WorldcatRecord',
                        'action'     => 'Home',
                    ],
                ],
            ],
            'oidc-wellknown-configuration' => [
                'type' => 'Laminas\Router\Http\Literal',
                'options' => [
                    'route'    => '/.well-known/openid-configuration',
                    'defaults' => [
                        'controller' => 'OAuth2',
                        'action'     => 'wellKnownConfiguration',
                    ],
                ],
            ],
            'soap-shibboleth-logout-notification-handler' => [
                'type' => 'Laminas\Router\Http\Literal',
                'options' => [
                    'route' => '/soap/shiblogout',
                    'defaults' => [
                        'controller' => 'ShibbolethLogoutNotification',
                        'action' => 'index',
                    ],
                ],
                'child_routes' => [
                    'get' => [
                        'type' => 'method',
                        'options' => [
                            'verb' => 'get',
                            'defaults' => [
                                'action' => 'get',
                            ],
                        ],
                    ],
                    'post' => [
                        'type' => 'method',
                        'options' => [
                            'verb' => 'post',
                            'defaults' => [
                                'action' => 'post',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'controllers' => [
        'factories' => [
        ],
        'initializers' => [
            'VuFind\ServiceManager\ServiceInitializer',
        ],
        'aliases' => [
        ],
    ],
    'controller_plugins' => [
        'factories' => [
            'VuFind\Controller\Plugin\Permission' => 'VuFind\Controller\Plugin\PermissionFactory',
        ],
        'initializers' => [
            'VuFind\ServiceManager\ServiceInitializer',
        ],
        'aliases' => [
            'permission' => 'VuFind\Controller\Plugin\Permission',
        ],
    ],
    'service_manager' => [
        'allow_override' => true,
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractTopLevelServiceFactory::class,
        ],
        'factories' => [
            \Doctrine\ORM\EntityManager::class => \VuFind\Db\EntityManagerFactory::class,
            \Detection\MobileDetect::class => \Laminas\ServiceManager\Factory\InvokableFactory::class,
            \League\CommonMark\MarkdownConverter::class => \VuFind\Service\MarkdownFactory::class,
            \VuFind\Date\Converter::class => \VuFind\Service\DateConverterFactory::class,
            \VuFind\ILS\Logic\Holds::class => \VuFind\ILS\Logic\LogicFactory::class,
            \VuFind\ILS\Logic\TitleHolds::class => \VuFind\ILS\Logic\LogicFactory::class,
            \VuFind\Service\AuthorizationService::class => \VuFind\Service\AuthorizationServiceFactory::class,
            \VuFind\SMS\SMSInterface::class => \VuFind\SMS\Factory::class,
            \VuFind\UrlShortener\UrlShortenerInterface::class => \VuFind\UrlShortener\ServiceFactory::class,
            \VuFindHttp\HttpService::class => \VuFind\Service\HttpServiceFactory::class,
            \VuFindSearch\Service::class => \VuFind\Service\SearchServiceFactory::class,
            \Laminas\Session\SessionManager::class => \VuFind\Session\ManagerFactory::class,

            // Add a factory definition for the current interface (see also alias below):
            \Laminas\Translator\TranslatorInterface::class => \Laminas\I18n\Translator\TranslatorServiceFactory::class,
        ],
        'delegators' => [
            \Laminas\Translator\TranslatorInterface::class => [
                \VuFind\I18n\Translator\TranslatorFactory::class,
            ],
        ],
        'initializers' => [
            'VuFind\ServiceManager\ServiceInitializer',
        ],
        'aliases' => [
            // For legacy compatibility with Doctrine Laminas module
            'doctrine.connection.orm_vufind' => 'VuFind\Db\Connection',
            'doctrine.entitymanager.orm_vufind' => 'Doctrine\ORM\EntityManager',

            'Doctrine\ORM\EntityManagerInterface' => 'Doctrine\ORM\EntityManager',
            'VuFind\AccountCapabilities' => 'VuFind\Config\AccountCapabilities',
            'VuFind\AuthManager' => 'VuFind\Auth\Manager',
            'VuFind\AuthPluginManager' => 'VuFind\Auth\PluginManager',
            'VuFind\AutocompletePluginManager' => 'VuFind\Autocomplete\PluginManager',
            'VuFind\CacheManager' => 'VuFind\Cache\Manager',
            'VuFind\ChannelProviderPluginManager' => 'VuFind\ChannelProvider\PluginManager',
            'VuFind\Config\ConfigManagerInterface' => 'VuFind\Config\ConfigManager',
            'VuFind\ContentPluginManager' => 'VuFind\Content\PluginManager',
            'VuFind\ContentAuthorNotesPluginManager' => 'VuFind\Content\AuthorNotes\PluginManager',
            'VuFind\ContentCoversPluginManager' => 'VuFind\Content\Covers\PluginManager',
            'VuFind\ContentExcerptsPluginManager' => 'VuFind\Content\Excerpts\PluginManager',
            'VuFind\ContentReviewsPluginManager' => 'VuFind\Content\Reviews\PluginManager',
            'VuFind\ContentSummariesPluginManager' => 'VuFind\Content\Summaries\PluginManager',
            'VuFind\ContentTOCPluginManager' => 'VuFind\Content\TOC\PluginManager',
            'VuFind\CookieManager' => 'VuFind\Cookie\CookieManager',
            'VuFind\DateConverter' => 'VuFind\Date\Converter',
            'VuFind\HierarchicalFacetHelper' => 'VuFind\Search\Solr\HierarchicalFacetHelper',
            'VuFind\HierarchyDriverPluginManager' => 'VuFind\Hierarchy\Driver\PluginManager',
            'VuFind\HierarchyTreeDataFormatterPluginManager' => 'VuFind\Hierarchy\TreeDataFormatter\PluginManager',
            'VuFind\HierarchyTreeDataSourcePluginManager' => 'VuFind\Hierarchy\TreeDataSource\PluginManager',
            'VuFind\HierarchyTreeRendererPluginManager' => 'VuFind\Hierarchy\TreeRenderer\PluginManager',
            'VuFind\HMAC' => 'VuFind\Crypt\HMAC',
            'VuFind\Http' => 'VuFindHttp\HttpService',
            'VuFind\ILSAuthenticator' => 'VuFind\Auth\ILSAuthenticator',
            'VuFind\ILSConnection' => 'VuFind\ILS\Connection',
            'VuFind\ILSDriverPluginManager' => 'VuFind\ILS\Driver\PluginManager',
            'VuFind\ILSHoldLogic' => 'VuFind\ILS\Logic\Holds',
            'VuFind\ILSHoldSettings' => 'VuFind\ILS\HoldSettings',
            'VuFind\ILSTitleHoldLogic' => 'VuFind\ILS\Logic\TitleHolds',
            'VuFind\IpAddressUtils' => 'VuFind\Net\IpAddressUtils',
            'VuFind\Logger' => 'VuFind\Log\Logger',
            'VuFind\Mailer' => 'VuFind\Mailer\Mailer',
            'VuFind\Recaptcha' => 'VuFind\Service\ReCaptcha',
            'VuFind\RecommendPluginManager' => 'VuFind\Recommend\PluginManager',
            'VuFind\RecordCache' => 'VuFind\Record\Cache',
            'VuFind\RecordDriverPluginManager' => 'VuFind\RecordDriver\PluginManager',
            'VuFind\RecordLoader' => 'VuFind\Record\Loader',
            'VuFind\RecordRouter' => 'VuFind\Record\Router',
            'VuFind\RecordTabPluginManager' => 'VuFind\RecordTab\PluginManager',
            'VuFind\RelatedPluginManager' => 'VuFind\Related\PluginManager',
            'VuFind\ResolverDriverPluginManager' => 'VuFind\Resolver\Driver\PluginManager',
            'VuFind\Search' => 'VuFindSearch\Service',
            'VuFind\SearchOptionsPluginManager' => 'VuFind\Search\Options\PluginManager',
            'VuFind\SearchParamsPluginManager' => 'VuFind\Search\Params\PluginManager',
            'VuFind\SearchResultsPluginManager' => 'VuFind\Search\Results\PluginManager',
            'VuFind\SearchRunner' => 'VuFind\Search\SearchRunner',
            'VuFind\SearchSpecsReader' => 'VuFind\Config\SearchSpecsReader',
            'VuFind\SearchTabsHelper' => 'VuFind\Search\SearchTabsHelper',
            'VuFind\Section\SectionServiceInterface' => 'VuFind\Section\SectionService',
            'VuFind\Service\AuthorizationServiceInterface' => 'VuFind\Service\AuthorizationService',
            'VuFind\SessionManager' => 'Laminas\Session\SessionManager',
            'VuFind\SessionPluginManager' => 'VuFind\Session\PluginManager',
            'VuFind\SMS' => 'VuFind\SMS\SMSInterface',
            'VuFind\Tags' => 'VuFind\Tags\TagsService',
            'VuFind\Translator' => 'Laminas\Translator\TranslatorInterface',
            'VuFind\YamlReader' => 'VuFind\Config\YamlReader',
            'VuFind\Validator\Csrf' => 'VuFind\Validator\SessionCsrf',
            'VuFind\Validator\CsrfInterface' => 'VuFind\Validator\SessionCsrf',
            'VuFind\View\FlashMessenger\FlashMessengerInterface' => 'VuFind\View\FlashMessenger\FlashMessenger',
            'VuFind\View\Renderer\TemplateRendererInterface' => 'VuFind\View\Renderer\LaminasTemplateRenderer',

            'Laminas\Session\ManagerInterface' => 'Laminas\Session\SessionManager',

            // Overrides:
            'Laminas\Escaper\Escaper' => 'VuFind\Escaper\Escaper',
            'Laminas\Validator\Csrf' => 'VuFind\Validator\SessionCsrf',
            'League\CommonMark\ConverterInterface' => 'League\CommonMark\MarkdownConverter',
            'Request' => 'VuFind\Http\PhpEnvironment\Request',

            // Override Laminas-i18n alias pointing to a deprecated interface:
            // TODO: Remove after updating to laminas-servicemanager 4.5 or later.
            \Laminas\Translator\TranslatorInterface::class => null,
        ],
        'shared' => [
            'VuFind\Crypt\BlockCipher' => false,
            'VuFind\Form\Form' => false,
            'VuFind\Http\CachingDownloader' => false,
        ],
    ],
    'translator' => [],
    'translator_plugins' => [
        'factories' => [
            'VuFind\I18n\Translator\Loader\ExtendedIni' => 'VuFind\I18n\Translator\Loader\ExtendedIniFactory',
        ],
        'aliases' => [
            'ExtendedIni' => 'VuFind\I18n\Translator\Loader\ExtendedIni',
        ],
    ],
    'view_helpers' => [
        'initializers' => [
            'VuFind\ServiceManager\ServiceInitializer',
        ],
    ],
    'view_manager' => [
        'display_not_found_reason' => APPLICATION_ENV == 'development',
        'display_exceptions'       => APPLICATION_ENV == 'development',
        'not_found_template'       => 'error/404',
        'exception_template'       => 'error/index',
        'template_path_stack'      => [],
    ],
    // This section contains all VuFind-specific settings (i.e. configurations
    // unrelated to specific Laminas components).
    'vufind' => [
        // This section contains all action specific configuration that gets applied to actions before they're executed.
        //
        // The configuration is an array of associative arrays of configuration entries. Each entry is identified by its
        // key so that any specific entry can be overridden in other modules.
        //
        // Note: Each module should use a module specific prefix in their own entries to avoid any unintentional clashes
        // between modules. A good practice is to prefix each config entry key with lowercase module name followed by
        // an underscore and the actual identifier (e.g. 'vufindadmin_admin').
        //
        // Valid keys for each configuration entry:
        //   - actionIds             An array of action identifiers or prefixes the configuration applies to. This can
        //                           be a simple string in format 'category/action' (all lowercase) or an array for
        //                           matching the beginning of the action identifier (again all lowercase):
        //                           [
        //                             'type' => 'prefix',
        //                              'prefix' => 'category/',
        //                           ],
        //
        //   - accessPermission      Set access permission (string|false|null, see AccessPermissionInterface)
        //   - accessDeniedBehavior  Set behavior when access is denied (string|null, see AccessPermissionInterface)
        //   - backendId             Set search backend identifier (string)
        //   - defaultTab            Set default tab (string|null)
        //   - fallbackDefaultTab    Set fallback default tab (string; empty string to use Site/defaultRecordTab from
        //                           config)
        //   - poweredBy             Set "Powered by" displayed in page footer
        'action_config' => [
            // Account:
            'vufind_account' => [
                'actionIds' => [
                    'account/completelogin',
                    'account/createaccount',
                    'account/login',
                    'account/logout',
                    'account/recover',
                    'account/resetpassword',
                    'account/userlogin',
                    'account/verify',
                    'account/verifyotp',
                    'account/verifyrecoveryotp',
                ],
                // Default to false rather than null because we don't want a default setting to override the action's
                // accessibility and break login, account creation or account recovery:
                'accessPermission' => false,
            ],

            // Author (multiple backends!):
            'vufind_author_search_author_facets' => [
                'actionIds' => [
                    'author/search',
                ],
                'searchClassId' => 'SolrAuthorFacets',
            ],
            'vufind_author_search_home' => [
                'actionIds' => [
                    'author/home',
                ],
                'backendId' => 'Solr',
            ],
            'vufind_author_search_facets_and_results' => [
                'actionIds' => [
                    'author/facetlist',
                    'author/results',
                ],
                'searchClassId' => 'SolrAuthor',
            ],

            // Authority:
            'vufind_authority_search' => [
                'actionIds' => [
                    'authority/facetlist',
                    'authority/home',
                    'authority/search',
                ],
                'backendId' => 'SolrAuth',
            ],

            // Blender:
            'vufind_blended_search' => [
                'actionIds' => [
                    'blender/advanced',
                    'blender/home',
                    'blender/results',
                ],
                'backendId' => 'Blender',
            ],

            // Blender2:
            'vufind_blended2_search' => [
                'actionIds' => [
                    'blender2/advanced',
                    'blender2/home',
                    'blender2/results',
                ],
                'backendId' => 'Blender2',
            ],

            // BrowZine:
            'vufind_browzine_search' => [
                'actionIds' => [
                    'browzine/home',
                    'browzine/search',
                ],
                'backendId' => 'BrowZine',
            ],

            // Combined search:
            'vufind_combined_search' => [
                'actionIds' => [
                    'combined/home',
                    'combined/result',
                    'combined/results',
                    'combined/searchbox',
                ],
                'searchClassId' => 'Combined',
            ],

            // Course reserves (two backends!):
            'vufind_course_reserves_search' => [
                'actionIds' => [
                    'search/reservesfacetlist',
                    'search/reservessearch',
                ],
                'backendId' => 'SolrReserves',
            ],
            'vufind_course_reserves_results' => [
                'actionIds' => [
                    'search/reservesresults',
                ],
                'backendId' => 'Solr', // Reserves results are Solr records
            ],

            // EDS:
            'vufind_eds_record' => [
                'actionIds' => [
                    'edsrecord',
                    [
                        'type' => 'prefix',
                        'prefix' => 'edsrecord/',
                    ],
                ],
                'accessPermission' => 'access.EDSModule',
                'backendId' => 'EDS',
                'fallbackDefaultTab' => 'Description',
            ],
            'vufind_eds_search' => [
                'actionIds' => [
                    'eds/advanced',
                    'eds/home',
                    'eds/search',
                ],
                'accessPermission' => 'access.EDSModule',
                'backendId' => 'EDS',
            ],

            // EIT:
            'vufind_eit_record' => [
                'actionIds' => [
                    'eitrecord',
                    [
                        'type' => 'prefix',
                        'prefix' => 'eitrecord/',
                    ],
                ],
                'accessPermission' => 'access.EITModule',
                'backendId' => 'EIT',
                'fallbackDefaultTab' => 'Description',
            ],
            'vufind_eit_search' => [
                'actionIds' => [
                    'eit/advanced',
                    'eit/home',
                    'eit/search',
                ],
                'accessPermission' => 'access.EITModule',
                'backendId' => 'EIT',
            ],

            // EPF:
            'vufind_epf_record' => [
                'actionIds' => [
                    'epfrecord',
                    [
                        'type' => 'prefix',
                        'prefix' => 'epfrecord/',
                    ],
                ],
                'accessPermission' => 'access.EPFModule',
                'backendId' => 'EPF',
            ],
            'vufind_epf_search' => [
                'actionIds' => [
                    'epf/home',
                    'epf/search',
                ],
                'accessPermission' => 'access.EPFModule',
                'backendId' => 'EPF',
            ],

            // LibGuides:
            'vufind_libguides_search' => [
                'actionIds' => [
                    'libguides/home',
                    'libguides/results',
                ],
                'backendId' => 'LibGuides',
            ],

            // LibGuides A-Z:
            'vufind_libguides_az_search' => [
                'actionIds' => [
                    'libguidesaz/home',
                    'libguidesaz/results',
                ],
                'backendId' => 'LibGuidesAZ',
            ],

            // Pazpar2 (only search -- no record view!):
            'vufind_pazpar2_search' => [
                'actionIds' => [
                    'pazpar2/home',
                    'pazpar2/search',
                ],
                'backendId' => 'Pazpar2',
            ],

            // Primo:
            'vufind_primo_record' => [
                'actionIds' => [
                    'primorecord',
                    [
                        'type' => 'prefix',
                        'prefix' => 'primorecord/',
                    ],
                ],
                'accessPermission' => 'access.PrimoModule',
                'backendId' => 'Primo',
                'fallbackDefaultTab' => 'Description',
            ],
            'vufind_primo_search' => [
                'actionIds' => [
                    'primo/advanced',
                    'primo/citedby',
                    'primo/cites',
                    'primo/home',
                    'primo/search',
                ],
                'accessPermission' => 'access.PrimoModule',
                'backendId' => 'Primo',
            ],

            // ProquestFSG:
            'vufind_proquestfsg_record' => [
                'actionIds' => [
                    'proquestfsgrecord',
                    [
                        'type' => 'prefix',
                        'prefix' => 'proquestfsgrecord/',
                    ],
                ],
                'accessPermission' => 'access.ProQuestFSGModule',
                'backendId' => 'ProQuestFSG',
                'checkEnabled' => true,
            ],
            'vufind_proquestfsg_search' => [
                'actionIds' => [
                    'proquestfsg/advanced',
                    'proquestfsg/home',
                    'proquestfsg/results',
                ],
                'accessPermission' => 'access.ProQuestFSGModule',
                'backendId' => 'ProQuestFSG',
                'checkEnabled' => true,
            ],

            // Record, Collection (Default backend):
            'vufind_record' => [
                'actionIds' => [
                    'collection',
                    [
                        'type' => 'prefix',
                        'prefix' => 'collection/',
                    ],
                    'missingrecord',
                    'missingrecord/home',
                    'record',
                    [
                        'type' => 'prefix',
                        'prefix' => 'record/',
                    ],
                ],
                'backendId' => 'Solr',
                'fallbackDefaultTab' => '',
            ],

            // Records:
            'vufind_records_list' => [
                'actionIds' => [
                    'records/home',
                ],
                'searchClassId' => 'MixedList',
            ],

            // Search (Default backend) including collection facets:
            'vufind_default_search' => [
                'actionIds' => [
                    'search/advanced',
                    'search/facetlist',
                    'search/home',
                    'search/newitem',
                    'search/newitemresults',
                    'search/results',
                    'search/versions',
                ],
                'backendId' => 'Solr',
            ],
            'vufind_default_search_collectionfacets' => [
                'actionIds' => [
                    'search/collectionfacetlist',
                ],
                'backendId' => 'SolrCollection',
            ],

            // Search2:
            'vufind_search2_record' => [
                'actionIds' => [
                    'search2collection',
                    [
                        'type' => 'prefix',
                        'prefix' => 'search2collection/',
                    ],
                    'search2record',
                    [
                        'type' => 'prefix',
                        'prefix' => 'search2record/',
                    ],
                ],
                'backendId' => 'Search2',
                'fallbackDefaultTab' => 'Description',
            ],
            'vufind_search2_search' => [
                'actionIds' => [
                    'search2/advanced',
                    'search2/facetlist',
                    'search2/home',
                    'search2/results',
                    'search2/versions',
                ],
                'backendId' => 'Search2',
            ],

            // Shibboleth logout notification:
            'vufind_shibboleth_logout_notification' => [
                'actionIds' => [
                    'shibbolethlogoutnotification/get',
                    'shibbolethlogoutnotification/post',
                ],
                'accessPermission' => 'access.api.ShibbolethLogoutNotification',
                'accessDeniedBehavior' => 'exception',
            ],

            // Summon:
            'vufind_summon_record' => [
                'actionIds' => [
                    'summonrecord',
                    [
                        'type' => 'prefix',
                        'prefix' => 'summonrecord/',
                    ],
                ],
                'backendId' => 'Summon',
                'fallbackDefaultTab' => 'Description',
                'poweredBy' => 'Powered by Summon™ from Serials Solutions, a division of ProQuest.',
            ],
            'vufind_summon_search' => [
                'actionIds' => [
                    'summon/advanced',
                    'summon/facetlist',
                    'summon/home',
                    'summon/search',
                    'summon/results',
                ],
                'backendId' => 'Summon',
                'poweredBy' => 'Powered by Summon™ from Serials Solutions, a division of ProQuest.',
            ],

            // Tags:
            'vufind_tags_search' => [
                'actionIds' => [
                    'tag/home',
                ],
                'searchClassId' => 'Tags',
            ],

            // Web:
            'vufind_web_search' => [
                'actionIds' => [
                    'web/home',
                    'web/facetlist',
                    'web/results',
                ],
                'backendId' => 'SolrWeb',
            ],

            // WorldCat2 and legacy WorldCat actions:
            'vufind_worldcat2_record' => [
                'actionIds' => [
                    // Legacy WorldCat actions:
                    'worldcatrecord',
                    [
                        'type' => 'prefix',
                        'prefix' => 'worldcatrecord/',
                    ],
                    // Current WorldCat2 actions:
                    'worldcat2record',
                    [
                        'type' => 'prefix',
                        'prefix' => 'worldcat2record/',
                    ],
                ],
                'backendId' => 'WorldCat2',
            ],
            'vufind_worldcat2_search' => [
                'actionIds' => [
                    // Legacy WorldCat actions:
                    'worldcat/advanced',
                    'worldcat/home',
                    'worldcat/search',
                    // Current WorldCat2 actions:
                    'worldcat2/advanced',
                    'worldcat2/home',
                    'worldcat2/search',
                ],
                'backendId' => 'WorldCat2',
            ],
        ],

        // Redirects from legacy actions to current ones (key is action id in all lowercase, value is route name to
        // redirect to):
        'action_redirects' => [
            'myresearch/account' => 'account-createaccount',
            'myresearch/changeemail' => 'account-changeemail',
            'myresearch/changepassword' => 'account-changepassword',
            'myresearch/checkedout' => 'checkouts-list',
            'myresearch/completelogin' => 'account-completelogin',
            'myresearch/delete' => 'lists-deleteitems',
            'myresearch/deleteaccount' => 'account-deleteaccount',
            'myresearch/deletelist' => 'lists-deletelist',
            'myresearch/deletelogintoken' => 'account-deletelogintoken',
            'myresearch/deleteuserlogintokens' => 'account-deleteuserlogintokens',
            'myresearch/edit' => 'lists-edititem',
            'myresearch/editlist' => 'lists-editlist',
            'myresearch/emailnotverified' => 'account-emailnotverified',
            'myresearch/favorites' => 'lists-allitems',
            'myresearch/fines' => 'fines-list',
            'myresearch/historicloans' => 'checkouts-history',
            'myresearch/holds' => 'holds-list',
            'myresearch/home' => 'account-home',
            'myresearch/illrequests' => 'illrequests-list',
            'myresearch/login' => 'account-login',
            'myresearch/logout' => 'account-logout',
            'myresearch/mylist' => 'userList',
            'myresearch/newpassword' => 'account-newpassword',
            'myresearch/profile' => 'account-profile',
            'myresearch/recover' => 'account-recover',
            'myresearch/resetpassword' => 'account-resetpassword',
            'myresearch/savesearch' => 'searchhistory-savesearch',
            'myresearch/schedulesearch' => 'searchhistory-schedulesearch',
            'myresearch/storageretrievalrequests' => 'storageretrievalrequests-list',
            'myresearch/unsubscribe' => 'searchhistory-unsubscribesearch',
            'myresearch/usercontent' => 'account-usercontent',
            'myresearch/userlogin' => 'account-userlogin',
            'myresearch/verify' => 'account-verify',
            'myresearch/verifyemail' => 'account-verifyemail',
            'myresearch/verifyotp' => 'account-verifyotp',
            'myresearch/verifyrecoveryotp' => 'account-verifyrecoveryotp',
            'overdrive/mycontent' => 'overdrive-content',
            'search/history' => 'searchhistory-list',
        ],

        // This section contains service manager configurations for all VuFind
        // pluggable components:
        'plugin_managers' => [
            'action' => [
                /* see VuFind\Action\PluginManager for details */
                'abstract_factories' => [
                    \VuFind\ServiceManager\Factory\AbstractAutowiringFactory::class,
                ],
                'initializers' => [
                    \VuFind\Action\ActionInitializer::class,
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // We do not want to create shared instances of actions; build a new one every time!
                'shared_by_default' => false,
            ],
            'actionhelper' => [
                /* see VuFind\ActionHelper\PluginManager for details */
                'abstract_factories' => [
                    \VuFind\ServiceManager\Factory\AbstractAutowiringFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'ajaxhandler' => [
                /* see VuFind\AjaxHandler\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'auth' => [
                /* see VuFind\Auth\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Auth\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'autocomplete' => [
                /* see VuFind\Autocomplete\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Autocomplete\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'captcha' => [
                /* see VuFind\Captcha\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'channelprovider' => [
                /* see VuFind\ChannelProvider\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ChannelProvider\RouterInitializer::class,
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'condition_handler' => [
                /* see VuFind\Condition\Handlers\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\Factory\AbstractAutowiringFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'config_handler' => [
                /* see VuFind\Config\Handler\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'content' => [
                /* see VuFind\Content\PluginManager for defaults */
                'abstract_factories' => [
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'content_authornotes' => [
                /* see VuFind\Content\AuthorNotes\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'content_covers' => [
                /* see VuFind\Content\Covers\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'content_excerpts' => [
                /* see VuFind\Content\Excerpts\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'content_reviews' => [
                /* see VuFind\Content\Reviews\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'content_summaries' => [
                /* see VuFind\Content\Summaries\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'content_toc' => [
                /* see VuFind\Content\TOC\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'contentblock' => [
                /* see VuFind\ContentBlock\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'cover_layer' => [
                /* see VuFind\Cover\Layer\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'db_entity' => [
                /* see VuFind\Db\Entity\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // We do not want to create shared instances of database entities; build a new one every time!
                'shared_by_default' => false,
            ],
            'db_service' => [
                /* see VuFind\Db\Service\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'form_handler' => [
                /* see VuFind\Form\Handler\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Form\Handler\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'hierarchy_driver' => [
                /* see VuFind\Hierarchy\Driver\PluginManager for defaults */
                'abstract_factories' => [
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'hierarchy_treedataformatter' => [
                /* see VuFind\Hierarchy\TreeDataFormatter\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'hierarchy_treedatasource' => [
                /* see VuFind\Hierarchy\TreeDataSource\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'hierarchy_treerenderer' => [
                /* see VuFind\Hierarchy\TreeRenderer\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'identifierlinker' => [
                /* see VuFind\IdentifierLinker\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'ils_driver' => [
                /* See VuFind\ILS\Driver\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ILS\Driver\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'metadatavocabulary' => [
                /* See VuFind\MetadataVocabulary\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\MetadataVocabulary\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'onlinepayment_handler' => [
                /* see VuFind\OnlinePayment\Handler\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'recommend' => [
                /* See VuFind\Recommend\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Recommend\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // These objects are not meant to be shared -- every time we retrieve one, we are building a brand new
                // object.
                'shared_by_default' => false,
            ],
            'record_fallbackloader' => [
                /* See VuFind\Record\FallbackLoader\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'recorddataformatter_specs' => [
                /* see VuFind\RecordDataFormatter\Specs\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'recorddriver' => [
                /* See VuFind\RecordDriver\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\RecordDriver\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\RecordDriver\HierarchyDriverManagerInitializer::class,
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // We do not want to create shared instances of record drivers; build a new one every time!
                'shared_by_default' => false,
            ],
            'recordtab' => [
                /* See VuFind\RecordTab\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\RecordTab\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'related' => [
                /* See VuFind\Related\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Related\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // We do not want to create shared instances of related record drivers; build a new one every time!
                'shared_by_default' => false,
            ],
            'resolver_driver' => [
                /* See VuFind\Resolver\Driver\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Resolver\Driver\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'role_permissionprovider' => [
                /* See VuFind\Role\PermissionProvider\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'search_backend' => [
                /* See VuFind\Search\BackendRegistry for defaults */
                'abstract_factories' => [
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'search_explanation' => [
                /* See VuFind\Search\Explanation\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'search_facetcache' => [
                /* See VuFind\Search\FacetCache\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'search_options' => [
                /* See VuFind\Search\Options\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Search\Options\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'search_params' => [
                /* See VuFind\Search\Params\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Search\Params\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // These objects are not meant to be shared -- every time we retrieve one, we are building a brand new
                // object.
                'shared_by_default' => false,
            ],
            'search_results' => [
                /* See VuFind\Search\Results\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Search\Results\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // These objects are not meant to be shared -- every time we retrieve one, we are building a brand new
                // object.
                'shared_by_default' => false,
            ],
            'section_plugin' => [
                /* See VuFind\Section\Plugin\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                // These objects are not meant to be shared -- every time we retrieve one, we are building a brand new
                // object.
                'shared_by_default' => false,
            ],
            'session' => [
                /* see VuFind\Session\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Session\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'sitemap' => [
                /* see VuFind\Sitemap\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\Sitemap\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
            'urlshortener' => [
                /* see VuFind\UrlShortener\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
        ],
    ],
    // Whoops configuration:
    'whoops' => [
        'ignored_exceptions' => [
            'VuFind\Exception\RecordMissing',
        ],
    ],
    // Authorization configuration:
    'lmc_rbac' => [
        'identity_provider' => 'VuFind\Auth\Manager',
        'guest_role' => 'guest',
        'role_provider' => [
            'VuFind\Role\DynamicRoleProvider' => [
                'map_legacy_settings' => true,
            ],
        ],
        'vufind_permission_provider_manager' => [ /* see VuFind\Role\PermissionProvider\PluginManager for defaults */ ],
        'assertion_manager' => [
            'factories' => [
                'VuFind\Role\Assertion\HasVerifiedEmailAssertion' => 'Laminas\ServiceManager\Factory\InvokableFactory',
            ],
            'aliases' => [
                'VerifiedEmail' => 'VuFind\Role\Assertion\HasVerifiedEmailAssertion',
            ],
        ],
    ],
];

// Define record view routes -- route name => controller
$recordRoutes = [
    'record' => 'Record',
    'collection' => 'Collection',
    'edsrecord' => 'EdsRecord',
    'eitrecord' => 'EITRecord',
    'epfrecord' => 'EPFRecord',
    'missingrecord' => 'MissingRecord',
    'primorecord' => 'PrimoRecord',
    'proquestfsgrecord' => 'ProQuestFSGRecord',
    'solrauthrecord' => 'AuthorityRecord',
    'summonrecord' => 'SummonRecord',
    'worldcatrecord' => 'WorldcatRecord',
    'worldcat2record' => 'Worldcat2Record',
    'search2record' => 'Search2Record',
    'search2collection' => 'Search2Collection',
    // For backward compatibility with pre-9.0 versions:
    'legacy-solrauthrecord' => 'Authority',
];

// Define non tab record actions
$nonTabRecordActions = [
    'AddTag',
    'AjaxTab',
    'Cite',
    'DeleteTag',
    'Email',
    'Epub',
    'Explain',
    'Export',
    'GetThis',
    'Hold',
    'Home',
    'ILLRequest',
    'LinkedText',
    'PDF',
    'Permalink',
    'Rating',
    'RDF',
    'Save',
    'SMS',
    'StorageRetrievalRequest',
];

// Define dynamic routes -- controller => [route name => action]
$dynamicRoutes = [
    'Feedback' => ['feedback-form' => 'Form/[:id]'],
    'LibraryCards' => ['editLibraryCard' => 'editCard/[:id]'],
    'Lists' => [
        'userList' => 'List/[:id]',
        'editList' => 'EditList/[:id]',
    ],
    'MyResearch' => [
        'userListLegacy' => 'MyList/[:id]',
        'editListLegacy' => 'EditList/[:id]',
    ],
];

// Define static routes -- Controller/Action strings
$staticRoutes = [
    'Account/CreateAccount',
    'Account/ChangeEmail',
    'Account/ChangePassword',
    'Account/CompleteLogin',
    'Account/DeleteAccount',
    'Account/DeleteLoginToken',
    'Account/DeleteUserLoginTokens',
    'Account/EmailNotVerified',
    'Account/Home',
    'Account/Login',
    'Account/Logout',
    'Account/NewPassword',
    'Account/Profile',
    'Account/Recover',
    'Account/ResetPassword',
    'Account/UserContent',
    'Account/UserLogin',
    'Account/Verify',
    'Account/VerifyEmail',
    'Account/VerifyOtp',
    'Account/VerifyRecoveryOtp',
    'Ajax/OnlinePaymentNotify',
    'Alphabrowse/Home',
    'Author/FacetList',
    'Author/Home',
    'Author/Search',
    'Authority/FacetList',
    'Authority/Home',
    'Authority/Search',
    'Blender/Advanced',
    'Blender/Home',
    'Blender/Results',
    'Blender2/Advanced',
    'Blender2/Home',
    'Blender2/Results',
    'Browse/Author',
    'Browse/Dewey',
    'Browse/Era',
    'Browse/Genre',
    'Browse/Home',
    'Browse/LCC',
    'Browse/Region',
    'Browse/Tag',
    'Browse/Topic',
    'BrowZine/Home',
    'BrowZine/Search',
    'Cart/Cite',
    'Cart/doExport',
    'Cart/Email',
    'Cart/Export',
    'Cart/Home',
    'Cart/MyResearchBulk',
    'Cart/Processor',
    'Cart/Save',
    'Cart/SearchResultsBulk',
    'Channels/Home',
    'Channels/Record',
    'Channels/Search',
    'Checkouts/History',
    'Checkouts/List',
    'Checkouts/PurgeHistory',
    'Comments/DeleteComments',
    'Comments/UserList',
    'Collections/ByTitle',
    'Collections/Home',
    'Combined/Home',
    'Combined/Results',
    'Combined/SearchBox',
    'Confirm/Confirm',
    'Cover/Show',
    'Cover/Unavailable',
    'DeveloperSettings/DeleteApiKey',
    'DeveloperSettings/DisplaySettings',
    'DeveloperSettings/GenerateApiKey',
    'EDS/Advanced',
    'EDS/Home',
    'EDS/Search',
    'EIT/Advanced',
    'EIT/Home',
    'EIT/Search',
    'EPF/Home',
    'EPF/Search',
    'Error/PermissionDenied',
    'Error/Unavailable',
    'Feedback/Email',
    'Feedback/Home',
    'Fines/List',
    'Fines/Pay',
    'Fines/Receipt',
    'Help/Home',
    'Holds/Edit',
    'Holds/List',
    'IllRequests/List',
    'Install/Done',
    'Install/FixBasicConfig',
    'Install/FixCache',
    'Install/FixDatabase',
    'Install/FixDependencies',
    'Install/FixILS',
    'Install/FixSecurity',
    'Install/FixSolr',
    'Install/FixSSLCerts',
    'Install/Home',
    'Install/PerformSecurityFix',
    'Install/ShowSQL',
    'LibGuides/Home',
    'LibGuides/Results',
    'LibGuidesAZ/Home',
    'LibGuidesAZ/Results',
    'LibraryCards/Home',
    'LibraryCards/SelectCard',
    'LibraryCards/ConnectCard',
    'LibraryCards/ConnectCardLogin',
    'LibraryCards/DeleteCard',
    'LibraryCards/VerifyOtp',
    'Lists/DeleteItems',
    'Lists/DeleteList',
    'Lists/EditItem',
    'Lists/AllItems',
    'MyResearch/Account',
    'MyResearch/ChangeEmail',
    'MyResearch/ChangePassword',
    'MyResearch/CheckedOut',
    'MyResearch/CompleteLogin',
    'MyResearch/Delete',
    'MyResearch/DeleteAccount',
    'MyResearch/DeleteList',
    'MyResearch/DeleteLoginToken',
    'MyResearch/DeleteUserLoginTokens',
    'MyResearch/Edit',
    'MyResearch/Email',
    'MyResearch/EmailNotVerified',
    'MyResearch/Favorites',
    'MyResearch/Fines',
    'MyResearch/HistoricLoans',
    'MyResearch/Holds',
    'MyResearch/Home',
    'MyResearch/ILLRequests',
    'MyResearch/Logout',
    'MyResearch/NewPassword',
    'MyResearch/Profile',
    'MyResearch/Recover',
    'MyResearch/ResetPassword',
    'MyResearch/SaveSearch',
    'MyResearch/ScheduleSearch',
    'MyResearch/StorageRetrievalRequests',
    'MyResearch/Unsubscribe',
    'MyResearch/UserContent',
    'MyResearch/UserLogin',
    'MyResearch/Verify',
    'MyResearch/VerifyEmail',
    'MyResearch/VerifyOtp',
    'MyResearch/VerifyRecoveryOtp',
    'OAI/Server',
    'Overdrive/Content',
    'Overdrive/GetStatus',
    'Overdrive/Hold',
    'Overdrive/MyContent',
    'Pazpar2/Home',
    'Pazpar2/Search',
    'Primo/Advanced',
    'Primo/CitedBy',
    'Primo/Cites',
    'Primo/Home',
    'Primo/Search',
    'ProQuestFSG/Advanced',
    'ProQuestFSG/Home',
    'ProQuestFSG/Results',
    'QRCode/Show',
    'QRCode/Unavailable',
    'Records/Home',
    'Ratings/DeleteRatings',
    'Ratings/UserList',
    'Relais/Login',
    'Relais/Request',
    'Search/Advanced',
    'Search/CollectionFacetList',
    'Search/EditMemory',
    'Search/Email',
    'Search/FacetList',
    'Search/History',
    'Search/Home',
    'Search/NewItem',
    'Search/NewItemFacetList',
    'Search/OpenSearch',
    'Search/Reserves',
    'Search/ReservesFacetList',
    'Search/Results',
    'Search/Suggest',
    'Search/Versions',
    'Search2/Advanced',
    'Search2/FacetList',
    'Search2/Home',
    'Search2/Results',
    'Search2/Versions',
    'SearchHistory/List',
    'SearchHistory/SaveSearch',
    'SearchHistory/ScheduleSearch',
    'SearchHistory/UnsubscribeSearch',
    'SimulatedSSO/Login',
    'SiteMap/Home',
    'StorageRetrievalRequests/List',
    'Summon/Advanced',
    'Summon/FacetList',
    'Summon/Home',
    'Summon/Search',
    'Tag/DeleteTags',
    'Tag/Home',
    'Tag/UserList',
    'Turnstile/Challenge',
    'Turnstile/Verify',
    'Upgrade/ConfirmDeprecatedColumns',
    'Upgrade/FixAnonymousTags',
    'Upgrade/FixDuplicateTags',
    'Upgrade/FixConfig',
    'Upgrade/FixDatabase',
    'Upgrade/FixMetadata',
    'Upgrade/GetDBCredentials',
    'Upgrade/GetDbEncodingPreference',
    'Upgrade/GetSourceDir',
    'Upgrade/GetSourceVersion',
    'Upgrade/Home',
    'Upgrade/Reset',
    'Upgrade/ShowSQL',
    'Upgrade/CriticalFixBlowfish',
    'Upgrade/CriticalFixInsecureDatabase',
    'Web/Home',
    'Web/FacetList',
    'Web/Results',
    'Worldcat/Advanced',
    'Worldcat/Home',
    'Worldcat/Search',
    'Worldcat2/Advanced',
    'Worldcat2/Home',
    'Worldcat2/Search',
    'Zotero/AuthCallback',
    'Zotero/Export',
];

$routeGenerator = new \VuFind\Route\RouteGenerator();
$routeGenerator->addNonTabRecordActions($config, $nonTabRecordActions);
$routeGenerator->addRecordRoutes($config, $recordRoutes);
$routeGenerator->addDynamicRoutes($config, $dynamicRoutes);
$routeGenerator->addStaticRoutes($config, $staticRoutes);

// Add the home route last
$config['router']['routes']['home'] = [
    'type' => 'Laminas\Router\Http\Literal',
    'options' => [
        'route'    => '/',
        'defaults' => [
            'controller' => 'index',
            'action'     => 'Home',
        ],
    ],
];

return $config;
