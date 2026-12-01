# Threat model

## What this project does and where untrusted input enters

VuFind is a discovery layer for libraries: a PHP web application (Laminas
components, Doctrine ORM) which searches a Solr index, shows records and lets
patrons use their library account (loans, holds, fines) through the library
system. A typical installation is reachable from the whole Internet, and most
of it is used without logging in.

Untrusted input:

- **HTTP requests of anonymous visitors.** Everything under the base URL
  (`/vufind` in the image): searches (the query, filters and other parameters
  end up in Solr requests), record pages, the AJAX handlers (`/AJAX/JSON`), the
  REST API (`/api/v1`), cover images and QR codes, short links, feedback forms,
  mailing or exporting a record, the cart, the alphabetic browse and, where it
  is switched on, the OAI-PMH server.
- **Requests of logged-in users.** Account creation, login, password recovery,
  login tokens ("remember me"), the profile, favorites and lists (which can be
  made public), tags, comments, ratings, saved searches with scheduled alert
  mails, library cards and everything which is passed on to the library system
  (holds, renewals, requests). Any visitor can create an account in the default
  configuration, so this is hardly more trusted than the first group.
- **Authentication from outside.** VuFind can authenticate against a database,
  LDAP, Shibboleth, OpenID Connect, Facebook, SIP2, the library system, and by
  mailed login links. It can also act as an OAuth2/OpenID Connect provider
  (`module/VuFind/src/VuFind/Action/OAuth2`).
- **Record metadata.** The records in the index come from publishers, other
  libraries and OAI-PMH harvests. The operator loads them, but does not write
  them. Their fields are shown in pages, used in links and passed to other
  services.
- **Answers of other services**: library systems, external search services
  (Summon, EDS, Primo, WorldCat, LibGuides and others) and cover providers.
  The operator chooses them, so they are more trusted than visitors, but their
  content still must not be able to run script in a visitor's browser.
- **Requests which VuFind makes on behalf of a visitor**: loading cover images
  from other servers, proxying, URL shortening. A visitor must not be able to
  choose where the server connects to.

Trusted: the configuration (`config/vufind`, `$VUFIND_LOCAL_DIR/config`), the
themes and templates, the command line tools (`util/`, `harvest/`, `import/`,
`public/index.php` on the console) and whoever can run or edit them. Users
with the `access.AdminModule` permission are trusted with what the admin
module offers, but not with more than that.

Solr and the database are assumed not to be reachable from outside (they listen
on localhost or are behind a firewall). Something which needs direct access to
their ports is not a finding. A request to VuFind which makes Solr or the
database do something unintended is one.

## Components that matter most / least

Most important:

- `module/VuFind/src/VuFind`: the actions (`Action/`), AJAX handlers
  (`AjaxHandler/`), authentication (`Auth/`), permissions (`Role/`), sessions,
  the cover loader (`Cover/`), the database layer (`Db/`), record drivers and
  the code which builds Solr requests (also `module/VuFindSearch`).
- `module/VuFindApi`: the REST API.
- `themes/root`, `themes/bootstrap5` and `themes/sandal5`: templates and
  JavaScript, that is, the escaping of everything shown to a visitor, and the
  Content Security Policy (`config/vufind/contentsecuritypolicy.ini`).
- `module/VuFindAdmin`: off by default and behind a permission, but in scope.

Less important, but in scope:

- The drivers for specific library systems (`module/VuFind/src/VuFind/ILS/Driver`).
  They cannot be run in the image, because the library systems are missing, so
  only reading the code is possible.
- The installer and upgrader (`Action/Install`, `Action/Upgrade`). Anything
  which works with `autoConfigure = false` counts in full.
- The import and harvest tools, which the operator runs on data of others
  (MARC and XML records, XSLT in `import/`).

Out of scope: third-party code (`vendor/`, `node_modules/`, `solr/vendor/` and
the libraries copied into `themes/*/js/vendor`), unless VuFind uses it in an
unsafe way; `module/VuFindDevTools`, which is for development only; the
example themes; `tests/` and the test fixtures.

## How to exercise it

The comment at the top of `.oss-scanner/Dockerfile` describes the image. In
short:

- `vufind-start` starts MariaDB, Solr and Apache; `vufind-stop` stops them.
  The site is at `http://localhost/vufind`, Solr at `http://localhost:8983/solr`.
- Accounts: `admin` (may use `/vufind/Admin`), `alice` and `bob`. The password
  is the username followed by `-password`. Two ordinary users are there to
  check that one cannot reach what belongs to the other.
- The library system is the Demo driver: any catalog username and password is
  accepted, and loans, holds and fines are invented.
- The index holds the test records of `tests/data`. More can be added with
  `./import-marc.sh <file>` followed by `vufind-start`.
- The search and record API (`/vufind/api/v1`) is open to everyone, and
  password recovery by mail is switched on. Both are off in the default
  configuration, but common on real sites.
- Mails are not sent, but written to `/var/log/vufind/mail.log` (the codes
  for password recovery are in there). Errors are in `/var/log/vufind/vufind.log` and
  `/var/log/apache2/error.log`.
- The configuration in use is `/src/local/config/vufind/`. A file there
  replaces the file of the same name in `/src/config/vufind/`; to change a
  setting in a file which is not there yet, copy it first. Changes take effect
  with the next request. Features which are off by default (the OAI-PMH server,
  API keys, other authentication methods, the OAuth2 server) can be switched
  on this way.
- `vufind-phpunit --testsuite AllUnitTests` runs the unit tests,
  `vufind-phpunit --filter <name>` a single one. Nearly all integration tests
  skip themselves, because they need VuFind's test installation and a browser.
- `php public/index.php` lists the console commands.

## How you rate severity

- **Critical**: without an account or with a self-registered one: running code
  or commands on the server, SQL injection, reading files or configuration of
  the server (database password, credentials of the library system), logging in
  as another user or taking over an account.
- **High**: reading or changing another user's personal data (loans, fines,
  requests, private lists, saved searches, stored library card credentials);
  getting the admin permission; stored cross-site scripting which an anonymous
  or ordinary user can plant; server-side request forgery which shows the
  answer or reaches internal services with an effect.
- **Medium**: reflected cross-site scripting; cross-site scripting through
  record metadata or the answers of configured services; cross-site request
  forgery which changes data; blind server-side request forgery; open
  redirects; a single cheap request which takes the site down.
- **Low**: everything which needs the admin permission, a setting which the
  documentation warns against, or an unusual configuration; missing hardening.

## Anything to leave alone

- Behavior which needs `autoConfigure = true`, `debug = true` or
  `VUFIND_ENV=development`: these are for installation and development and are
  documented as unsafe on a public site.
- The Demo and Sample library system drivers and the SimulatedSSO
  authentication: they are for demonstration and tests.
- The passwords and settings which exist only in this image.
- Slow searches and other load problems which need many requests. Rate
  limiting (`config/vufind/RateLimiter.yaml`) and the web server are the
  operator's job.
- Known vulnerabilities of dependencies without a way to reach them through
  VuFind.
