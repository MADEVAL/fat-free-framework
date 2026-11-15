# fatfree-core (Modern)

Fork of [Fat-Free Framework](https://fatfreeframework.com/) core, kept compatible with PHP 8.x including 8.5.

For the upstream vanilla version use [bcosca/fatfree-core](https://github.com/bcosca/fatfree-core).

## Differences from upstream

### PHP 8.5 compatibility

| Change | Reason |
|---|---|
| `Preview::c()`: dropped `setlocale(LC_NUMERIC, 0)` | PHP 8 made `int` second arg a `TypeError`. PHP 8 path is locale-independent; PHP 7 fallback uses string `'0'`. |
| `Web::_curl()`: version check for `CURLOPT_PROTOCOLS` | libcurl 7.85+ deprecated `CURLPROTO_*` masks. Uses `CURLOPT_PROTOCOLS_STR` when available, falls back otherwise. |
| Removed `web/pingback.php` | Depended on `xmlrpc_*` functions removed in PHP 8.0+. The `xmlrpc` extension is no longer maintained. |
| Removed cache backends `xcache`, `wincache`, `memcache` | All dead on modern PHP. Remaining: `apc`/`apcu`, `memcached`, `redis`, `folder`. |

### Tests and quality gates

* [tests/](tests/) with PHPUnit 10.5/11, split into `unit` and `integration`.
* DSNs configured via `<env>` in [phpunit.xml](phpunit.xml).
* MySQL, PostgreSQL, MongoDB, SQLite covered. Integration tests skip cleanly if a service is unreachable.
* Tests excluded from production autoload via `exclude-from-classmap`, loaded via PSR-4 `Tests\\`.
* CI runs unit tests on PHP 8.1–8.5, integration tests against MySQL/PostgreSQL/MongoDB,
  and PHPStan level 5 with a checked-in baseline ([phpstan.neon](phpstan.neon)).
* Coverage is collected for the whole source tree (see `<source>` in [phpunit.xml](phpunit.xml)).

### Dependencies

* Minimum runtime PHP is 7.4 (upstream compatibility); CI validates 8.1–8.5.
* `mongodb/mongodb ^2.2` is a **runtime** dependency of `\DB\Mongo`/`DB\Mongo\Session`
  and is also installed in `require-dev` for the test suite. Production projects that use
  MongoDB must install it explicitly:

  ```bash
  composer require mongodb/mongodb
  ```

  Without it `DB\Mongo` throws an explanatory `RuntimeException` instead of a fatal
  "class not found" error.
* Optional extensions (curl, gd, openssl, apcu, redis, memcached, mongodb) are listed
  under `suggest` in `composer.json`.

### Backward compatibility

* Public API unchanged. Application code keeps working.
* `base.php` is no longer a single-file drop-in: it requires the `base/` directory
  (`Registry`, `Prefab`, `Cache`, `View`, `Preview`, `ISO`). When deploying without
  Composer, copy `base.php` **and** `base/`, or keep using the Composer autoloader.
* The extracted classes use `require_once`, so autoloading them before `base.php`
  (Composer classmap, containers, plugins) is safe.

## Install

```bash
composer require globus-studio/fatfree-core
```

```php
require 'vendor/autoload.php';
$f3 = \Base::instance();
```

Without Composer, copy `base.php` **and** the whole `base/` directory:

```php
$f3 = require 'lib/base.php';
```

`base.php` alone is not enough since the 3.9.2.3 refactoring; see
[Backward compatibility](#backward-compatibility).

URL rewrite required, see [routing-engine](https://fatfreeframework.com/3.6/routing-engine#DynamicWebSites).

## Run tests

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpunit --testsuite unit
vendor/bin/phpunit --testsuite integration
vendor/bin/phpstan analyse
```

DB connection vars: `DB_MYSQL_DSN`, `DB_MYSQL_USER`, `DB_MYSQL_PASS`, `DB_MYSQL_NAME`, same prefix for `DB_PGSQL_*`, plus `DB_MONGO_URI` and `DB_MONGO_NAME`.

## Built on this core

**[Atomic Framework](https://github.com/MADEVAL/Atomic-Framework)** is a full-featured PHP framework built on top of this core. It adds a structured application layer with: authentication (bcrypt, OAuth 2.0, Telegram, rate limiting, impersonation), MySQL/Redis/Memcached via `ConnectionManager`, timestamp-based migrations, Redis/DB queue with retry and monitoring, POSIX cron scheduler, multi-driver cache with cascade fallback, parameterized middleware, hierarchical event dispatcher, WordPress-compatible hook/filter layer, SMTP mailer with DNS deliverability scoring, i18n with URL prefixing, 45+ CLI commands, NaCl/libsodium encryption, WebSocket server (Workerman + Redis pub/sub), and a plugin lifecycle system. Requires PHP >= 8.1.

**[Atomic-Framework-Application](https://github.com/MADEVAL/Atomic-Framework-Application)** is the official application skeleton/template for Atomic Framework.

## Links

* Upstream demo: https://github.com/bcosca/fatfree
* User Guide: https://fatfreeframework.com/user-guide
* API Reference: https://fatfreeframework.com/api-reference
* Security policy: [SECURITY.md](SECURITY.md)
* License: GPL-3.0-or-later, see [COPYING](COPYING)
