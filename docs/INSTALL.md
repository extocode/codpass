<!--
  codPass — a community fork of sysPass

  Based on sysPass by Rubén Domínguez (nuxsmin) — https://syspass.org
  Original work copyright 2012-2019, Rubén Domínguez.

  This file is part of codPass / sysPass.

  This program is free software: you can redistribute it and/or modify
  it under the terms of the GNU General Public License as published by
  the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.

  This program is distributed in the hope that it will be useful,
  but WITHOUT ANY WARRANTY; without even the implied warranty of
  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  GNU General Public License for more details.

  You should have received a copy of the GNU General Public License
  along with this program.  If not, see <http://www.gnu.org/licenses/>.
-->

# Installation

codPass is a PHP web application. To install it, extract the release tarball into
your web root. Then complete the web installer in a browser. The web installer
writes the configuration and makes the database.

## Requirements

- **PHP 8.4+** with extensions: `pdo`, `dom`, `gd`, `json`, `gettext`,
  `fileinfo`, `zlib`, `libxml`, `mbstring`
- **MariaDB / MySQL** database server
- **Composer**: only for an installation from a git checkout. The release tarball does not need it.
- **Node.js**: not necessary. Node.js is a development tool for the Vite migration only.

## Manual installation

1. Download `codpass-<version>.tar.gz` from the GitHub release page.

2. Extract the tarball into your web root.
   The tarball contains the `vendor/` directory. Do not run Composer.

3. If you use a git checkout instead of the tarball, install the PHP dependencies:
   ```bash
   composer install --no-dev
   ```

4. Make sure the web server can write to the application's runtime
   directories under `app/` (e.g. `app/config`, `app/cache`, `app/backup`,
   `app/temp`). The web installer creates `app/config/config.xml` here.

5. Point your web server's document root at the **project root** — the
   `index.php` and `api.php` front controllers live there, and assets are
   served from `public/`. Deny web access to the `app/` directory and serve
   the app over HTTPS. (See `docker/apache-vhost.conf` for a working example.)

6. Open the app in a browser and follow the **web installer**. It asks for the
   database connection and admin/master-password details, creates the database
   schema, and writes `app/config/config.xml`.

After the installer finishes, see [CONFIGURATION.md](CONFIGURATION.md) for the
configurable areas (authentication, mail, backup, encryption).

## Upgrade to 4.3.0

Replace the application files with the release. No database upgrade is
necessary. Examine these points before you upgrade:

- **Application URL.** Set the application URL in the site configuration.
  Without it, the application refuses each password reset request, because the
  link in the mail must not come from the `Host` header of the request.
- **Different host names.** If the application URL is set, the mails and the
  theme files use this URL. Make sure that the browsers of the users can get
  access to it.
- **Browser cache.** Tell the users to load the page again without the cache.
  The release has new script libraries.

## Upgrade to 4.1.0

Replace the application files with the release. No database upgrade is
necessary. Examine these points before you upgrade:

- **LDAP with the TLS setting on.** The login now uses StartTLS. If your LDAP
  server does not support StartTLS on the `ldap://` connection, the LDAP login
  fails. Turn the TLS setting off or use an `ldaps://` server address.
- **Reverse proxy.** The `Forwarded` and `X-Forwarded-*` headers are used only
  for the proxies in `trustedProxies`. See [CONFIGURATION.md](CONFIGURATION.md).
- **API `config/backup` and `config/export`.** The `path` parameter must be a
  directory in the backup directory of the application.
- **API `account/search`.** Global search is off by default. Send `gsearch=1`
  to turn it on.
- **API tokens.** Only an application administrator can make a token for a
  different user. Tokens that exist stay valid.
- **Passwords.** Passwords with `<` or with outer spaces that were set before
  4.1.0 were stored in a shortened form. They continue to work. Set them again
  to use the full password. Examine account passwords that contain `<`: the
  stored value can be shortened.

## Database views on installations older than 4.0.8

Up to codPass 4.0.7 the installer created the views `account_data_v` and
`account_search_v` with `SQL SECURITY DEFINER`. Their definer is the database
user that ran the installer. If you delete that user, the account list fails
with "An exception occured".

New installations use `SQL SECURITY INVOKER`. On an existing installation, run
this command once as a database administrator (replace `syspass` with your
database name):

```sh
mariadb-dump --no-data syspass account_data_v account_search_v \
  | sed 's/SQL SECURITY DEFINER/SQL SECURITY INVOKER/' \
  | mariadb syspass
```

## Docker

sysPass historically shipped Docker images and a `docker-compose` setup. To run
codPass in a container, the repository root ships a `Dockerfile` and
`docker-compose.yml` (PHP 8.4 + Apache + MariaDB) — run `docker compose up
--build` and open http://localhost:8080. See `docker/README.md` for details.

## Further help

Historical upstream documentation and FAQ lived at `https://doc.syspass.org`.
That site may now be unavailable; the docs in this folder are the maintained
reference for codPass.
