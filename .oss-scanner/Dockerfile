# syntax=docker/dockerfile:1
# OSS Scanner build for VuFind (https://github.com/vufind-org/vufind).
#
# VuFind is a discovery layer for libraries: a PHP web application which searches a Solr index and
# talks to library systems. This Dockerfile installs it the way the Vagrantfile of the repository
# does, on distribution packages (here Debian 13 with PHP 8.4): Apache with mod_php, MariaDB, and
# the Solr version which VuFind's build pins.
#
# The scanner (https://github.com/anthropics/oss-scanner) builds this file with the repository as
# build context and removes the network afterwards, so everything is fetched and set up here:
#
#   /src                   the checkout (VUFIND_HOME), owned by root like a production install, with
#                          the Composer dependencies (including the development ones for PHPUnit),
#                          the Node.js build dependencies and Solr (solr/vendor)
#   /src/local             the local settings directory (VUFIND_LOCAL_DIR) made by install.php
#   /var/log/vufind        vufind.log (errors) and mail.log (every mail VuFind would have sent)
#
# There is no init system in the container. `vufind-start` starts MariaDB, Solr and Apache, and
# `vufind-stop` stops them. The site is then at http://localhost/vufind and Solr at
# http://localhost:8983/solr (cores biblio, authority, website, reserves).
#
# Configuration, where it differs from the defaults in config/vufind:
#   - The installer is switched off ([System] autoConfigure = false), as on a production site.
#   - Accounts are local ([Authentication] method = Database, the default). Three exist; the
#     password of each is "<username>-password":
#       admin   may use the admin module (/vufind/Admin), which is switched on for this user only
#       alice   ordinary user
#       bob     ordinary user
#   - The library system is the Demo driver, which invents holdings, loans, fines and requests and
#     accepts any catalog username and password. No real library system is involved.
#   - The search and record API (/vufind/api/v1, described at /vufind/swagger-ui) is open to
#     everyone. By default nobody has the permissions for it.
#   - Password recovery by mail is switched on ([Authentication] recover_password = true).
#   - Mail is not sent ([Mail] testOnly = true). The messages are in /var/log/vufind/mail.log.
#   - The database is `vufind` on the local MariaDB (user vufind, password vufind-password; root
#     connects through the Unix socket without a password).
#   - The index holds the test records of the repository (tests/data).
#
# Tests: `vufind-phpunit` runs PHPUnit with VuFind's configuration (module/VuFind/tests), for
# example `vufind-phpunit --testsuite AllUnitTests`. Nearly all integration tests skip themselves:
# they need the test installation which `phing startup` makes, and a browser, which the image
# does not have.
FROM docker.io/library/debian:trixie-slim

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    VUFIND_HOME=/src \
    VUFIND_LOCAL_DIR=/src/local

