<?php
return [
    'extends' => 'root',
    'css' => [
        /**
         * Entries in this section can either be specified as array or as string.
         * Array format is preferred.
         *
         * Available array options:
         * - file: the path to the file (either relative to the css directory of your
         *   theme, or a URL)
         * - load_after: Use this to explicitly load the file after the given other
         *   file. This may NOT be used together with a priority setting.
         * - priority: an optional priority (lower value means higher priority).
         *      Default convention for VuFind's own themes:
         *          - 1xx => vendor (third-party code)
         *          - 2xx => VuFind library (general-purpose code)
         *          - 3xx => VuFind scripts (highly VuFind-specific code)
         * - media: e.g. 'print'
         * - extras: array of additional attributes
         *
         * Strings are supported for legacy backwards compatibility reasons. examples:
         * - 'example.css' => same as ['file' => 'example.css']
         * - 'example.css:print' => same as
         *   ['file' => 'example.css', 'media' => 'print']
         */
        ['file' => 'compiled.css'],
        ['file' => 'print.css', 'media' => 'print'],
    ],
    'js' => [
        /**
         * Entries in this section can either be specified as array or as string.
         * Array format is preferred.
         *
         * Available array options:
         * - file: the path to the file
         * - load_after: Use this to explicitly load the file after the given other
         *   file. This may NOT be used together with a priority setting.
         * - priority: an optional priority (lower value means higher priority).
         *      Default convention for VuFind's own themes:
         *          - 1xx => vendor (third-party code)
         *          - 2xx => VuFind library (general-purpose code)
         *          - 3xx => VuFind scripts (highly VuFind-specific code)
         * - position: 'header' (default) or 'footer'
         * - disabled: if set to true in a child theme, the matching file will be
         *   removed if it was included by a parent theme.
         *
         * Entries with neither priority nor load_after will be loaded after all
         * other entries.
         *
         * Strings are supported for legacy backwards compatibility reasons. example:
         * - 'example.js' => same as ['file' => 'example.js']
         */
        ['file' => 'polyfills.js', 'priority' => 100],
        ['file' => 'vendor/jquery.min.js', 'priority' => 110],
        ['file' => 'vendor/js.cookie.min.js', 'priority' => 120],
        ['file' => 'vendor/popper.min.js', 'priority' => 130],
        ['file' => 'vendor/bootstrap.min.js', 'priority' => 140],
        ['file' => 'vendor/autocomplete.js', 'priority' => 220],
        ['file' => 'lib/ajax_request_queue.js', 'priority' => 230],
        ['file' => 'common.js', 'priority' => 310],
        ['file' => 'config.js', 'priority' => 320],
        ['file' => 'lightbox.js', 'priority' => 330],
        ['file' => 'cookie.js', 'priority' => 340],
        ['file' => 'searchbox_controls.js', 'priority' => 350],
        ['file' => 'truncate.js', 'priority' => 360],
        ['file' => 'trigger_print.js', 'priority' => 370],
        ['file' => 'observer_manager.js', 'priority' => 380],
        ['file' => 'openurl.js', 'priority' => 390],
        ['file' => 'list_item_selection.js', 'priority' => 400],
        ['file' => 'covers.js', 'priority' => 410],
        ['file' => 'validation.js', 'priority' => 420],
        ['file' => 'copy_to_clipboard.js', 'priority' => 430],
        ['file' => 'show_password.js', 'priority' => 440],
    ],
    /**
     * Configuration for a single or multiple favicons.
     *
     * Can be a single string that is a path to an .ico icon relative to the theme image folder.
     *
     * For multiple favicons the value must be an array of arrays of attributes
     * that will be rendered as link elements.
     *
     * Example:
     *  [
     *      [
     *          'href' => 'favicon-32x32.png',
     *          'rel' => 'icon',
     *          'type' => 'image/png',
     *          'sizes' => '32x32',
     *      ],
     *       [
     *          'href' => 'favicon-180x180.png',
     *          'rel' => 'apple-touch-icon',
     *          'type' => 'image/png',
     *          'sizes' => '180x180',
     *      ],
     *  ]
     */
    'favicon' => 'vufind-favicon.ico',
    'helpers' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\Factory\AbstractAutowiringFactory::class,
        ],
        'factories' => [
            'VuFind\View\Helper\Bootstrap5\BulkAction' => 'VuFind\View\Helper\Root\BulkActionFactory',
            'VuFind\View\Helper\Bootstrap5\Flashmessages' => 'VuFind\View\Helper\Root\FlashmessagesFactory',
            'VuFind\View\Helper\Bootstrap5\Highlight' => 'Laminas\ServiceManager\Factory\InvokableFactory',
            'VuFind\View\Helper\Bootstrap5\LayoutClass' => 'VuFind\View\Helper\Bootstrap5\LayoutClassFactory',
        ],
        'aliases' => [
            'bulkAction' => 'VuFind\View\Helper\Bootstrap5\BulkAction',
            'copyToClipboardButton' => 'VuFind\View\Helper\Bootstrap5\CopyToClipboardButton',
            'flashmessages' => 'VuFind\View\Helper\Bootstrap5\Flashmessages',
            'highlight' => 'VuFind\View\Helper\Bootstrap5\Highlight',
            'layoutClass' => 'VuFind\View\Helper\Bootstrap5\LayoutClass',
            'notices' => VuFind\View\Helper\Bootstrap5\Notices::class,
            'search' => 'VuFind\View\Helper\Bootstrap5\Search',
        ],
    ],
    'icons' => [
        'defaultSet' => 'FontAwesome',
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
            'FontAwesome' => [
                // Specifically Font Awesome 4.7
                'template' => 'font',
                'prefix' => 'fa fa-',
                // Right now, FontAwesome is bundled into compiled.css; when we no
                // longer globally rely on FA (by managing all icons through the
                // helper), we should change this to 'vendor/font-awesome.min.css'
                // so it only loads conditionally when icons are used.
                'src' => 'compiled.css',
            ],
            'Collapse' => [
                'template' => 'collapse',
            ],
            'SidebarCollapse' => [
                'template' => 'sidebar-collapse',
            ],
            // Unicode symbol characters. Icons are defined as hex code points.
            'Unicode' => [
                'template' => 'unicode',
            ],
            // Example of an image set:
            /*
            'Img' => [
                'template' => 'images',
                'src' => 'icons', // Points to a subdirectory under images; processed via imageLink.
            ],
            // With the above, you can point to e.g. images/icons/add.png by adding an alias below:
            // 'cart-add' => 'Img:add.png'
            */
        ],
        'aliases' => [
            /**
             * Icons can be assigned or overridden here
             *
             * Format: 'icon' => [set:]icon[:extra_classes]
             * Icons assigned without set will use the defaultSet.
             * In order to specify extra CSS classes, you must also specify a set.
             *
             * All of the items below have been specified with FontAwesome to allow
             * for a strong inheritance safety net but this is not required.
             */
            'barcode' => 'FontAwesome:barcode',
            'browzine-best' => 'FontAwesome:file-lines',
            'browzine-concern' => 'FontAwesome:exclamation',
            'browzine-delivery' => 'FontAwesome:paper-plane',
            'browzine-issue' => 'Alias:format-serial',
            'browzine-link-resolver' => 'FontAwesome:file',
            'browzine-pdf' => 'FontAwesome:file-pdf fa-regular',
            'browzine-retraction' => 'FontAwesome:exclamation',
            'browzine-view' => 'FontAwesome:file',
            'cart' => 'FontAwesome:suitcase',
            'cart-add' => 'FontAwesome:plus',
            'cart-empty' => 'FontAwesome:times',
            'cart-remove' => 'FontAwesome:minus-circle',
            'cite' => 'FontAwesome:asterisk',
            'cites' => 'Unicode:275D',
            'cited-by' => 'Unicode:275E',
            'clone' => 'FontAwesome:clone',
            'collapse' => 'Collapse:_', // uses the icons below
            'collapse-close' => 'FontAwesome:chevron-up',
            'collapse-open' => 'FontAwesome:chevron-down',
            'config' => 'FontAwesome:file-text',
            'content-delete' => 'FontAwesome:trash',
            'content-disabled' => 'FontAwesome:eye-slash',
            'content-edit' => 'FontAwesome:edit',
            'content-enabled' => 'FontAwesome:eye',
            'user-content' => 'FontAwesome:comment',
            'cover-replacement' => 'FontAwesome:question',
            'currency-eur' => 'FontAwesome:euro-sign',
            'currency-gbp' => 'FontAwesome:sterling-sign',
            'currency-inr' => 'FontAwesome:indian-rupee-sign',
            'currency-jpy' => 'FontAwesome:yen-sign',
            'currency-krw' => 'FontAwesome:won-sign',
            'currency-rmb' => 'FontAwesome:yen-sign',
            'currency-rub' => 'FontAwesome:ruble-sign',
            'currency-try' => 'FontAwesome:turkish-lira-sign',
            'currency-usd' => 'FontAwesome:dollar-sign',
            'currency-won' => 'FontAwesome:won-sign',
            'currency-yen' => 'FontAwesome:yen-sign',
            'dropdown-caret' => 'Alias:dropdown-open', // deprecated, use dropdown-open instead
            'dropdown-close' => 'FontAwesome:caret-up',
            'dropdown-open' => 'FontAwesome:caret-down',
            'explain' => 'FontAwesome:question-circle',
            'export' => 'FontAwesome:up-right-from-square',
            'external-link' => 'FontAwesome:link',
            'facet-applied' => 'FontAwesome:check',
            'facet-checked' => 'FontAwesome:check-square fa-regular',
            'facet-collapse' => 'FontAwesome:caret-down',
            'facet-exclude' => 'FontAwesome:times',
            'facet-expand' => 'FontAwesome:caret-right',
            'facet-noncollapsible' => 'FontAwesome:none',
            'facet-unchecked' => 'FontAwesome:square fa-regular',
            'feedback' => 'FontAwesome:envelope',
            'format-atlas' => 'FontAwesome:compass',
            'format-book' => 'FontAwesome:book',
            'format-braille' => 'FontAwesome:hand-point-up fa-regular',
            'format-cdrom' => 'FontAwesome:laptop',
            'format-chart' => 'FontAwesome:signal',
            'format-chipcartridge' => 'FontAwesome:laptop',
            'format-collage' => 'FontAwesome:image',
            'format-default' => 'FontAwesome:book',
            'format-disccartridge' => 'FontAwesome:laptop',
            'format-drawing' => 'FontAwesome:image',
            'format-ebook' => 'FontAwesome:file-lines fa-regular',
            'format-electronic' => 'FontAwesome:file-zipper fa-regular',
            'format-file' => 'FontAwesome:file fa-regular',
            'format-filmstrip' => 'FontAwesome:film',
            'format-flashcard' => 'FontAwesome:bolt',
            'format-floppydisk' => 'FontAwesome:floppy-disk fa-regular',
            'format-folder' => 'FontAwesome:folder',
            'format-globe' => 'FontAwesome:earth-americas',
            'format-journal' => 'FontAwesome:file-lines fa-regular',
            'format-kit' => 'FontAwesome:briefcase',
            'format-manuscript' => 'FontAwesome:file-lines fa-regular',
            'format-map' => 'FontAwesome:compass',
            'format-microfilm' => 'FontAwesome:film',
            'format-motionpicture' => 'FontAwesome:video',
            'format-musicalscore' => 'FontAwesome:music',
            'format-musicrecording' => 'FontAwesome:music',
            'format-newspaper' => 'FontAwesome:file-lines fa-regular',
            'format-online' => 'FontAwesome:laptop',
            'format-painting' => 'FontAwesome:image',
            'format-pdf' => 'FontAwesome:file-pdf',
            'format-photo' => 'FontAwesome:image',
            'format-photonegative' => 'FontAwesome:image',
            'format-physicalobject' => 'FontAwesome:archive',
            'format-print' => 'FontAwesome:image',
            'format-sensorimage' => 'FontAwesome:image',
            'format-serial' => 'FontAwesome:file-lines fa-regular',
            'format-slide' => 'FontAwesome:film',
            'format-software' => 'FontAwesome:laptop',
            'format-soundcassette' => 'FontAwesome:headphones',
            'format-sounddisc' => 'FontAwesome:laptop',
            'format-soundrecording' => 'FontAwesome:headphones',
            'format-tapecartridge' => 'FontAwesome:laptop',
            'format-tapecassette' => 'FontAwesome:headphones',
            'format-tapereel' => 'FontAwesome:film',
            'format-transparency' => 'FontAwesome:film',
            'format-unknown' => 'FontAwesome:question',
            'format-video' => 'FontAwesome:video',
            'format-videocartridge' => 'FontAwesome:video',
            'format-videocassette' => 'FontAwesome:video',
            'format-videodisc' => 'FontAwesome:laptop',
            'format-videoreel' => 'FontAwesome:video',
            'hierarchy-collapse' => 'Alias:facet-collapse',
            'hierarchy-collection' => 'FontAwesome:folder-open fa-regular',
            'hierarchy-expand' => 'Alias:facet-expand',
            'hierarchy-noncollapsible' => 'Alias:facet-noncollapsible',
            'hierarchy-record' => 'FontAwesome:file fa-regular',
            'hierarchy-tree' => 'FontAwesome:sitemap',
            'keyboard' => 'FontAwesome:keyboard fa-regular',
            'lightbox-close' => 'FontAwesome:times',
            'link' => 'FontAwesome:link',
            'maintenance' => 'FontAwesome:wrench',
            'more' => 'FontAwesome:chevron-circle-right',
            'more-rtl' => 'FontAwesome:chevron-circle-left',
            'my-account' => 'FontAwesome:circle-user fa-regular',
            'my-account-notification' => 'Alias:notification',
            'my-account-warning' => 'Alias:warning',
            'notification' => 'FontAwesome:bell',
            'offcanvas-hide-left' => 'FontAwesome:angle-right',
            'offcanvas-hide-right' => 'FontAwesome:angle-left',
            'offcanvas-show-left' => 'FontAwesome:angle-double-left',
            'offcanvas-show-right' => 'FontAwesome:angle-double-right',
            'options' => 'FontAwesome:gear',
            'overdrive' => 'FontAwesome:download',
            'overdrive-cancel-hold' => 'Alias:ui-cancel',
            'overdrive-checkout' => 'FontAwesome:arrow-left',
            'overdrive-checkout-rtl' => 'FontAwesome:arrow-right',
            'overdrive-download' => 'FontAwesome:download',
            'overdrive-edit-hold' => 'Alias:ui-edit',
            'overdrive-edit-hold-suspension' => 'FontAwesome:calendar-days',
            'overdrive-help' => 'FontAwesome:question-circle',
            'overdrive-place-hold' => 'Alias:place-hold',
            'overdrive-return' => 'FontAwesome:undo',
            'overdrive-sign-in' => 'FontAwesome:right-to-bracket',
            'overdrive-success' => 'FontAwesome:check',
            'overdrive-suspend-hold' => 'Alias:place-hold',
            'overdrive-warning' => 'Alias:warning',
            'page-first' => 'FontAwesome:angle-double-left',
            'page-first-rtl' => 'FontAwesome:angle-double-right',
            'page-last' => 'FontAwesome:angle-double-right',
            'page-last-rtl' => 'FontAwesome:angle-double-left',
            'page-next' => 'FontAwesome:angle-right',
            'page-next-rtl' => 'FontAwesome:angle-left',
            'page-prev' => 'FontAwesome:angle-left',
            'page-prev-rtl' => 'FontAwesome:angle-right',
            'password-hidden' => 'FontAwesome:eye-slash',
            'password-shown' => 'FontAwesome:eye',
            'payment' => 'FontAwesome:credit-card',
            'place-hold' => 'FontAwesome:flag',
            'place-ill-request' => 'FontAwesome:right-left',
            'place-recall' => 'FontAwesome:flag',
            'place-storage-retrieval' => 'FontAwesome:truck',
            'print' => 'FontAwesome:print',
            'profile' => 'FontAwesome:user',
            'profile-card-delete' => 'Alias:ui-delete',
            'profile-card-edit' => 'Alias:ui-edit',
            'profile-change-password' => 'FontAwesome:key',
            'profile-delete' => 'Alias:ui-delete',
            'profile-edit' => 'Alias:ui-edit',
            'profile-email' => 'FontAwesome:envelope',
            'profile-sms' => 'FontAwesome:mobile-screen-button',
            'qrcode' => 'FontAwesome:qrcode',
            'rating-half' => 'FontAwesome:star-half',
            'rating-full' => 'FontAwesome:star',
            'search' => 'FontAwesome:search',
            'search-delete' => 'Alias:ui-delete',
            'search-filter-remove' => 'FontAwesome:times',
            'search-rss' => 'FontAwesome:rss',
            'search-save' => 'Alias:ui-save',
            'search-schedule-alert' => 'FontAwesome:exclamation-circle',
            'send-email' => 'FontAwesome:envelope',
            'send-sms' => 'FontAwesome:mobile-screen-button',
            'sidebar-collapse' => 'SidebarCollapse:_', // uses the icons below
            'sidebar-collapse-close' => 'FontAwesome:chevron-left',
            'sidebar-collapse-open' => 'FontAwesome:chevron-right',
            'sign-in' => 'FontAwesome:right-to-bracket',
            'sign-out' => 'FontAwesome:right-from-bracket',
            'spinner' => 'FontAwesome:spinner:icon--spin',
            'statistics' => 'FontAwesome:line-chart',
            'status-available' => 'FontAwesome:check',
            'status-pending' => 'FontAwesome:clock fa-regular',
            'status-ready' => 'FontAwesome:bell',
            'status-unavailable' => 'FontAwesome:times',
            'status-uncertain' => 'FontAwesome:circle',
            'status-unknown' => 'FontAwesome:circle',
            'tag-add' => 'Alias:ui-add',
            'tag-remove' => 'Alias:ui-remove',
            'tree-context' => 'FontAwesome:sitemap',
            'truncate-less' => 'FontAwesome:arrow-up',
            'truncate-more' => 'FontAwesome:arrow-down',
            'ui-add' => 'FontAwesome:plus-circle',
            'ui-cancel' => 'FontAwesome:ban',
            'ui-close' => 'FontAwesome:times',
            'ui-delete' => 'FontAwesome:trash-can fa-regular',
            'ui-dots-menu' => 'FontAwesome:ellipsis-h',
            'ui-edit' => 'FontAwesome:pen-to-square fa-regular',
            'ui-failure' => 'FontAwesome:times',
            'ui-menu' => 'FontAwesome:bars',
            'ui-remove' => 'FontAwesome:times',
            'ui-reset-search' => 'Alias:ui-remove',
            'ui-save' => 'FontAwesome:floppy-disk fa-regular',
            'ui-success' => 'FontAwesome:check',
            'user-checked-out' => 'FontAwesome:book',
            'user-favorites' => 'FontAwesome:star',
            'user-holds' => 'FontAwesome:flag',
            'user-ill-requests' => 'FontAwesome:right-left',
            'user-list' => 'FontAwesome:list',
            'user-list-add' => 'FontAwesome:bookmark fa-regular',
            'user-list-delete' => 'Alias:ui-delete',
            'user-list-edit' => 'Alias:ui-edit',
            'user-list-entry-edit' => 'Alias:ui-edit',
            'user-list-remove' => 'Alias:ui-remove',
            'user-loan-history' => 'FontAwesome:history',
            'user-public-list-indicator' => 'FontAwesome:earth-americas',
            'user-storage-retrievals' => 'FontAwesome:archive',
            'view-grid' => 'FontAwesome:th',
            'view-list' => 'FontAwesome:list',
            'view-visual' => 'FontAwesome:th-large',
            'warning' => 'FontAwesome:exclamation-triangle',
        ],
    ],
    /**
     * Html elements can be made sticky which means that they don't leave the screen on scrolling.
     * You can make an element sticky by adding an array with the css selector to stickyElements.
     * Warning! The order of the entries in the config will be used to order the elements while they are sticky.
     * If you want to add extra classes to some child elements of sticky elements you can add an array with their
     * css selectors and the classes to stickyChildrenClasses. The default class is "hidden".
     * You can also add "min-width" and "max-width" to the configs so that the effect only applies on specific
     * screen sizes.
     * Examples:
     */
    'stickyElements' => [
        // Navbar Banner on non-mobile screens
        //["selector" => ".banner.container.navbar", "min-width" => 768],
        // Searchbox on search home page
        //["selector" => ".searchHomeContent"],
        // Searchbox on other pages
        //["selector" => ".search.container.navbar"],
        // Breadcrumbs on non-mobile screens
        //["selector" => ".breadcrumbs", "min-width" => 768]
    ],
    'stickyChildrenClasses' => [
        // Hide search tab selection on mobile screens
        //["selector" => ".searchForm > .nav.nav-tabs", "class" => "hidden", "max-width" => 767]
    ],
    'doctype' => 'HTML5',
];
