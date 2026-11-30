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
            'command' => [
                /* see VuFindConsole\Command\PluginManager for defaults */
                'abstract_factories' => [
                    \VuFindConsole\Command\PluginFactory::class,
                ],
                'initializers' => [
                    \VuFind\ServiceManager\ServiceInitializer::class,
                ],
            ],
        ],
    ],
];

return $config;
