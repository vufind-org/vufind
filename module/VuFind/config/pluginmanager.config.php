<?php

// This array is the contents of the plugin_managers configuration key for module.config.php.
return [
    // Configuration for VuFind\Action\PluginManager
    'action' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\Factory\AbstractAutowiringFactory::class,
        ],
        'initializers' => [
            \VuFind\Action\ActionInitializer::class,
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'account/cataloglogin' => \VuFind\Action\Account\CatalogLoginAction::class,
            'account/changeemail' => \VuFind\Action\Account\ChangeEmailAction::class,
            'account/changepassword' => \VuFind\Action\Account\ChangePasswordAction::class,
            'account/completelogin' => \VuFind\Action\Account\CompleteLoginAction::class,
            'account/createaccount' => \VuFind\Action\Account\CreateAccountAction::class,
            'account/deleteaccount' => \VuFind\Action\Account\DeleteAccountAction::class,
            'account/deletelogintoken' => \VuFind\Action\Account\DeleteLoginTokenAction::class,
            'account/deleteuserlogintokens' => \VuFind\Action\Account\DeleteUserLoginTokensAction::class,
            'account/emailnotverified' => \VuFind\Action\Account\EmailNotVerifiedAction::class,
            'account/newpassword' => \VuFind\Action\Account\NewPasswordAction::class,
            'account/resetpassword' => \VuFind\Action\Account\ResetPasswordAction::class,
            'account/usercontent' => \VuFind\Action\Account\UserContentAction::class,
            'account/userlogin' => \VuFind\Action\Account\UserLoginAction::class,
            'account/verifyemail' => \VuFind\Action\Account\VerifyEmailAction::class,
            'account/verifyotp' => \VuFind\Action\Account\VerifyOtpAction::class,
            'account/verifyrecoveryotp' => \VuFind\Action\Account\VerifyRecoveryOtpAction::class,

            'ajax/json' => \VuFind\Action\Ajax\JsonAction::class,
            'ajax/onlinepaymentnotify' => \VuFind\Action\Ajax\OnlinePaymentNotifyAction::class,
            'ajax/systemstatus' => \VuFind\Action\Ajax\SystemStatusAction::class,

            // author/home, author/results and author/search have custom implementations that are autodiscovered
            'author/facetlist' => \VuFind\Action\Search\FacetListAction::class,

            // authority/home has a custom implementation that is autodiscovered
            'authority/search' => \VuFind\Action\Search\ResultsAction::class,

            'blender/advanced' => \VuFind\Action\Search\AdvancedAction::class,
            'blender/home' => \VuFind\Action\Search\HomeAction::class,
            'blender/results' => \VuFind\Action\Search\ResultsAction::class,

            'blender2/advanced' => \VuFind\Action\Search\AdvancedAction::class,
            'blender2/home' => \VuFind\Action\Search\HomeAction::class,
            'blender2/results' => \VuFind\Action\Search\ResultsAction::class,

            'browzine/home' => \VuFind\Action\Search\HomeAction::class,
            'browzine/search' => \VuFind\Action\Search\ResultsAction::class,

            'cart/doexport' => \VuFind\Action\Cart\DoExportAction::class,
            'cart/myresearchbulk' => \VuFind\Action\Cart\MyResearchBulkAction::class,
            'cart/printcart' => \VuFind\Action\Cart\PrintCartAction::class,
            'cart/searchresultsbulk' => \VuFind\Action\Cart\SearchResultsBulkAction::class,

            'checkouts/purgehistory' => \VuFind\Action\Checkouts\PurgeHistoryAction::class,

            // At least hierarchy tree links use the collection AjaxTab route:
            'collection/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,

            'collections/bytitle' => \VuFind\Action\Collections\ByTitleAction::class,

            'comments/deletecomments' => \VuFind\Action\Comments\DeleteCommentsAction::class,
            'comments/userlist' => \VuFind\Action\Comments\UserListAction::class,

            'developersettings/deleteapikey' => \VuFind\Action\DeveloperSettings\DeleteApiKeyAction::class,
            'developersettings/displaysettings' => \VuFind\Action\DeveloperSettings\DisplaySettingsAction::class,
            'developersettings/generateapikey' => \VuFind\Action\DeveloperSettings\GenerateApiKeyAction::class,

            // eds/advanced has a custom implementation that is autodiscovered
            'eds/home' => \VuFind\Action\Search\HomeAction::class,
            'eds/search' => \VuFind\Action\Search\ResultsAction::class,

            'edsrecord/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'edsrecord/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'edsrecord/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'edsrecord/cite' => \VuFind\Action\Record\CiteAction::class,
            'edsrecord/email' => \VuFind\Action\Record\EmailAction::class,
            'edsrecord/epub' => \VuFind\Action\EdsRecord\EPubAction::class,
            'edsrecord/export' => \VuFind\Action\Record\ExportAction::class,
            'edsrecord/hold' => \VuFind\Action\Record\HoldAction::class,
            'edsrecord/home' => \VuFind\Action\Record\HomeAction::class,
            'edsrecord/linkedtext' => \VuFind\Action\EdsRecord\LinkedTextAction::class,
            'edsrecord/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'edsrecord/pdf' => \VuFind\Action\EdsRecord\PdfAction::class,
            'edsrecord/rating' => \VuFind\Action\Record\RatingAction::class,
            'edsrecord/rdf' => \VuFind\Action\Record\RdfAction::class,
            'edsrecord/save' => \VuFind\Action\Record\SaveAction::class,
            'edsrecord/sms' => \VuFind\Action\Record\SmsAction::class,

            'eit/advanced' => \VuFind\Action\Search\AdvancedAction::class,
            'eit/home' => \VuFind\Action\Search\HomeAction::class,
            'eit/search' => \VuFind\Action\Search\ResultsAction::class,

            'eitrecord/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'eitrecord/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'eitrecord/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'eitrecord/cite' => \VuFind\Action\Record\CiteAction::class,
            'eitrecord/email' => \VuFind\Action\Record\EmailAction::class,
            'eitrecord/export' => \VuFind\Action\Record\ExportAction::class,
            'eitrecord/hold' => \VuFind\Action\Record\HoldAction::class,
            'eitrecord/home' => \VuFind\Action\Record\HomeAction::class,
            'eitrecord/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'eitrecord/rating' => \VuFind\Action\Record\RatingAction::class,
            'eitrecord/rdf' => \VuFind\Action\Record\RdfAction::class,
            'eitrecord/save' => \VuFind\Action\Record\SaveAction::class,
            'eitrecord/sms' => \VuFind\Action\Record\SmsAction::class,

            'epf/home' => \VuFind\Action\Search\HomeAction::class,
            'epf/search' => \VuFind\Action\Search\ResultsAction::class,

            'epfrecord/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'epfrecord/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'epfrecord/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'epfrecord/cite' => \VuFind\Action\Record\CiteAction::class,
            'epfrecord/email' => \VuFind\Action\Record\EmailAction::class,
            'epfrecord/export' => \VuFind\Action\Record\ExportAction::class,
            'epfrecord/hold' => \VuFind\Action\Record\HoldAction::class,
            'epfrecord/home' => \VuFind\Action\Record\HomeAction::class,
            'epfrecord/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'epfrecord/rating' => \VuFind\Action\Record\RatingAction::class,
            'epfrecord/rdf' => \VuFind\Action\Record\RdfAction::class,
            'epfrecord/save' => \VuFind\Action\Record\SaveAction::class,
            'epfrecord/sms' => \VuFind\Action\Record\SmsAction::class,

            'error/permissiondenied' => \VuFind\Action\Error\PermissionDeniedAction::class,

            'externalauth/ezproxylogin' => \VuFind\Action\ExternalAuth\EzproxyLoginAction::class,

            'hierarchy/getrecord' => \VuFind\Action\Hierarchy\GetRecordAction::class,
            'hierarchy/gettree' => \VuFind\Action\Hierarchy\GetTreeAction::class,
            'hierarchy/searchtree' => \VuFind\Action\Hierarchy\SearchTreeAction::class,

            'install/fixbasicconfig' => \VuFind\Action\Install\FixBasicConfigAction::class,
            'install/fixcache' => \VuFind\Action\Install\FixCacheAction::class,
            'install/fixdatabase' => \VuFind\Action\Install\FixDatabaseAction::class,
            'install/fixdependencies' => \VuFind\Action\Install\FixDependenciesAction::class,
            'install/fixils' => \VuFind\Action\Install\FixIlsAction::class,
            'install/fixsolr' => \VuFind\Action\Install\FixSolrAction::class,
            'install/fixsecurity' => \VuFind\Action\Install\FixSecurityAction::class,
            'install/performsecurityfix' => \VuFind\Action\Install\PerformSecurityFixAction::class,
            'install/fixsslcerts' => \VuFind\Action\Install\FixSslCertsAction::class,

            'libguides/home' => \VuFind\Action\Search\HomeAction::class,
            'libguides/results' => \VuFind\Action\Search\ResultsAction::class,

            'libguidesaz/home' => \VuFind\Action\Search\HomeAction::class,
            'libguidesaz/results' => \VuFind\Action\Search\ResultsAction::class,

            'librarycards/connectcard' => \VuFind\Action\LibraryCards\ConnectCardAction::class,
            'librarycards/connectcardlogin' => \VuFind\Action\LibraryCards\ConnectCardLoginAction::class,
            'librarycards/deletecard' => \VuFind\Action\LibraryCards\DeleteCardAction::class,
            'librarycards/editcard' => \VuFind\Action\LibraryCards\EditCardAction::class,
            'librarycards/selectcard' => \VuFind\Action\LibraryCards\SelectCardAction::class,
            'librarycards/verifyotp' => \VuFind\Action\LibraryCards\VerifyOtpAction::class,

            'lists/allitems' => \VuFind\Action\Lists\AllItemsAction::class,
            'lists/deleteitems' => \VuFind\Action\Lists\DeleteItemsAction::class,
            'lists/deletelist' => \VuFind\Action\Lists\DeleteListAction::class,
            'lists/edititem' => \VuFind\Action\Lists\EditItemAction::class,
            'lists/editlist' => \VuFind\Action\Lists\EditListAction::class,

            'missingrecord/home' => \VuFind\Action\MissingRecord\HomeAction::class,

            'oai/authserver' => \VuFind\Action\Oai\AuthServerAction::class,

            'overdrive/getstatus' => \VuFind\Action\Overdrive\GetStatusAction::class,

            'pazpar2/home' => \VuFind\Action\Search\HomeAction::class,
            'pazpar2/search' => \VuFind\Action\Search\ResultsAction::class,

            'primo/advanced' => \VuFind\Action\Search\AdvancedAction::class,
            'primo/citedby' => \VuFind\Action\Primo\CitedByAction::class,
            // primo/cites has a custom implementation that is autodiscovered
            'primo/home' => \VuFind\Action\Search\HomeAction::class,
            'primo/search' => \VuFind\Action\Search\ResultsAction::class,

            'oauth2/userinfo' => \VuFind\Action\OAuth2\UserInfoAction::class,
            'oauth2/wellknownconfiguration' => \VuFind\Action\OAuth2\WellKnownConfigurationAction::class,

            'primorecord/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'primorecord/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'primorecord/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'primorecord/cite' => \VuFind\Action\Record\CiteAction::class,
            'primorecord/email' => \VuFind\Action\Record\EmailAction::class,
            'primorecord/export' => \VuFind\Action\Record\ExportAction::class,
            'primorecord/hold' => \VuFind\Action\Record\HoldAction::class,
            'primorecord/home' => \VuFind\Action\Record\HomeAction::class,
            'primorecord/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'primorecord/rating' => \VuFind\Action\Record\RatingAction::class,
            'primorecord/rdf' => \VuFind\Action\Record\RdfAction::class,
            'primorecord/save' => \VuFind\Action\Record\SaveAction::class,
            'primorecord/sms' => \VuFind\Action\Record\SmsAction::class,

            'proquestfsg/home' => \VuFind\Action\Search\HomeAction::class,
            'proquestfsg/results' => \VuFind\Action\Search\ResultsAction::class,
            'proquestfsg/search' => \VuFind\Action\Search\ResultsAction::class,

            'proquestfsgrecord/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'proquestfsgrecord/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'proquestfsgrecord/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'proquestfsgrecord/cite' => \VuFind\Action\Record\CiteAction::class,
            'proquestfsgrecord/email' => \VuFind\Action\Record\EmailAction::class,
            'proquestfsgrecord/export' => \VuFind\Action\Record\ExportAction::class,
            'proquestfsgrecord/hold' => \VuFind\Action\Record\HoldAction::class,
            'proquestfsgrecord/home' => \VuFind\Action\Record\HomeAction::class,
            'proquestfsgrecord/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'proquestfsgrecord/rating' => \VuFind\Action\Record\RatingAction::class,
            'proquestfsgrecord/rdf' => \VuFind\Action\Record\RdfAction::class,
            'proquestfsgrecord/save' => \VuFind\Action\Record\SaveAction::class,
            'proquestfsgrecord/sms' => \VuFind\Action\Record\SmsAction::class,

            'ratings/deleteratings' => \VuFind\Action\Ratings\DeleteRatingsAction::class,
            'ratings/userlist' => \VuFind\Action\Ratings\UserListAction::class,

            'record/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'record/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'record/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'record/getthis' => \VuFind\Action\Record\GetThisAction::class,
            'record/illrequest' => \VuFind\Action\Record\IllRequestAction::class,
            'record/storageretrievalrequest' => \VuFind\Action\Record\StorageRetrievalRequestAction::class,

            'search/collectionfacetlist' => \VuFind\Action\Search\FacetListAction::class,
            'search/editmemory' => \VuFind\Action\Search\EditMemoryAction::class,
            'search/facetlist' => \VuFind\Action\Search\FacetListAction::class,
            'search/newitem' => \VuFind\Action\Search\NewItemAction::class,
            'search/newitemresults' => \VuFind\Action\Search\NewItemResultsAction::class,
            'search/opensearch' => \VuFind\Action\Search\OpenSearchAction::class,
            'search/reservesfacetlist' => \VuFind\Action\Search\FacetListAction::class,
            'search/reservesresults' => \VuFind\Action\Search\ReservesResultsAction::class,
            'search/reservessearch' => \VuFind\Action\Search\ReservesSearchAction::class,

            'search2/advanced' => \VuFind\Action\Search\AdvancedAction::class,
            'search2/facetlist' => \VuFind\Action\Search\FacetListAction::class,
            'search2/home' => \VuFind\Action\Search\HomeAction::class,
            'search2/results' => \VuFind\Action\Search\ResultsAction::class,
            'search2/versions' => \VuFind\Action\Search\VersionsAction::class,

            'search2collection/home' => \VuFind\Action\Collection\HomeAction::class,
            // At least hierarchy tree links use the collection AjaxTab route:
            'search2collection/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,

            'search2record/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'search2record/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'search2record/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'search2record/cite' => \VuFind\Action\Record\CiteAction::class,
            'search2record/email' => \VuFind\Action\Record\EmailAction::class,
            'search2record/explain' => \VuFind\Action\Record\ExplainAction::class,
            'search2record/export' => \VuFind\Action\Record\ExportAction::class,
            'search2record/hold' => \VuFind\Action\Record\HoldAction::class,
            'search2record/home' => \VuFind\Action\Record\HomeAction::class,
            'search2record/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'search2record/rating' => \VuFind\Action\Record\RatingAction::class,
            'search2record/rdf' => \VuFind\Action\Record\RdfAction::class,
            'search2record/save' => \VuFind\Action\Record\SaveAction::class,
            'search2record/sms' => \VuFind\Action\Record\SmsAction::class,

            'searchhistory/savesearch' => \VuFind\Action\SearchHistory\SaveSearchAction::class,
            'searchhistory/schedulesearch' => \VuFind\Action\SearchHistory\ScheduleSearchAction::class,
            'searchhistory/unsubscribesearch' => \VuFind\Action\SearchHistory\UnsubscribeSearchAction::class,

            // summon/advanced has a custom implementation that is autodiscovered
            'summon/home' => \VuFind\Action\Search\HomeAction::class,
            'summon/search' => \VuFind\Action\Search\ResultsAction::class,

            'summonrecord/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'summonrecord/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'summonrecord/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'summonrecord/cite' => \VuFind\Action\Record\CiteAction::class,
            'summonrecord/email' => \VuFind\Action\Record\EmailAction::class,
            'summonrecord/export' => \VuFind\Action\Record\ExportAction::class,
            'summonrecord/hold' => \VuFind\Action\Record\HoldAction::class,
            'summonrecord/home' => \VuFind\Action\Record\HomeAction::class,
            'summonrecord/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'summonrecord/rating' => \VuFind\Action\Record\RatingAction::class,
            'summonrecord/rdf' => \VuFind\Action\Record\RdfAction::class,
            'summonrecord/save' => \VuFind\Action\Record\SaveAction::class,
            'summonrecord/sms' => \VuFind\Action\Record\SmsAction::class,

            'tag/deletetags' => \VuFind\Action\Tag\DeleteTagsAction::class,
            'tag/userlist' => \VuFind\Action\Tag\UserListAction::class,

            'tags/home' => \VuFind\Action\Search\ResultsAction::class,

            'upgrade/criticalfixblowfish' => \VuFind\Action\Upgrade\CriticalFixBlowfishAction::class,
            'upgrade/criticalfixinsecuredatabase' => \VuFind\Action\Upgrade\CriticalFixInsecureDatabaseAction::class,
            'upgrade/fixanonymoustags' => \VuFind\Action\Upgrade\FixAnonymousTagsAction::class,
            'upgrade/fixconfig' => \VuFind\Action\Upgrade\FixConfigAction::class,
            'upgrade/fixdatabase' => \VuFind\Action\Upgrade\FixDatabaseAction::class,
            'upgrade/fixduplicatetags' => \VuFind\Action\Upgrade\FixDuplicateTagsAction::class,
            'upgrade/fixmetadata' => \VuFind\Action\Upgrade\FixMetadataAction::class,
            'upgrade/getdbcredentials' => \VuFind\Action\Upgrade\GetDbCredentialsAction::class,
            'upgrade/getsourceversion' => \VuFind\Action\Upgrade\GetSourceVersionAction::class,
            'upgrade/showsql' => \VuFind\Action\Upgrade\ShowSqlAction::class,

            'web/facetlist' => \VuFind\Action\Search\FacetListAction::class,
            'web/home' => \VuFind\Action\Search\HomeAction::class,
            // web/results has a custom implementation that is autodiscovered

            // Legacy WorldcatRecord actions:
            'worldcatrecord/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'worldcatrecord/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'worldcatrecord/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'worldcatrecord/cite' => \VuFind\Action\Record\CiteAction::class,
            'worldcatrecord/email' => \VuFind\Action\Record\EmailAction::class,
            'worldcatrecord/export' => \VuFind\Action\Record\ExportAction::class,
            'worldcatrecord/hold' => \VuFind\Action\Record\HoldAction::class,
            'worldcatrecord/home' => \VuFind\Action\Record\HomeAction::class,
            'worldcatrecord/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'worldcatrecord/rating' => \VuFind\Action\Record\RatingAction::class,
            'worldcatrecord/rdf' => \VuFind\Action\Record\RdfAction::class,
            'worldcatrecord/save' => \VuFind\Action\Record\SaveAction::class,
            'worldcatrecord/sms' => \VuFind\Action\Record\SmsAction::class,

            'worldcat2/advanced' => \VuFind\Action\Search\AdvancedAction::class,
            'worldcat2/home' => \VuFind\Action\Search\HomeAction::class,
            'worldcat2/search' => \VuFind\Action\Search\ResultsAction::class,

            'worldcat2record/addtag' => \VuFind\Action\Record\AddTagAction::class,
            'worldcat2record/deletetag' => \VuFind\Action\Record\DeleteTagAction::class,
            'worldcat2record/ajaxtab' => \VuFind\Action\Record\AjaxTabAction::class,
            'worldcat2record/cite' => \VuFind\Action\Record\CiteAction::class,
            'worldcat2record/email' => \VuFind\Action\Record\EmailAction::class,
            'worldcat2record/export' => \VuFind\Action\Record\ExportAction::class,
            'worldcat2record/hold' => \VuFind\Action\Record\HoldAction::class,
            'worldcat2record/home' => \VuFind\Action\Record\HomeAction::class,
            'worldcat2record/permalink' => \VuFind\Action\Record\PermalinkAction::class,
            'worldcat2record/rating' => \VuFind\Action\Record\RatingAction::class,
            'worldcat2record/rdf' => \VuFind\Action\Record\RdfAction::class,
            'worldcat2record/save' => \VuFind\Action\Record\SaveAction::class,
            'worldcat2record/sms' => \VuFind\Action\Record\SmsAction::class,

            'zotero/authcallback' => \VuFind\Action\Zotero\AuthCallbackAction::class,
        ],
        'category_aliases' => [
            'Authorityrecord' => 'AuthorityRecord',
            'Browzine' => 'BrowZine',
            'Illrequests' => 'IllRequests',
            'Librarycards' => 'LibraryCards',
            'Oauth2' => 'OAuth2',
            'Qrcode' => 'QRCode',
            'Searchhistory' => 'SearchHistory',
            'Shibbolethlogoutnotification' => 'ShibbolethLogoutNotification',
            'Shortlink' => 'ShortLink',
            'Simulatedsso' => 'SimulatedSSO',
            'Sitemap' => 'SiteMap',
            'Storageretrievalrequests' => 'StorageRetrievalRequests',
            'Worldcat' => 'WorldCat',
        ],
        'autodiscovery_namespaces' => [
            'VuFind\Action' => true,
        ],
    ],

    // Configuration for VuFind\ActionHelper\PluginManager
    'actionhelper' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\Factory\AbstractAutowiringFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
    ],

    // Configuration for VuFind\AjaxHandler\PluginManager
    'ajaxhandler' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'checkRequestIsValid' => \VuFind\AjaxHandler\CheckRequestIsValid::class,
            'commentRecord' => \VuFind\AjaxHandler\CommentRecord::class,
            'deleteRecordComment' => \VuFind\AjaxHandler\DeleteRecordComment::class,
            'identifierLinksLookup' => \VuFind\AjaxHandler\IdentifierLinksLookup::class,
            'getACSuggestions' => \VuFind\AjaxHandler\GetACSuggestions::class,
            'getCookieConsent' => \VuFind\AjaxHandler\GetCookieConsent::class,
            'getIlsStatus' => \VuFind\AjaxHandler\GetIlsStatus::class,
            'getItemStatuses' => \VuFind\AjaxHandler\GetItemStatuses::class,
            'getLibraryPickupLocations' => \VuFind\AjaxHandler\GetLibraryPickupLocations::class,
            'getRecordCommentsAsHTML' => \VuFind\AjaxHandler\GetRecordCommentsAsHTML::class,
            'getRecordCover' => \VuFind\AjaxHandler\GetRecordCover::class,
            'getRecordDetails' => \VuFind\AjaxHandler\GetRecordDetails::class,
            'getRecordRating' => \VuFind\AjaxHandler\GetRecordRating::class,
            'getRecordTags' => \VuFind\AjaxHandler\GetRecordTags::class,
            'getRecordVersions' => \VuFind\AjaxHandler\GetRecordVersions::class,
            'getRequestGroupPickupLocations' => \VuFind\AjaxHandler\GetRequestGroupPickupLocations::class,
            'getResolverLinks' => \VuFind\AjaxHandler\GetResolverLinks::class,
            'getResultCount' => \VuFind\AjaxHandler\GetResultCount::class,
            'getSaveStatuses' => \VuFind\AjaxHandler\GetSaveStatuses::class,
            'getSearchResults' => \VuFind\AjaxHandler\GetSearchResults::class,
            'getSideFacets' => \VuFind\AjaxHandler\GetSideFacets::class,
            'getUserFines' => \VuFind\AjaxHandler\GetUserFines::class,
            'getUserHolds' => \VuFind\AjaxHandler\GetUserHolds::class,
            'getUserILLRequests' => \VuFind\AjaxHandler\GetUserILLRequests::class,
            'getUserStorageRetrievalRequests' => \VuFind\AjaxHandler\GetUserStorageRetrievalRequests::class,
            'getUserTransactions' => \VuFind\AjaxHandler\GetUserTransactions::class,
            'getVisData' => \VuFind\AjaxHandler\GetVisData::class,
            'keepAlive' => \VuFind\AjaxHandler\KeepAlive::class,
            'onlinePaymentNotify' => \VuFind\AjaxHandler\OnlinePaymentNotify::class,
            'onlinePaymentRegister' => \VuFind\AjaxHandler\OnlinePaymentRegister::class,
            'recommend' => \VuFind\AjaxHandler\Recommend::class,
            'relaisAvailability' => \VuFind\AjaxHandler\RelaisAvailability::class,
            'relaisInfo' => \VuFind\AjaxHandler\RelaisInfo::class,
            'relaisOrder' => \VuFind\AjaxHandler\RelaisOrder::class,
            'systemStatus' => \VuFind\AjaxHandler\SystemStatus::class,
            'tagRecord' => \VuFind\AjaxHandler\TagRecord::class,
        ],
    ],

    // Configuration for VuFind\Auth\PluginManager
    'auth' => [
        'abstract_factories' => [
            \VuFind\Auth\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'AlmaDatabase' => \VuFind\Auth\AlmaDatabase::class,
            'almadatabase' => \VuFind\Auth\AlmaDatabase::class,
            'ChoiceAuth' => \VuFind\Auth\ChoiceAuth::class,
            'choiceauth' => \VuFind\Auth\ChoiceAuth::class,
            'Database' => \VuFind\Auth\Database::class,
            'database' => \VuFind\Auth\Database::class,
            'Email' => \VuFind\Auth\Email::class,
            'email' => \VuFind\Auth\Email::class,
            'Facebook' => \VuFind\Auth\Facebook::class,
            'facebook' => \VuFind\Auth\Facebook::class,
            'ILS' => \VuFind\Auth\ILS::class,
            'ils' => \VuFind\Auth\ILS::class,
            'LDAP' => \VuFind\Auth\LDAP::class,
            'ldap' => \VuFind\Auth\LDAP::class,
            'MultiAuth' => \VuFind\Auth\MultiAuth::class,
            'multiauth' => \VuFind\Auth\MultiAuth::class,
            'MultiILS' => \VuFind\Auth\MultiILS::class,
            'multiils' => \VuFind\Auth\MultiILS::class,
            'OpeniIDConnect' => \VuFind\Auth\OpenIDConnect::class,
            'openidconnect' => \VuFind\Auth\OpenIDConnect::class,
            'Shibboleth' => \VuFind\Auth\Shibboleth::class,
            'shibboleth' => \VuFind\Auth\Shibboleth::class,
            'SimulatedSSO' => \VuFind\Auth\SimulatedSSO::class,
            'simulatedsso' => \VuFind\Auth\SimulatedSSO::class,
            'SIP2' => \VuFind\Auth\SIP2::class,
            'sip2' => \VuFind\Auth\SIP2::class,
            // for legacy 1.x compatibility
            'db' => \VuFind\Auth\Database::class,
            'sip' => \VuFind\Auth\SIP2::class,
        ],
    ],

    // Configuration for VuFind\Autocomplete\PluginManager
    'autocomplete' => [
        'abstract_factories' => [
            \VuFind\Autocomplete\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'None' => \VuFind\Autocomplete\None::class,
            'none' => \VuFind\Autocomplete\None::class,
            'Eds' => \VuFind\Autocomplete\Eds::class,
            'eds' => \VuFind\Autocomplete\Eds::class,
            'OCLCIdentities' => \VuFind\Autocomplete\None::class,
            'oclcidentities' => \VuFind\Autocomplete\None::class,
            'Search2' => \VuFind\Autocomplete\Search2::class,
            'search2' => \VuFind\Autocomplete\Search2::class,
            'Search2CN' => \VuFind\Autocomplete\Search2CN::class,
            'search2cn' => \VuFind\Autocomplete\Search2CN::class,
            'Solr' => \VuFind\Autocomplete\Solr::class,
            'solr' => \VuFind\Autocomplete\Solr::class,
            'SolrAuth' => \VuFind\Autocomplete\SolrAuth::class,
            'solrauth' => \VuFind\Autocomplete\SolrAuth::class,
            'SolrCN' => \VuFind\Autocomplete\SolrCN::class,
            'solrcn' => \VuFind\Autocomplete\SolrCN::class,
            'SolrReserves' => \VuFind\Autocomplete\SolrReserves::class,
            'solrreserves' => \VuFind\Autocomplete\SolrReserves::class,
            'Tag' => \VuFind\Autocomplete\Tag::class,
            'tag' => \VuFind\Autocomplete\Tag::class,
            'SolrPrefix' => \VuFind\Autocomplete\SolrPrefix::class,
            'solrprefix' => \VuFind\Autocomplete\SolrPrefix::class,
            // for legacy 1.x compatibility
            'NoAutocomplete' => \VuFind\Autocomplete\None::class,
            'noautocomplete' => \VuFind\Autocomplete\None::class,
            'OCLCIdentitiesAutocomplete' => \VuFind\Autocomplete\None::class,
            'oclcidentitiesautocomplete' => \VuFind\Autocomplete\None::class,
            'SolrAutocomplete' => \VuFind\Autocomplete\Solr::class,
            'solrautocomplete' => \VuFind\Autocomplete\Solr::class,
            'SolrAuthAutocomplete' => \VuFind\Autocomplete\SolrAuth::class,
            'solrauthautocomplete' => \VuFind\Autocomplete\SolrAuth::class,
            'SolrCNAutocomplete' => \VuFind\Autocomplete\SolrCN::class,
            'solrcnautocomplete' => \VuFind\Autocomplete\SolrCN::class,
            'SolrReservesAutocomplete' => \VuFind\Autocomplete\SolrReserves::class,
            'solrreservesautocomplete' => \VuFind\Autocomplete\SolrReserves::class,
            'TagAutocomplete' => \VuFind\Autocomplete\Tag::class,
            'tagautocomplete' => \VuFind\Autocomplete\Tag::class,
        ],
    ],

    // Configuration for VuFind\Captcha\PluginManager
    'captcha' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'demo' => \VuFind\Captcha\Demo::class,
            'dumb' => \VuFind\Captcha\Dumb::class,
            'image' => \VuFind\Captcha\Image::class,
            'interval' => \VuFind\Captcha\Interval::class,
            'recaptcha' => \VuFind\Captcha\ReCaptcha::class,
        ],
    ],

    // Configuration for VuFind\ChannelProvider\PluginManager
    'channelprovider' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ChannelProvider\RouterInitializer::class,
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'alphabrowse' => \VuFind\ChannelProvider\AlphaBrowse::class,
            'facets' => \VuFind\ChannelProvider\Facets::class,
            'listitems' => \VuFind\ChannelProvider\ListItems::class,
            'newilsitems' => \VuFind\ChannelProvider\Deprecated::class,
            'newsearchitems' => \VuFind\ChannelProvider\NewSearchItems::class,
            'random' => \VuFind\ChannelProvider\Random::class,
            'recentlyreturned' => \VuFind\ChannelProvider\RecentlyReturned::class,
            'similaritems' => \VuFind\ChannelProvider\SimilarItems::class,
            'trendingilsitems' => \VuFind\ChannelProvider\TrendingILSItems::class,
        ],
    ],

    // Configuration for VuFind\Condition\Handler\PluginManager
    'condition_handler' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\Factory\AbstractAutowiringFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'date' => \VuFind\Condition\Handler\Date::class,
            'date_time' => \VuFind\Condition\Handler\DateTime::class,
            'env' => \VuFind\Condition\Handler\Env::class,
            'filetype' => \VuFind\Condition\Handler\Filetype::class,
            'logged_in' => \VuFind\Condition\Handler\LoggedIn::class,
            'string' => \VuFind\Condition\Handler\StringHandler::class,
            'time' => \VuFind\Condition\Handler\Time::class,
            'url_path' => \VuFind\Condition\Handler\UrlPath::class,
            'user_ip' => \VuFind\Condition\Handler\UserIp::class,
        ],
    ],

    // Configuration for VuFind\Config\Handler\PluginManager
    'config_handler' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'file' => \VuFind\Config\Handler\GenericFile::class,
            'env_var' => \VuFind\Config\Handler\Env::class,
            'ini' => \VuFind\Config\Handler\Ini::class,
            'yaml' => \VuFind\Config\Handler\Yaml::class,
        ],
    ],

    // Configuration for VuFind\Content\PluginManager
    'content' => [
        'abstract_factories' => [
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'factories' => [
            'authornotes' => \VuFind\Content\Factory::class,
            'excerpts' => \VuFind\Content\Factory::class,
            'reviews' => \VuFind\Content\Factory::class,
            'summaries' => \VuFind\Content\Factory::class,
            'toc' => \VuFind\Content\Factory::class,
        ],
    ],

    // Configuration for VuFind\Content\AuthorNotes\PluginManager
    'content_authornotes' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'demo' => \VuFind\Content\AuthorNotes\Demo::class,
            'syndetics' => \VuFind\Content\AuthorNotes\Syndetics::class,
            // legacy:
            'syndeticsplus' => \VuFind\Content\AuthorNotes\Syndetics::class,
        ],
    ],

    // Configuration for VuFind\Content\Covers\PluginManager
    'content_covers' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            \VuFind\Content\Covers\Amazon::class => \VuFind\Content\Covers\Deprecated::class,
            \VuFind\Content\Covers\Booksite::class => \VuFind\Content\Covers\Deprecated::class,
            'amazon' => \VuFind\Content\Covers\Deprecated::class,
            'bokinfo' => \VuFind\Content\Covers\Bokinfo::class,
            'booksite' => \VuFind\Content\Covers\Deprecated::class,
            'buchhandel' => \VuFind\Content\Covers\Buchhandel::class,
            'browzine' => \VuFind\Content\Covers\BrowZine::class,
            'contentcafe' => \VuFind\Content\Covers\ContentCafe::class,
            'demo' => \VuFind\Content\Covers\Demo::class,
            'eds' => \VuFind\Content\Covers\EDS::class,
            'google' => \VuFind\Content\Covers\Google::class,
            'koha' => \VuFind\Content\Covers\Koha::class,
            'librarything' => \VuFind\Content\Covers\LibraryThing::class,
            'localfile' => \VuFind\Content\Covers\LocalFile::class,
            'obalkyknih' => \VuFind\Content\Covers\ObalkyKnih::class,
            'openlibrary' => \VuFind\Content\Covers\OpenLibrary::class,
            'orb' => \VuFind\Content\Covers\Orb::class,
            'summon' => \VuFind\Content\Covers\Summon::class,
            'syndetics' => \VuFind\Content\Covers\Syndetics::class,
        ],
    ],

    // Configuration for VuFind\Content\Excerpts\PluginManager
    'content_excerpts' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'demo' => \VuFind\Content\Excerpts\Demo::class,
            'syndetics' => \VuFind\Content\Excerpts\Syndetics::class,
            // legacy:
            'syndeticsplus' => \VuFind\Content\Excerpts\Syndetics::class,
        ],
    ],

    // Configuration for VuFind\Content\Reviews\PluginManager
    'content_reviews' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'VuFind\Content\Reviews\Amazon' => \VuFind\Content\Deprecated::class,
            'VuFind\Content\Reviews\AmazonEditorial' => \VuFind\Content\Deprecated::class,
            'VuFind\Content\Reviews\Booksite' => \VuFind\Content\Deprecated::class,
            'amazon' => \VuFind\Content\Deprecated::class,
            'amazoneditorial' => \VuFind\Content\Deprecated::class,
            'booksite' => \VuFind\Content\Deprecated::class,
            'demo' => \VuFind\Content\Reviews\Demo::class,
            'guardian' => \VuFind\Content\Reviews\Guardian::class,
            'syndetics' => \VuFind\Content\Reviews\Syndetics::class,
            // legacy:
            'syndeticsplus' => \VuFind\Content\Reviews\Syndetics::class,
        ],
    ],

    // Configuration for VuFind\Content\Summaries\PluginManager
    'content_summaries' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'demo' => \VuFind\Content\Summaries\Demo::class,
            'syndetics' => \VuFind\Content\Summaries\Syndetics::class,
            // legacy:
            'syndeticsplus' => \VuFind\Content\Summaries\Syndetics::class,
        ],
    ],

    // Configuration for VuFind\Content\TOC\PluginManager
    'content_toc' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'demo' => \VuFind\Content\TOC\Demo::class,
            'obalkyknih' => \VuFind\Content\TOC\ObalkyKnih::class,
            'syndetics' => \VuFind\Content\TOC\Syndetics::class,
            // legacy:
            'syndeticsplus' => \VuFind\Content\TOC\Syndetics::class,
        ],
    ],

    // Configuration for VuFind\ContentBlock\PluginManager
    'contentblock' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'Channels' => \VuFind\ContentBlock\Channels::class,
            'channels' => \VuFind\ContentBlock\Channels::class,
            'FacetList' => \VuFind\ContentBlock\FacetList::class,
            'facetlist' => \VuFind\ContentBlock\FacetList::class,
            'IlsStatusMonitor' => \VuFind\ContentBlock\IlsStatusMonitor::class,
            'ilsstatusmonitor' => \VuFind\ContentBlock\IlsStatusMonitor::class,
            'Recommend' => \VuFind\ContentBlock\Recommend::class,
            'recommend' => \VuFind\ContentBlock\Recommend::class,
            'TemplateBased' => \VuFind\ContentBlock\TemplateBased::class,
            'templatebased' => \VuFind\ContentBlock\TemplateBased::class,
        ],
    ],

    // Configuration for VuFind\Cover\Layer\PluginManager
    'cover_layer' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'defaulttext' => \VuFind\Cover\Layer\DefaultText::class,
            'gridbackground' => \VuFind\Cover\Layer\GridBackground::class,
            'initialtext' => \VuFind\Cover\Layer\InitialText::class,
            'solidbackground' => \VuFind\Cover\Layer\SolidBackground::class,
        ],
    ],

    // Configuration for VuFind\Db\Entity\PluginManager
    'db_entity' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            \VuFind\Db\Entity\AccessTokenEntityInterface::class => \VuFind\Db\Entity\AccessToken::class,
            \VuFind\Db\Entity\ApiKeyEntityInterface::class => \VuFind\Db\Entity\ApiKey::class,
            \VuFind\Db\Entity\AuthHashEntityInterface::class => \VuFind\Db\Entity\AuthHash::class,
            \VuFind\Db\Entity\ChangeTrackerEntityInterface::class => \VuFind\Db\Entity\ChangeTracker::class,
            \VuFind\Db\Entity\CommentsEntityInterface::class => \VuFind\Db\Entity\Comments::class,
            \VuFind\Db\Entity\AuditEventEntityInterface::class => \VuFind\Db\Entity\AuditEvent::class,
            \VuFind\Db\Entity\ExternalSessionEntityInterface::class => \VuFind\Db\Entity\ExternalSession::class,
            \VuFind\Db\Entity\FeedbackEntityInterface::class => \VuFind\Db\Entity\Feedback::class,
            \VuFind\Db\Entity\LoginTokenEntityInterface::class => \VuFind\Db\Entity\LoginToken::class,
            \VuFind\Db\Entity\NoticeEntityInterface::class => \VuFind\Db\Entity\Notice::class,
            \VuFind\Db\Entity\NoticeTranslationEntityInterface::class => \VuFind\Db\Entity\NoticeTranslation::class,
            \VuFind\Db\Entity\OaiResumptionEntityInterface::class => \VuFind\Db\Entity\OaiResumption::class,
            \VuFind\Db\Entity\PaymentEntityInterface::class => \VuFind\Db\Entity\Payment::class,
            \VuFind\Db\Entity\PaymentFeeEntityInterface::class => \VuFind\Db\Entity\PaymentFee::class,
            \VuFind\Db\Entity\RatingsEntityInterface::class => \VuFind\Db\Entity\Ratings::class,
            \VuFind\Db\Entity\RecordEntityInterface::class => \VuFind\Db\Entity\Record::class,
            \VuFind\Db\Entity\ResourceEntityInterface::class => \VuFind\Db\Entity\Resource::class,
            \VuFind\Db\Entity\ResourceTagsEntityInterface::class => \VuFind\Db\Entity\ResourceTags::class,
            \VuFind\Db\Entity\SearchEntityInterface::class => \VuFind\Db\Entity\Search::class,
            \VuFind\Db\Entity\SessionEntityInterface::class => \VuFind\Db\Entity\Session::class,
            \VuFind\Db\Entity\ShortlinksEntityInterface::class => \VuFind\Db\Entity\Shortlinks::class,
            \VuFind\Db\Entity\TagsEntityInterface::class => \VuFind\Db\Entity\Tags::class,
            \VuFind\Db\Entity\UserEntityInterface::class => \VuFind\Db\Entity\User::class,
            \VuFind\Db\Entity\UserCardEntityInterface::class => \VuFind\Db\Entity\UserCard::class,
            \VuFind\Db\Entity\UserListEntityInterface::class => \VuFind\Db\Entity\UserList::class,
            \VuFind\Db\Entity\UserResourceEntityInterface::class => \VuFind\Db\Entity\UserResource::class,
        ],
    ],

    // Configuration for VuFind\Db\Service\PluginManager
    'db_service' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            \VuFind\Db\Service\AccessTokenServiceInterface::class => \VuFind\Db\Service\AccessTokenService::class,
            \VuFind\Db\Service\ApiKeyServiceInterface::class => \VuFind\Db\Service\ApiKeyService::class,
            \VuFind\Db\Service\AuthHashServiceInterface::class => \VuFind\Db\Service\AuthHashService::class,
            \VuFind\Db\Service\ChangeTrackerServiceInterface::class => \VuFind\Db\Service\ChangeTrackerService::class,
            \VuFind\Db\Service\CommentsServiceInterface::class => \VuFind\Db\Service\CommentsService::class,
            \VuFind\Db\Service\AuditEventServiceInterface::class => \VuFind\Db\Service\AuditEventService::class,
            \VuFind\Db\Service\ExternalSessionServiceInterface::class => \VuFind\Db\Service\ExternalSessionService::class,
            \VuFind\Db\Service\FeedbackServiceInterface::class => \VuFind\Db\Service\FeedbackService::class,
            \VuFind\Db\Service\LoginTokenServiceInterface::class => \VuFind\Db\Service\LoginTokenService::class,
            \VuFind\Db\Service\NoticeServiceInterface::class => \VuFind\Db\Service\NoticeService::class,
            \VuFind\Db\Service\OaiResumptionServiceInterface::class => \VuFind\Db\Service\OaiResumptionService::class,
            \VuFind\Db\Service\PaymentServiceInterface::class => \VuFind\Db\Service\PaymentService::class,
            \VuFind\Db\Service\PaymentFeeServiceInterface::class => \VuFind\Db\Service\PaymentFeeService::class,
            \VuFind\Db\Service\RatingsServiceInterface::class => \VuFind\Db\Service\RatingsService::class,
            \VuFind\Db\Service\RecordServiceInterface::class => \VuFind\Db\Service\RecordService::class,
            \VuFind\Db\Service\ResourceServiceInterface::class => \VuFind\Db\Service\ResourceService::class,
            \VuFind\Db\Service\ResourceTagsServiceInterface::class => \VuFind\Db\Service\ResourceTagsService::class,
            \VuFind\Db\Service\SearchServiceInterface::class => \VuFind\Db\Service\SearchService::class,
            \VuFind\Db\Service\SessionServiceInterface::class => \VuFind\Db\Service\SessionService::class,
            \VuFind\Db\Service\ShortlinksServiceInterface::class => \VuFind\Db\Service\ShortlinksService::class,
            \VuFind\Db\Service\TagServiceInterface::class => \VuFind\Db\Service\TagService::class,
            \VuFind\Db\Service\UserCardServiceInterface::class => \VuFind\Db\Service\UserCardService::class,
            \VuFind\Db\Service\UserListServiceInterface::class => \VuFind\Db\Service\UserListService::class,
            \VuFind\Db\Service\UserResourceServiceInterface::class => \VuFind\Db\Service\UserResourceService::class,
            \VuFind\Db\Service\UserServiceInterface::class => \VuFind\Db\Service\UserService::class,
            \VuFind\Auth\UserSessionPersistenceInterface::class => \VuFind\Db\Service\UserService::class,
        ],
    ],

    // Configuration for VuFind\Form\Handler\PluginManager
    'form_handler' => [
        'abstract_factories' => [
            \VuFind\Form\Handler\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'database' => \VuFind\Form\Handler\Database::class,
            'email' => \VuFind\Form\Handler\Email::class,
        ],
    ],

    // Configuration for VuFind\Hierarchy\Driver\PluginManager
    'hierarchy_driver' => [
        'abstract_factories' => [
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'Default' => \VuFind\Hierarchy\Driver\HierarchyDefault::class,
            'default' => \VuFind\Hierarchy\Driver\HierarchyDefault::class,
            'Flat' => \VuFind\Hierarchy\Driver\HierarchyFlat::class,
            'flat' => \VuFind\Hierarchy\Driver\HierarchyFlat::class,
            'Search2' => \VuFind\Hierarchy\Driver\HierarchySearch2::class,
            'search2' => \VuFind\Hierarchy\Driver\HierarchySearch2::class,
        ],
        'factories' => [
            \VuFind\Hierarchy\Driver\HierarchyDefault::class
                => \VuFind\Hierarchy\Driver\ConfigurationBasedFactory::class,
            \VuFind\Hierarchy\Driver\HierarchyFlat::class => \VuFind\Hierarchy\Driver\ConfigurationBasedFactory::class,
            \VuFind\Hierarchy\Driver\HierarchySearch2::class
                => \VuFind\Hierarchy\Driver\ConfigurationBasedFactory::class,
        ],
    ],

    // Configuration for VuFind\Hierarchy\TreeDataFormatter\PluginManager
    'hierarchy_treedataformatter' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'json' => \VuFind\Hierarchy\TreeDataFormatter\Json::class,
        ],
    ],

    // Configuration for VuFind\Hierarchy\TreeDataSource\PluginManager
    'hierarchy_treedatasource' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'Solr' => \VuFind\Hierarchy\TreeDataSource\Solr::class,
            'Search2' => \VuFind\Hierarchy\TreeDataSource\Search2::class,
        ],
    ],

    // Configuration for VuFind\Hierarchy\TreeRenderer\PluginManager
    'hierarchy_treerenderer' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'HTMLTree' => \VuFind\Hierarchy\TreeRenderer\HTMLTree::class,
            'htmltree' => \VuFind\Hierarchy\TreeRenderer\HTMLTree::class,
            // Keep jstree as an alias for legacy back-compatibility:
            'JSTree' => \VuFind\Hierarchy\TreeRenderer\HTMLTree::class,
            'jstree' => \VuFind\Hierarchy\TreeRenderer\HTMLTree::class,
        ],
    ],

    // Configuration for VuFind\IdentifierLinker\PluginManager
    'identifierlinker' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'BrowZine' => \VuFind\IdentifierLinker\BrowZine::class,
            'browzine' => \VuFind\IdentifierLinker\BrowZine::class,
            'Demo' => \VuFind\IdentifierLinker\Demo::class,
            'demo' => \VuFind\IdentifierLinker\Demo::class,
            'Unpaywall' => \VuFind\IdentifierLinker\Unpaywall::class,
            'unpaywall' => \VuFind\IdentifierLinker\Unpaywall::class,
        ],
    ],

    // Configuration for VuFind\ILS\Driver\PluginManager
    'ils_driver' => [
        'abstract_factories' => [
            \VuFind\ILS\Driver\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'aleph' => \VuFind\ILS\Driver\Aleph::class,
            'alma' => \VuFind\ILS\Driver\Alma::class,
            'amicus' => \VuFind\ILS\Driver\Amicus::class,
            'composeddriver' => \VuFind\ILS\Driver\ComposedDriver::class,
            'daia' => \VuFind\ILS\Driver\DAIA::class,
            'Demo' => \VuFind\ILS\Driver\Demo::class,
            'demo' => \VuFind\ILS\Driver\Demo::class,
            'evergreen' => \VuFind\ILS\Driver\Evergreen::class,
            'folio' => \VuFind\ILS\Driver\Folio::class,
            'genieplus' => \VuFind\ILS\Driver\GeniePlus::class,
            'horizon' => \VuFind\ILS\Driver\Horizon::class,
            'horizonxmlapi' => \VuFind\ILS\Driver\HorizonXMLAPI::class,
            'innovative' => \VuFind\ILS\Driver\Innovative::class,
            'koha' => \VuFind\ILS\Driver\Koha::class,
            'kohailsdi' => \VuFind\ILS\Driver\KohaILSDI::class,
            'koharest' => \VuFind\ILS\Driver\KohaRest::class,
            'multibackend' => \VuFind\ILS\Driver\MultiBackend::class,
            'newgenlib' => \VuFind\ILS\Driver\NewGenLib::class,
            'noils' => \VuFind\ILS\Driver\NoILS::class,
            'paia' => \VuFind\ILS\Driver\PAIA::class,
            'polaris' => \VuFind\ILS\Driver\Polaris::class,
            'sample' => \VuFind\ILS\Driver\Sample::class,
            'sierrarest' => \VuFind\ILS\Driver\SierraRest::class,
            'symphony' => \VuFind\ILS\Driver\Symphony::class,
            'unicorn' => \VuFind\ILS\Driver\Unicorn::class,
            'virtua' => \VuFind\ILS\Driver\Virtua::class,
            'voyager' => \VuFind\ILS\Driver\Voyager::class,
            'voyagerrestful' => \VuFind\ILS\Driver\VoyagerRestful::class,
            'xcncip2' => \VuFind\ILS\Driver\XCNCIP2::class,
        ],
        'factories' => [
            \VuFind\ILS\Driver\Alma::class => \VuFind\ILS\Driver\DriverWithDateConverterFactory::class,
            \VuFind\ILS\Driver\DAIA::class => \VuFind\ILS\Driver\DriverWithDateConverterFactory::class,
            \VuFind\ILS\Driver\Evergreen::class => \VuFind\ILS\Driver\DriverWithDateConverterFactory::class,
            \VuFind\ILS\Driver\Horizon::class => \VuFind\ILS\Driver\DriverWithDateConverterFactory::class,
            \VuFind\ILS\Driver\HorizonXMLAPI::class => \VuFind\ILS\Driver\DriverWithDateConverterFactory::class,
            \VuFind\ILS\Driver\Koha::class => \VuFind\ILS\Driver\DriverWithDateConverterFactory::class,
            \VuFind\ILS\Driver\KohaILSDI::class => \VuFind\ILS\Driver\DriverWithDateConverterFactory::class,
        ],
    ],

    // Configuration for VuFind\MetadataVocabulary\PluginManager
    'metadatavocabulary' => [
        'abstract_factories' => [
            \VuFind\MetadataVocabulary\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
        ],
    ],

    // Configuration for VuFind\OnlinePayment\Handler\PluginManager
    'onlinepayment_handler' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'Paytrail' => \VuFind\OnlinePayment\Handler\Paytrail::class,
            'paytrail' => \VuFind\OnlinePayment\Handler\Paytrail::class,
            'Stripe' => \VuFind\OnlinePayment\Handler\Stripe::class,
            'stripe' => \VuFind\OnlinePayment\Handler\Stripe::class,
            'Test' => \VuFind\OnlinePayment\Handler\Test::class,
            'test' => \VuFind\OnlinePayment\Handler\Test::class,
        ],
    ],

    // Configuration for VuFind\Recommend\PluginManager
    'recommend' => [
        'abstract_factories' => [
            \VuFind\Recommend\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'alphabrowselink' => \VuFind\Recommend\AlphaBrowseLink::class,
            'authorfacets' => \VuFind\Recommend\AuthorFacets::class,
            'authorinfo' => \VuFind\Recommend\AuthorInfo::class,
            'authorityrecommend' => \VuFind\Recommend\AuthorityRecommend::class,
            'catalogresults' => \VuFind\Recommend\CatalogResults::class,
            'channels' => \VuFind\Recommend\Channels::class,
            'collectionsidefacets' => \VuFind\Recommend\CollectionSideFacets::class,
            'consortialvufind' => \VuFind\Recommend\ConsortialVuFind::class,
            'consortialvufinddeferred' => \VuFind\Recommend\ConsortialVuFindDeferred::class,
            'databases' => \VuFind\Recommend\Databases::class,
            'doi' => \VuFind\Recommend\DOI::class,
            'dplaterms' => \VuFind\Recommend\DPLATerms::class,
            'edsresults' => \VuFind\Recommend\EDSResults::class,
            'edsresultsdeferred' => \VuFind\Recommend\EDSResultsDeferred::class,
            'epfresults' => \VuFind\Recommend\EPFResults::class,
            'epfresultsdeferred' => \VuFind\Recommend\EPFResultsDeferred::class,
            'europeanaresults' => \VuFind\Recommend\EuropeanaResults::class,
            'europeanaresultsdeferred' => \VuFind\Recommend\EuropeanaResultsDeferred::class,
            'expandfacets' => \VuFind\Recommend\ExpandFacets::class,
            'externalsearch' => \VuFind\Recommend\ExternalSearch::class,
            'facetcloud' => \VuFind\Recommend\FacetCloud::class,
            'favoritefacets' => \VuFind\Recommend\FavoriteFacets::class,
            'libguidesprofile' => \VuFind\Recommend\LibGuidesProfile::class,
            'libguidesresults' => \VuFind\Recommend\LibGuidesResults::class,
            'libguidesresultsdeferred' => \VuFind\Recommend\LibGuidesResultsDeferred::class,
            'libguidesazresults' => \VuFind\Recommend\LibGuidesAZResults::class,
            'libguidesazresultsdeferred' => \VuFind\Recommend\LibGuidesAZResultsDeferred::class,
            'libraryh3lp' => \VuFind\Recommend\Libraryh3lp::class,
            'mapselection' => \VuFind\Recommend\MapSelection::class,
            'proquestfsgresults' => \VuFind\Recommend\ProQuestFSGResults::class,
            'proquestfsgresultsdeferred' => \VuFind\Recommend\ProQuestFSGResultsDeferred::class,
            'sidefacets' => \VuFind\Recommend\SideFacets::class,
            'sidefacetsdeferred' => \VuFind\Recommend\SideFacetsDeferred::class,
            'openlibrarysubjects' => \VuFind\Recommend\OpenLibrarySubjects::class,
            'openlibrarysubjectsdeferred' => \VuFind\Recommend\OpenLibrarySubjectsDeferred::class,
            'pubdatevisajax' => \VuFind\Recommend\PubDateVisAjax::class,
            'randomrecommend' => \VuFind\Recommend\RandomRecommend::class,
            'recommendlinks' => \VuFind\Recommend\RecommendLinks::class,
            'removefilters' => \VuFind\Recommend\RemoveFilters::class,
            'resultgooglemapajax' => \VuFind\Recommend\Deprecated::class,
            'spellingsuggestions' => \VuFind\Recommend\SpellingSuggestions::class,
            'summonbestbets' => \VuFind\Recommend\SummonBestBets::class,
            'summonbestbetsdeferred' => \VuFind\Recommend\SummonBestBetsDeferred::class,
            'summondatabases' => \VuFind\Recommend\SummonDatabases::class,
            'summondatabasesdeferred' => \VuFind\Recommend\SummonDatabasesDeferred::class,
            'summonresults' => \VuFind\Recommend\SummonResults::class,
            'summonresultsdeferred' => \VuFind\Recommend\SummonResultsDeferred::class,
            'summontopics' => \VuFind\Recommend\SummonTopics::class,
            'switchquery' => \VuFind\Recommend\SwitchQuery::class,
            'switchtype' => \VuFind\Recommend\SwitchType::class,
            'topfacets' => \VuFind\Recommend\TopFacets::class,
            'visualfacets' => \VuFind\Recommend\VisualFacets::class,
            'webresults' => \VuFind\Recommend\WebResults::class,
            'worldcatidentities' => \VuFind\Recommend\Deprecated::class,
            'worldcatterms' => \VuFind\Recommend\Deprecated::class,
        ],
    ],

    // Configuration for VuFind\Record\FallbackLoader\PluginManager
    'record_fallbackloader' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'Solr' => \VuFind\Record\FallbackLoader\Solr::class,
            'Summon' => \VuFind\Record\FallbackLoader\Summon::class,
        ],
    ],

    // Configuration for VuFind\RecordDataFormatter\Specs\PluginManager
    'recorddataformatter_specs' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
        ],
    ],

    // Configuration for VuFind\RecordDriver\PluginManager
    'recorddriver' => [
        'abstract_factories' => [
            \VuFind\RecordDriver\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\RecordDriver\HierarchyDriverManagerInitializer::class,
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'BrowZine' => \VuFind\RecordDriver\BrowZine::class,
            'browzine' => \VuFind\RecordDriver\BrowZine::class,
            'EDS' => \VuFind\RecordDriver\EDS::class,
            'eds' => \VuFind\RecordDriver\EDS::class,
            'EIT' => \VuFind\RecordDriver\EIT::class,
            'eit' => \VuFind\RecordDriver\EIT::class,
            'EPF' => \VuFind\RecordDriver\EPF::class,
            'epf' => \VuFind\RecordDriver\EPF::class,
            'LibGuides' => \VuFind\RecordDriver\LibGuides::class,
            'libguides' => \VuFind\RecordDriver\LibGuides::class,
            'LibGuidesAZ' => \VuFind\RecordDriver\LibGuidesAZ::class,
            'libguidesaz' => \VuFind\RecordDriver\LibGuidesAZ::class,
            'Missing' => \VuFind\RecordDriver\Missing::class,
            'missing' => \VuFind\RecordDriver\Missing::class,
            'Pazpar2' => \VuFind\RecordDriver\Pazpar2::class,
            'pazpar2' => \VuFind\RecordDriver\Pazpar2::class,
            'Primo' => \VuFind\RecordDriver\Primo::class,
            'primo' => \VuFind\RecordDriver\Primo::class,
            'ProquestFSG' => \VuFind\RecordDriver\ProQuestFSG::class,
            'proquestfsg' => \VuFind\RecordDriver\ProQuestFSG::class,
            'Search2Default' => \VuFind\RecordDriver\Search2Default::class,
            'search2default' => \VuFind\RecordDriver\Search2Default::class,
            'SolrArchivesSpace' => \VuFind\RecordDriver\SolrArchivesSpace::class,
            'solrarchivesspace' => \VuFind\RecordDriver\SolrArchivesSpace::class,
            'SolrAuth' => \VuFind\RecordDriver\SolrAuthMarc::class, // legacy name
            'solrauth' => \VuFind\RecordDriver\SolrAuthMarc::class, // legacy name
            'SolrAuthDefault' => \VuFind\RecordDriver\SolrAuthDefault::class,
            'solrauthdefault' => \VuFind\RecordDriver\SolrAuthDefault::class,
            'SolrAuthMarc' => \VuFind\RecordDriver\SolrAuthMarc::class,
            'solrauthmarc' => \VuFind\RecordDriver\SolrAuthMarc::class,
            'SolrDefault' => \VuFind\RecordDriver\SolrDefault::class,
            'solrdefault' => \VuFind\RecordDriver\SolrDefault::class,
            'SolrMarc' => \VuFind\RecordDriver\SolrMarc::class,
            'solrmarc' => \VuFind\RecordDriver\SolrMarc::class,
            'SolrMarcRemote' => \VuFind\RecordDriver\SolrMarcRemote::class,
            'solrmarcremote' => \VuFind\RecordDriver\SolrMarcRemote::class,
            'SolrOverdrive' => \VuFind\RecordDriver\SolrOverdrive::class,
            'solroverdrive' => \VuFind\RecordDriver\SolrOverdrive::class,
            'SolrQdc' => \VuFind\RecordDriver\SolrQdc::class,
            'solrqdc' => \VuFind\RecordDriver\SolrQdc::class,
            'SolrReserves' => \VuFind\RecordDriver\SolrReserves::class,
            'solrreserves' => \VuFind\RecordDriver\SolrReserves::class,
            'SolrWeb' => \VuFind\RecordDriver\SolrWeb::class,
            'solrweb' => \VuFind\RecordDriver\SolrWeb::class,
            'Summon' => \VuFind\RecordDriver\Summon::class,
            'summon' => \VuFind\RecordDriver\Summon::class,
            'WorldCat2' => \VuFind\RecordDriver\WorldCat2::class,
            'worldcat2' => \VuFind\RecordDriver\WorldCat2::class,
        ],
        'delegators' => [
            \VuFind\RecordDriver\SolrMarc::class => [\VuFind\RecordDriver\IlsAwareDelegatorFactory::class],
            \VuFind\RecordDriver\SolrMarcRemote::class => [\VuFind\RecordDriver\IlsAwareDelegatorFactory::class],
            \VuFind\RecordDriver\EDS::class => [\VuFind\RecordDriver\IlsAwareDelegatorFactory::class],
        ],
        'factories' => [
            \VuFind\RecordDriver\EIT::class => \VuFind\RecordDriver\NameBasedConfigFactory::class,
            \VuFind\RecordDriver\Pazpar2::class => \VuFind\RecordDriver\NameBasedConfigFactory::class,
            \VuFind\RecordDriver\Primo::class => \VuFind\RecordDriver\NameBasedConfigFactory::class,
            \VuFind\RecordDriver\SolrAuthDefault::class => \VuFind\RecordDriver\SolrDefaultWithoutSearchServiceFactory::class,
            \VuFind\RecordDriver\SolrAuthMarc::class => \VuFind\RecordDriver\SolrDefaultWithoutSearchServiceFactory::class,
            \VuFind\RecordDriver\SolrReserves::class => \VuFind\RecordDriver\SolrDefaultWithoutSearchServiceFactory::class,
            \VuFind\RecordDriver\WorldCat2::class => \VuFind\RecordDriver\NameBasedConfigFactory::class,
        ],
    ],

    // Configuration for VuFind\RecordTab\PluginManager
    'recordtab' => [
        'abstract_factories' => [
            \VuFind\RecordTab\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'channels' => \VuFind\RecordTab\Channels::class,
            'collectionhierarchytree' => \VuFind\RecordTab\CollectionHierarchyTree::class,
            'collectionlist' => \VuFind\RecordTab\CollectionList::class,
            'componentparts' => \VuFind\RecordTab\ComponentParts::class,
            'description' => \VuFind\RecordTab\Description::class,
            'excerpt' => \VuFind\RecordTab\Excerpt::class,
            'formats' => \VuFind\RecordTab\Formats::class,
            'hierarchytree' => \VuFind\RecordTab\HierarchyTree::class,
            'holdingsils' => \VuFind\RecordTab\HoldingsILS::class,
            'holdingsworldcat2' => \VuFind\RecordTab\HoldingsWorldCat2::class,
            'map' => \VuFind\RecordTab\Map::class,
            'preview' => \VuFind\RecordTab\Preview::class,
            'reviews' => \VuFind\RecordTab\Reviews::class,
            'search2collectionlist' => \VuFind\RecordTab\Search2CollectionList::class,
            'staffviewarray' => \VuFind\RecordTab\StaffViewArray::class,
            'staffviewmarc' => \VuFind\RecordTab\StaffViewMARC::class,
            'staffviewoverdrive' => \VuFind\RecordTab\StaffViewOverdrive::class,
            'toc' => \VuFind\RecordTab\TOC::class,
            'usercomments' => \VuFind\RecordTab\UserComments::class,
            'versions' => \VuFind\RecordTab\Versions::class,
            // Legacy backward compatibility:
            'similaritemscarousel' => \VuFind\RecordTab\Channels::class,
        ],
    ],

    // Configuration for VuFind\Related\PluginManager
    'related' => [
        'abstract_factories' => [
            \VuFind\Related\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'channels' => \VuFind\Related\Channels::class,
            'bookplate' => \VuFind\Related\Bookplate::class,
            'editions' => \VuFind\Related\Deprecated::class,
            'morebyauthorsolr' => \VuFind\Related\MoreByAuthorSolr::class,
            'similar' => \VuFind\Related\Similar::class,
            'worldcateditions' => \VuFind\Related\Deprecated::class,
            'worldcat2similar' => \VuFind\Related\WorldCat2Similar::class,
        ],
    ],

    // Configuration for VuFind\Resolver\Driver\PluginManager
    'resolver_driver' => [
        'abstract_factories' => [
            \VuFind\Resolver\Driver\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            '360link' => \VuFind\Resolver\Driver\Threesixtylink::class,
            'alma' => \VuFind\Resolver\Driver\Alma::class,
            'demo' => \VuFind\Resolver\Driver\Demo::class,
            'ezb' => \VuFind\Resolver\Driver\Jop::class,
            'jop' => \VuFind\Resolver\Driver\Jop::class,
            'linkiq' => \VuFind\Resolver\Driver\LinkIq::class,
            'sfx' => \VuFind\Resolver\Driver\Sfx::class,
            'redi' => \VuFind\Resolver\Driver\Redi::class,
            'threesixtylink' => \VuFind\Resolver\Driver\Threesixtylink::class,
            'generic' => \VuFind\Resolver\Driver\Generic::class,
            'other' => \VuFind\Resolver\Driver\Generic::class,
        ],
        'factories' => [
            \VuFind\Resolver\Driver\Threesixtylink::class => \VuFind\Resolver\Driver\DriverWithHttpClientFactory::class,
            \VuFind\Resolver\Driver\Sfx::class => \VuFind\Resolver\Driver\DriverWithHttpClientFactory::class,
            \VuFind\Resolver\Driver\Redi::class => \VuFind\Resolver\Driver\DriverWithHttpClientFactory::class,
        ],
    ],

    // Configuration for VuFind\Role\PermissionProvider\PluginManager
    'role_permissionprovider' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'insecureCookie' => \VuFind\Role\PermissionProvider\InsecureCookie::class,
            'ipRange' => \VuFind\Role\PermissionProvider\IpRange::class,
            'ipRegEx' => \VuFind\Role\PermissionProvider\IpRegEx::class,
            'role' => \VuFind\Role\PermissionProvider\Role::class,
            'serverParam' => \VuFind\Role\PermissionProvider\ServerParam::class,
            'sessionKey' => \VuFind\Role\PermissionProvider\SessionKey::class,
            'shibboleth' => \VuFind\Role\PermissionProvider\Shibboleth::class,
            'user' => \VuFind\Role\PermissionProvider\User::class,
            'username' => \VuFind\Role\PermissionProvider\Username::class,
        ],
    ],

    // Configuration for VuFind\Search\Backend\PluginManager
    'search_backend' => [
        'abstract_factories' => [
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            // Allow Solr core names to be used as aliases for services:
            'authority' => 'SolrAuth',
            'biblio' => 'Solr',
            'reserves' => 'SolrReserves',
            // Legacy:
            'VuFind' => 'Solr',
            'WorldCat' => 'WorldCat2',
        ],
        'factories' => [
            'Blender' => \VuFind\Search\Factory\BlenderBackendFactory::class,
            'Blender2' => \VuFind\Search\Factory\Blender2BackendFactory::class,
            'BrowZine' => \VuFind\Search\Factory\BrowZineBackendFactory::class,
            'EDS' => \VuFind\Search\Factory\EdsBackendFactory::class,
            'EIT' => \VuFind\Search\Factory\EITBackendFactory::class,
            'EPF' => \VuFind\Search\Factory\EPFBackendFactory::class,
            'LibGuides' => \VuFind\Search\Factory\LibGuidesBackendFactory::class,
            'LibGuidesAZ' => \VuFind\Search\Factory\LibGuidesAZBackendFactory::class,
            'Pazpar2' => \VuFind\Search\Factory\Pazpar2BackendFactory::class,
            'Primo' => \VuFind\Search\Factory\PrimoBackendFactory::class,
            'ProQuestFSG' => \VuFind\Search\Factory\ProQuestFSGBackendFactory::class,
            'Search2' => \VuFind\Search\Factory\Search2BackendFactory::class,
            'Search2Collection' => \VuFind\Search\Factory\Search2BackendFactory::class,
            'Solr' => \VuFind\Search\Factory\SolrDefaultBackendFactory::class,
            'SolrAuth' => \VuFind\Search\Factory\SolrAuthBackendFactory::class,
            'SolrReserves' => \VuFind\Search\Factory\SolrReservesBackendFactory::class,
            'SolrWeb' => \VuFind\Search\Factory\SolrWebBackendFactory::class,
            'Summon' => \VuFind\Search\Factory\SummonBackendFactory::class,
            'WorldCat2' => \VuFind\Search\Factory\WorldCat2BackendFactory::class,
        ],
    ],

    // Configuration for VuFind\Search\Explanation\PluginManager
    'search_explanation' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'Solr' => \VuFind\Search\Solr\Explanation::class,
            'Search2' => \VuFind\Search\Search2\Explanation::class,
        ],
        'factories' => [
            \VuFind\Search\Solr\Explanation::class => \VuFind\Search\Explanation\ExplanationFactory::class,
            \VuFind\Search\Search2\Explanation::class => \VuFind\Search\Explanation\ExplanationFactory::class,
        ],
    ],

    // Configuration for VuFind\Search\FacetCache\PluginManager
    'search_facetcache' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'Search2' => \VuFind\Search\Search2\FacetCache::class,
            'search2' => \VuFind\Search\Search2\FacetCache::class,
            'Solr' => \VuFind\Search\Solr\FacetCache::class,
            'solr' => \VuFind\Search\Solr\FacetCache::class,
            'Summon' => \VuFind\Search\Summon\FacetCache::class,
            'summon' => \VuFind\Search\Summon\FacetCache::class,
        ],
    ],

    // Configuration for VuFind\Search\Options\PluginManager
    'search_options' => [
        'abstract_factories' => [
            \VuFind\Search\Options\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'blender' => \VuFind\Search\Blender\Options::class,
            'browzine' => \VuFind\Search\BrowZine\Options::class,
            'combined' => \VuFind\Search\Combined\Options::class,
            'eds' => \VuFind\Search\EDS\Options::class,
            'eit' => \VuFind\Search\EIT\Options::class,
            'epf' => \VuFind\Search\EPF\Options::class,
            'emptyset' => \VuFind\Search\EmptySet\Options::class,
            'favorites' => \VuFind\Search\Favorites\Options::class,
            'libguides' => \VuFind\Search\LibGuides\Options::class,
            'libguidesaz' => \VuFind\Search\LibGuidesAZ\Options::class,
            'mixedlist' => \VuFind\Search\MixedList\Options::class,
            'pazpar2' => \VuFind\Search\Pazpar2\Options::class,
            'primo' => \VuFind\Search\Primo\Options::class,
            'proquestfsg' => \VuFind\Search\ProQuestFSG\Options::class,
            'search2' => \VuFind\Search\Search2\Options::class,
            'search2collection' => \VuFind\Search\Search2\Options::class,
            'solr' => \VuFind\Search\Solr\Options::class,
            'solrauth' => \VuFind\Search\SolrAuth\Options::class,
            'solrauthor' => \VuFind\Search\SolrAuthor\Options::class,
            'solrauthorfacets' => \VuFind\Search\SolrAuthorFacets\Options::class,
            'solrcollection' => \VuFind\Search\SolrCollection\Options::class,
            'solrreserves' => \VuFind\Search\SolrReserves\Options::class,
            'solrweb' => \VuFind\Search\SolrWeb\Options::class,
            'summon' => \VuFind\Search\Summon\Options::class,
            'tags' => \VuFind\Search\Tags\Options::class,
            'worldcat' => \VuFind\Search\WorldCat\Options::class,
            'worldcat2' => \VuFind\Search\WorldCat2\Options::class,
        ],
    ],

    // Configuration for VuFind\Search\Params\PluginManager
    'search_params' => [
        'abstract_factories' => [
            \VuFind\Search\Params\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'blender' => \VuFind\Search\Blender\Params::class,
            'blender2' => \VuFind\Search\Blender2\Params::class,
            'browzine' => \VuFind\Search\BrowZine\Params::class,
            'combined' => \VuFind\Search\Combined\Params::class,
            'eds' => \VuFind\Search\EDS\Params::class,
            'eit' => \VuFind\Search\EIT\Params::class,
            'epf' => \VuFind\Search\EPF\Params::class,
            'emptyset' => \VuFind\Search\EmptySet\Params::class,
            'favorites' => \VuFind\Search\Favorites\Params::class,
            'libguides' => \VuFind\Search\LibGuides\Params::class,
            'libguidesaz' => \VuFind\Search\LibGuidesAZ\Params::class,
            'mixedlist' => \VuFind\Search\MixedList\Params::class,
            'pazpar2' => \VuFind\Search\Pazpar2\Params::class,
            'primo' => \VuFind\Search\Primo\Params::class,
            'proquestfsg' => \VuFind\Search\ProQuestFSG\Params::class,
            'search2' => \VuFind\Search\Search2\Params::class,
            'solr' => \VuFind\Search\Solr\Params::class,
            'solrauth' => \VuFind\Search\SolrAuth\Params::class,
            'solrauthor' => \VuFind\Search\SolrAuthor\Params::class,
            'solrauthorfacets' => \VuFind\Search\SolrAuthorFacets\Params::class,
            'solrcollection' => \VuFind\Search\SolrCollection\Params::class,
            'solrreserves' => \VuFind\Search\SolrReserves\Params::class,
            'solrweb' => \VuFind\Search\SolrWeb\Params::class,
            'summon' => \VuFind\Search\Summon\Params::class,
            'tags' => \VuFind\Search\Tags\Params::class,
            'worldcat' => \VuFind\Search\WorldCat\Params::class,
            'worldcat2' => \VuFind\Search\WorldCat2\Params::class,
        ],
    ],

    // Configuration for VuFind\Search\Results\PluginManager
    'search_results' => [
        'abstract_factories' => [
            \VuFind\Search\Results\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'blender' => \VuFind\Search\Blender\Results::class,
            'blender2' => \VuFind\Search\Blender2\Results::class,
            'browzine' => \VuFind\Search\BrowZine\Results::class,
            'combined' => \VuFind\Search\Combined\Results::class,
            'eds' => \VuFind\Search\EDS\Results::class,
            'eit' => \VuFind\Search\EIT\Results::class,
            'epf' => \VuFind\Search\EPF\Results::class,
            'emptyset' => \VuFind\Search\EmptySet\Results::class,
            'favorites' => \VuFind\Search\Favorites\Results::class,
            'libguides' => \VuFind\Search\LibGuides\Results::class,
            'libguidesaz' => \VuFind\Search\LibGuidesAZ\Results::class,
            'mixedlist' => \VuFind\Search\MixedList\Results::class,
            'pazpar2' => \VuFind\Search\Pazpar2\Results::class,
            'primo' => \VuFind\Search\Primo\Results::class,
            'proquestfsg' => \VuFind\Search\ProQuestFSG\Results::class,
            'search2' => \VuFind\Search\Search2\Results::class,
            'search2collection' => \VuFind\Search\Search2Collection\Results::class,
            'solr' => \VuFind\Search\Solr\Results::class,
            'solrauth' => \VuFind\Search\SolrAuth\Results::class,
            'solrauthor' => \VuFind\Search\SolrAuthor\Results::class,
            'solrauthorfacets' => \VuFind\Search\SolrAuthorFacets\Results::class,
            'solrcollection' => \VuFind\Search\SolrCollection\Results::class,
            'solrreserves' => \VuFind\Search\SolrReserves\Results::class,
            'solrweb' => \VuFind\Search\SolrWeb\Results::class,
            'summon' => \VuFind\Search\Summon\Results::class,
            'tags' => \VuFind\Search\Tags\Results::class,
            'worldcat' => \VuFind\Search\WorldCat\Results::class,
            'worldcat2' => \VuFind\Search\WorldCat2\Results::class,
        ],
    ],

    // Configuration for VuFind\Section\Plugin\PluginManager
    'section_plugin' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        // These objects are not meant to be shared; build a new one every time!
        'shared_by_default' => false,
        'aliases' => [
            'accountMenu' => \VuFind\Navigation\AccountMenu::class,
            'adminMenu' => \VuFind\Navigation\AdminMenu::class,
            'footerMenu' => \VuFind\Navigation\FooterMenu::class,
            'headerBar' => \VuFind\Navigation\HeaderBar::class,
            'siteMap' => \VuFind\Navigation\SiteMap::class,
            // Reserved for future plugins.
            // 'container' => \VuFind\Navigation\Container::class,
            // 'tabs' => \VuFind\Navigation\Tabs::class,
        ],
    ],

    // Configuration for VuFind\Session\PluginManager
    'session' => [
        'abstract_factories' => [
            \VuFind\Session\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'database' => \VuFind\Session\Database::class,
            'file' => \VuFind\Session\File::class,
            'memcache' => \VuFind\Session\Memcache::class,
            'redis' => \VuFind\Session\Redis::class,
            // for legacy 1.x compatibility
            'filesession' => \VuFind\Session\File::class,
            'memcachesession' => \VuFind\Session\Memcache::class,
            'mysqlsession' => \VuFind\Session\Database::class,
        ],
        'delegators' => [
            \VuFind\Session\Database::class => [\VuFind\Session\SecureDelegatorFactory::class],
            \VuFind\Session\File::class => [\VuFind\Session\SecureDelegatorFactory::class],
            \VuFind\Session\Memcache::class => [\VuFind\Session\SecureDelegatorFactory::class],
            \VuFind\Session\Redis::class => [\VuFind\Session\SecureDelegatorFactory::class],
        ],
    ],

    // Configuration for VuFind\Sitemap\PluginManager
    'sitemap' => [
        'abstract_factories' => [
            \VuFind\Sitemap\PluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'ContentPages' => \VuFind\Sitemap\Plugin\ContentPages::class,
            'Index' => \VuFind\Sitemap\Plugin\Index::class,
            'StartPage' => \VuFind\Sitemap\Plugin\StartPage::class,
        ],
    ],

    // Configuration for VuFind\UrlShortener\PluginManager
    'urlshortener' => [
        'abstract_factories' => [
            \VuFind\ServiceManager\AbstractPluginFactory::class,
        ],
        'initializers' => [
            \VuFind\ServiceManager\ServiceInitializer::class,
        ],
        'aliases' => [
            'none' => \VuFind\UrlShortener\None::class,
            'database' => \VuFind\UrlShortener\Database::class,
        ],
    ],
];