# The PHP extensions are those which the Vagrantfile installs, and zip for Composer. Java runs
# Solr, the MARC import (SolrMarc) and the browse index build. lsof and ps (procps) are used by
# Solr's start script.
RUN apt-get update && apt-get install -y --no-install-recommends \
      ca-certificates curl git unzip procps lsof \
      apache2 libapache2-mod-php php-cli php-curl php-gd php-intl php-ldap php-mbstring php-mysql \
      php-soap php-xml php-zip composer \
      mariadb-server mariadb-client default-jre-headless \
    && rm -rf /var/lib/apt/lists/*

# OPcache picks up edited files immediately so a candidate patch can be checked straight away.
RUN PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')" \
    && printf 'opcache.validate_timestamps=1\nopcache.revalidate_freq=0\n' \
         > "/etc/php/${PHP_VER}/apache2/conf.d/99-oss-scanner.ini" \
    && printf 'opcache.validate_timestamps=1\nopcache.revalidate_freq=0\n' \
         > "/etc/php/${PHP_VER}/cli/conf.d/99-oss-scanner.ini"

# package.json needs a newer Node.js than Debian has (engines: node >= 22.13), for eslint and the
# Sass build. It is only a build and test tool; nothing of it is served.
COPY --from=docker.io/library/node:22-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=docker.io/library/node:22-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && node --version && npm --version

# Apache loads the configuration which install.php writes (below), as the installer suggests.
# Solr gets its own user, because it refuses to run as root.
RUN a2enmod rewrite \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && ln -s /src/local/httpd-vufind.conf /etc/apache2/conf-enabled/vufind.conf \
    && useradd --system --home-dir /src/solr --shell /usr/sbin/nologin solr \
    && install -d -o www-data -g www-data /var/log/vufind

# Helpers:
#   vufind-start     gives Solr's data back to the solr user and the web cache back to www-data
#                    (files which root creates there, for example with an import, would otherwise
#                    block the services), then starts MariaDB, Solr and Apache and waits until they
#                    answer. Safe to run again.
#   vufind-stop      stops all three.
#   vufind-phpunit   PHPUnit with VuFind's phpunit.xml (as www-data, matching Apache). Some tests
#                    write into the checkout, so it first gives www-data the test directories and
#                    the cache directory of HTML Purifier.
COPY --chmod=0755 <<'EOF' /usr/local/bin/vufind-start
#!/bin/sh
set -e
install -d -o mysql -g mysql /run/mysqld
install -d -o solr -g solr /run/solr
chown -R solr:solr /src/solr/vufind
chown -R www-data:www-data /src/local/cache /var/log/vufind
db_ping() { mariadb-admin ping --silent >/dev/null 2>&1; }
db_ping || (mariadbd-safe >/dev/null 2>&1 &)
until db_ping; do sleep 0.5; done
solr_ping() { curl -fsS -o /dev/null http://localhost:8983/solr/biblio/admin/ping 2>/dev/null; }
solr_ping || setpriv --reuid=solr --regid=solr --init-groups \
  env HOME=/src/solr SOLR_PID_DIR=/run/solr SOLR_ULIMIT_CHECKS=false /src/solr.sh start
until solr_ping; do sleep 0.5; done
# Only running processes count: without an init system, a stopped Apache can remain as a zombie.
pgrep -r R,S,D -x apache2 >/dev/null || apachectl start
EOF
COPY --chmod=0755 <<'EOF' /usr/local/bin/vufind-stop
#!/bin/sh
apachectl stop 2>/dev/null
setpriv --reuid=solr --regid=solr --init-groups \
  env HOME=/src/solr SOLR_PID_DIR=/run/solr /src/solr.sh stop >/dev/null 2>&1
mariadb-admin shutdown 2>/dev/null
true
EOF
COPY --chmod=0755 <<'EOF' /usr/local/bin/vufind-phpunit
#!/bin/sh
chown -R www-data:www-data /src/module/*/tests \
  /src/vendor/ezyang/htmlpurifier/library/HTMLPurifier/DefinitionCache/Serializer
cd /src/module/VuFind/tests && exec setpriv --reuid=www-data --regid=www-data --init-groups \
  env HOME=/tmp /src/vendor/bin/phpunit "$@"
EOF

# scanner contract: the checkout lives inside the image, at /src
COPY . /src
WORKDIR /src

# The PHP dependencies, as VuFind's CI installs them. Composer's post-install step downloads the
# Solr version named in build.xml into solr/vendor and copies Swagger UI into public/. Then the
# Node.js dependencies, through Composer as in CI. The Solr archive is not needed once unpacked.
RUN composer install --no-progress \
    && composer run install-build-deps \
    && rm -rf downloads /root/.composer /root/.cache /root/.npm \
    && chown -R solr:solr solr/vendor solr/vufind

# Install VuFind: install.php writes the Apache configuration and the import settings into
# /src/local. The local configuration is a copy of the defaults with the changes listed at the top
# of this file. A setting which the copy does not contain afterwards fails the build: that means
# the default configuration has changed and the sed expression has to follow.
RUN <<'EOF'
#!/bin/bash
set -euo pipefail
php install.php --non-interactive --no-apache-help
sed -E \
  -e 's|^(url +=) http://library\.myuniversity\.edu/vufind$|\1 http://localhost/vufind|' \
  -e 's|^autoConfigure = true$|autoConfigure = false|' \
  -e 's|^admin_enabled = false$|admin_enabled = true|' \
  -e 's|^(driver +=) Sample$|\1 Demo|' \
  -e 's|^(database +=) mysql://root@localhost/vufind$|\1 mysql://vufind:vufind-password@localhost/vufind|' \
  -e 's|^recover_password = false$|recover_password = true|' \
  -e 's|^;testOnly = true$|testOnly = true|' \
  -e 's|^;message_log = /tmp/emails\.log$|message_log = /var/log/vufind/mail.log|' \
  -e 's|^;(file +=) /var/log/vufind\.log:alert,error,notice,debug$|\1 /var/log/vufind/vufind.log:alert,error,notice|' \
  config/vufind/config.ini > local/config/vufind/config.ini
for setting in \
  'url += http://localhost/vufind' \
  'autoConfigure = false' \
  'admin_enabled = true' \
  'driver += Demo' \
  'database += mysql://vufind:vufind-password@localhost/vufind' \
  'recover_password = true' \
  'testOnly = true' \
  'message_log = /var/log/vufind/mail.log' \
  'file += /var/log/vufind/vufind.log:alert,error,notice'
