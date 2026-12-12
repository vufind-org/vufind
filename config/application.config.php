<?php

require __DIR__ . '/constants.config.php';

// Set up modules:
$modules = [
    'Laminas\Cache',
    'Laminas\Cache\Storage\Adapter\BlackHole',
    'Laminas\Cache\Storage\Adapter\Filesystem',
    'Laminas\Cache\Storage\Adapter\Memcached',
    'Laminas\Cache\Storage\Adapter\Memory',
    'Laminas\Router',
    'Lmc\Rbac',
    'Laminas\I18n',
    'VuFindTheme',
    'VuFindSearch',
    'VuFind',
    'VuFindAdmin',
    'VuFindApi',
];
if (PHP_SAPI === 'cli' && APPLICATION_ENV !== 'testing') {
    $modules[] = 'VuFindConsole';
}
if (APPLICATION_ENV === 'development' || APPLICATION_ENV === 'testing') {
    if (!isset($_SERVER['HTTP_X_VUFIND_DISABLE_WHOOPS'])) {
        $modules[] = 'WhoopsErrorHandler';
    }
    $modules[] = 'VuFindDevTools';
}
$localModules = $_SERVER['VUFIND_LOCAL_MODULES']
    ?? $_ENV['VUFIND_LOCAL_MODULES']
    ?? getenv('VUFIND_LOCAL_MODULES');
if ($localModules) {
    $localModules = array_map('trim', explode(',', $localModules));
    foreach ($localModules as $current) {
        if (!empty($current)) {
            $modules[] = $current;
        }
    }
}

// Set up cache directory (be sure to keep separate cache for CLI vs. web and
// to account for potentially variant environment settings):
$baseDir = $_SERVER['VUFIND_LOCAL_DIR']
    ?? $_ENV['VUFIND_LOCAL_DIR']
    ?? getenv('VUFIND_LOCAL_DIR')
    ?: APPLICATION_PATH . '/data';
$cacheDir = $_SERVER['VUFIND_CACHE_DIR']
    ?? $_ENV['VUFIND_CACHE_DIR']
    ?? getenv('VUFIND_CACHE_DIR')
    ?: $baseDir . '/cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir);
}
if (PHP_SAPI === 'cli') {
    $cacheDir .= '/cli';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir);
    }
    $cacheDir .= '/configs';
} else {
    $cacheDir .= '/configs';
}
if (!is_dir($cacheDir)) {
    mkdir($cacheDir);
}
$cacheHash = md5(
    APPLICATION_ENV
    . (defined('VUFIND_LOCAL_DIR') ? VUFIND_LOCAL_DIR : '')
    . implode(',', $modules)
);
$cacheDir .= '/' . $cacheHash;
if (!is_dir($cacheDir)) {
    mkdir($cacheDir);
}

// Enable caching unless in CLI mode, dev mode or running tests:
$useCache = PHP_SAPI !== 'cli' && APPLICATION_ENV !== 'development' && APPLICATION_ENV !== 'testing';

// Build configuration:
return [
    'modules' => array_unique($modules),
    'module_listener_options' => [
        'config_glob_paths'    => [
            APPLICATION_PATH . '/config/autoload/{,*.}{global,local}.php',
        ],
        'config_cache_enabled' => $useCache,
        'module_map_cache_enabled' => $useCache,
        'check_dependencies' => APPLICATION_ENV === 'development',
        'cache_dir'            => $cacheDir,
        'module_paths' => [
            APPLICATION_PATH . '/module',
            APPLICATION_PATH . '/vendor',
        ],
        'use_laminas_loader' => false,
    ],
    'service_manager' => [
        'use_defaults' => true,
        'factories'    => [
        ],
    ],
    'listeners' => [
        \VuFind\Action\ActionDispatchListener::class,
    ],
];
