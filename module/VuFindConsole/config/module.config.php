<?php

namespace VuFindConsole\Module\Configuration;

$config = [
    'service_manager' => [
        'factories' => [
            'VuFind\Sitemap\Generator' => 'VuFind\Sitemap\GeneratorFactory',
            'VuFindConsole\Command\PluginManager' => 'VuFind\ServiceManager\AbstractPluginManagerFactory',
        ],
    ],
    'view_manager' => [
        // CLI tools are admin-oriented, so we should always output full errors:
        'display_exceptions' => true,
    ],
    'vufind' => [
        'plugin_managers' => [
            // Configuration for VuFindConsole\Command\PluginManager
            'command' => [
                'abstract_factories' => [
                    \VuFind\ServiceManager\AbstractPluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
                'aliases' => [
                    'compile/theme' => \VuFindConsole\Command\Compile\ThemeCommand::class,
                    'generate/composerpackagetemplate' => \VuFindConsole\Command\Generate\ComposerPackageTemplateCommand::class,
                    'generate/dynamicroute' => \VuFindConsole\Command\Generate\DynamicRouteCommand::class,
                    'generate/extendclass' => \VuFindConsole\Command\Generate\ExtendClassCommand::class,
                    'generate/extendservice' => \VuFindConsole\Command\Generate\ExtendServiceCommand::class,
                    'generate/nontabrecordaction' => \VuFindConsole\Command\Generate\NonTabRecordActionCommand::class,
                    'generate/plugin' => \VuFindConsole\Command\Generate\PluginCommand::class,
                    'generate/recordroute' => \VuFindConsole\Command\Generate\RecordRouteCommand::class,
                    'generate/staticroute' => \VuFindConsole\Command\Generate\StaticRouteCommand::class,
                    'generate/theme' => \VuFindConsole\Command\Generate\ThemeCommand::class,
                    'generate/thememixin' => \VuFindConsole\Command\Generate\ThemeMixinCommand::class,
                    'harvest/harvest_oai' => \VuFindConsole\Command\Harvest\HarvestOaiCommand::class,
                    'harvest/merge-marc' => \VuFindConsole\Command\Harvest\MergeMarcCommand::class,
                    'import/import-csv' => \VuFindConsole\Command\Import\ImportCsvCommand::class,
                    'import/import-xsl' => \VuFindConsole\Command\Import\ImportXslCommand::class,
                    'import/webcrawl' => \VuFindConsole\Command\Import\WebCrawlCommand::class,
                    'install/database' => \VuFindConsole\Command\Install\DatabaseCommand::class,
                    'install/install' => \VuFindConsole\Command\Install\InstallCommand::class,
                    'language/addusingtemplate' => \VuFindConsole\Command\Language\AddUsingTemplateCommand::class,
                    'language/copystring' => \VuFindConsole\Command\Language\CopyStringCommand::class,
                    'language/delete' => \VuFindConsole\Command\Language\DeleteCommand::class,
                    'language/importlokalise' => \VuFindConsole\Command\Language\ImportLokaliseCommand::class,
                    'language/normalize' => \VuFindConsole\Command\Language\NormalizeCommand::class,
                    'menu/menu' => \VuFindConsole\Command\Menu\MenuCommand::class,
                    'onlinepayment/monitor' => \VuFindConsole\Command\OnlinePayment\MonitorCommand::class,
                    'scheduledsearch/notify' => \VuFindConsole\Command\ScheduledSearch\NotifyCommand::class,
                    'upgrade/config' => \VuFindConsole\Command\Upgrade\ConfigCommand::class,
                    'upgrade/database' => \VuFindConsole\Command\Upgrade\DatabaseCommand::class,
                    'util/browscap' => \VuFindConsole\Command\Util\BrowscapCommand::class,
                    'util/check_config' => \VuFindConsole\Command\Util\CheckConfigCommand::class,
                    'util/cleanuprecordcache' => \VuFindConsole\Command\Util\CleanUpRecordCacheCommand::class,
                    'util/cleanup_record_cache' => \VuFindConsole\Command\Util\CleanUpRecordCacheCommand::class,
                    'util/commit' => \VuFindConsole\Command\Util\CommitCommand::class,
                    'util/createHierarchyTrees' => \VuFindConsole\Command\Util\CreateHierarchyTreesCommand::class,
                    'util/dedupe' => \VuFindConsole\Command\Util\DedupeCommand::class,
                    'util/deletes' => \VuFindConsole\Command\Util\DeletesCommand::class,
                    'util/download' => \VuFindConsole\Command\Util\DownloadCommand::class,
                    'util/expire_access_tokens' => \VuFindConsole\Command\Util\ExpireAccessTokensCommand::class,
                    'util/expire_audit_events' => \VuFindConsole\Command\Util\ExpireAuditEventsCommand::class,
                    'util/expire_auth_hashes' => \VuFindConsole\Command\Util\ExpireAuthHashesCommand::class,
                    'util/expire_external_sessions' => \VuFindConsole\Command\Util\ExpireExternalSessionsCommand::class,
                    'util/expire_login_tokens' => \VuFindConsole\Command\Util\ExpireLoginTokensCommand::class,
                    'util/expire_resumption_tokens' => \VuFindConsole\Command\Util\ExpireOaiResumptionCommand::class,
                    'util/expire_searches' => \VuFindConsole\Command\Util\ExpireSearchesCommand::class,
                    'util/expire_sessions' => \VuFindConsole\Command\Util\ExpireSessionsCommand::class,
                    'util/index_reserves' => \VuFindConsole\Command\Util\IndexReservesCommand::class,
                    'util/lint_marc' => \VuFindConsole\Command\Util\LintMarcCommand::class,
                    'util/optimize' => \VuFindConsole\Command\Util\OptimizeCommand::class,
                    'util/purge_cached_record' => \VuFindConsole\Command\Util\PurgeCachedRecordCommand::class,
                    'util/sitemap' => \VuFindConsole\Command\Util\SitemapCommand::class,
                    'util/suppressed' => \VuFindConsole\Command\Util\SuppressedCommand::class,
                    'util/switch_db_hash' => \VuFindConsole\Command\Util\SwitchDbHashCommand::class,
                    'util/update_resource_metadata' => \VuFindConsole\Command\Util\UpdateResourceMetadataCommand::class,
                ],
            ],
        ],
    ],
];

return $config;