do
  grep -q -E "^$setting\$" local/config/vufind/config.ini \
    || { echo "config.ini: could not set: $setting" >&2; exit 1; }
done
cp config/vufind/permissions.ini local/config/vufind/permissions.ini
cat >> local/config/vufind/permissions.ini <<'INI'

[oss-scanner.AdminModule]
username[] = admin
permission = access.AdminModule

[oss-scanner.Api]
role[] = guest
role[] = loggedin
permission[] = access.api.Search
permission[] = access.api.Record
INI
EOF

# Create the database with VuFind's own command, then index the test records with the targets
# which VuFind's CI uses (bibliographic and authority records, the website index, the deleted
# records and the alphabetic browse index).
RUN <<'EOF'
#!/bin/bash
set -euo pipefail
vufind-start
php public/index.php install/database vufind vufind vufind-password
vendor/bin/phing import_biblios import_authorities import_website delete_fake_records build_alphabrowse
vufind-stop
EOF

# Create the three accounts through the registration form, as a visitor would, and check that the
# site works: the search finds the indexed records, the accounts can log in, the admin module is
# open to admin only, and the installer is off. A failure here fails the build.
RUN <<'EOF'
#!/bin/bash
set -euo pipefail
vufind-start
url=http://localhost/vufind
fail() { echo "$1" >&2; exit 1; }
for login in admin alice bob; do
  curl -fsS -o /dev/null "$url/Account/CreateAccount" \
    --data-urlencode "firstname=$login" --data-urlencode "lastname=Example" \
    --data-urlencode "email=$login@example.org" --data-urlencode "username=$login" \
    --data-urlencode "password=$login-password" --data-urlencode "password2=$login-password" \
    --data-urlencode "submitButton=Submit"
done
[[ "$(mariadb -N -e 'SELECT GROUP_CONCAT(username ORDER BY username) FROM vufind.user')" == admin,alice,bob ]] \
  || fail "the accounts were not created"

records=$(curl -fsS "$url/api/v1/search?lookfor=&limit=0" \
  | php -r 'echo json_decode(stream_get_contents(STDIN), true)["resultCount"] ?? 0;')
echo "records in the index: $records"
[[ "$records" -gt 0 ]] || fail "the search finds no records"

# login <cookie jar> <username>: log in through the login form; the profile page then shows the
# mail address of the account.
login() {
  local token
  token=$(curl -fsS -c "$1" "$url/Account/UserLogin" | php -r '
    preg_match("/<input[^>]*name=\"csrf\"[^>]*>/", stream_get_contents(STDIN), $input);
    preg_match("/value=\"([^\"]*)\"/", $input[0] ?? "", $value);
    echo $value[1] ?? "";')
  [[ -n "$token" ]] || fail "the login form has no CSRF token"
  curl -fsS -b "$1" -c "$1" -o /dev/null "$url/Account/Home" \
    --data-urlencode "username=$2" --data-urlencode "password=$2-password" \
    --data-urlencode "auth_method=Database" --data-urlencode "csrf=$token" \
    --data-urlencode "processLogin=Login"
  [[ "$(curl -fsS -b "$1" "$url/Account/Profile")" == *"$2@example.org"* ]] || fail "$2 cannot log in"
}
status() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
admin=$(mktemp) alice=$(mktemp)
login "$admin" admin
login "$alice" alice
[[ "$(status -b "$admin" "$url/Admin/Home")" == 200 ]] || fail "admin cannot open the admin module"
[[ "$(status -b "$alice" "$url/Admin/Home")" != 200 ]] || fail "alice can open the admin module"
[[ "$(status "$url/Admin/Home")" != 200 ]] || fail "a visitor can open the admin module"
[[ "$(curl -fsS "$url/Install/Home")" == *"Auto configuration is disabled."* ]] || fail "the installer is not switched off"
rm -f "$admin" "$alice"
vufind-stop
EOF

# Run the unit tests so that the test setup is known to work, without letting a failing test abort
# the build.
RUN vufind-phpunit --testsuite AllUnitTests || echo "WARNING: PHPUnit reported failures"

# Start the scan with empty logs: what is in them now came from the build. Keep what the build
# created in /src/local out of the checkout's `git status`.
RUN : > /var/log/apache2/error.log && : > /var/log/apache2/access.log \
    && rm -f /var/log/vufind/*.log \
    && printf '%s\n' '/local/httpd-vufind.conf' '/local/import/' >> .git/info/exclude \
    && git status --short
