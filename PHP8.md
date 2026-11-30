# XLRstats v3 on PHP 8.3+

This copy of XLRstats web v3 (League Edition) has been ported so it runs on
**PHP 8.3, 8.4 and 8.5**. It starts from the upstream branch
`latest_merge_no_licence_check` (which already merges the LandGame fork fixes).

## Requirements

* PHP **8.1 or newer** (tested on 8.3.6, 8.4 and 8.5.13)
* PHP extensions: `pdo_mysql`, `mbstring`, plus `curl` *or* `allow_url_fopen`.
  `intl` is recommended but optional (a polyfill is bundled).
* MySQL 5.7 / 8.x or MariaDB 10.x (MySQL 5.5 still works)
* Apache with `mod_rewrite` (or any server that rewrites to `app/webroot/index.php`)

Everything the app needs is in the package: no `composer install` is required.

## Installing

Follow `INSTALL.md`; the installer works the same as before.

For a quick local test without Apache you can use PHP's built-in server:

```
cd app/webroot
php -S 127.0.0.1:8080 index.php
```

## Upgrading an existing install

1. Back up `app/Config/database.php`, `app/Config/email.php`,
   `app/Config/security.php`, `app/Config/install` and anything you changed.
2. Replace all files with this version, then put the backed-up files back.
3. Edit `app/Config/database.php`:
   * add `#[\AllowDynamicProperties]` on the line directly above
     `class DATABASE_CONFIG {` (avoids PHP 8.2+ deprecation notices), and
   * add this line to the `$default` array, so the strict SQL modes of
     MySQL 5.7+/8.x do not break inserts and `GROUP BY` queries:

     ```php
     'settings' => array('sql_mode' => "'NO_ENGINE_SUBSTITUTION'"),
     ```

   `app/Config/database.php.default` shows the complete result.
4. Empty the cache: delete the files (not the folders) in `app/tmp/cache/*/`.

The B3 database connections that XLRstats opens per game server get the same
`sql_mode` automatically (see `app/Model/AppModel.php`).

## What was changed

### Framework

* The bundled CakePHP **2.5.6** core (`lib/Cake`), which stops working after
  PHP 7.x, was replaced with
  [kamilwylegala/cakephp2-php8](https://github.com/kamilwylegala/cakephp2-php8)
  **2.10.24** (commit `b024bc1`), a CakePHP 2 fork maintained for PHP 8.
  The upstream core tests (`lib/Cake/Test`) were left out.
* The fork's dependencies (`php81_bc/strftime`, `symfony/polyfill-intl-icu`)
  are included in `vendors/` (see `composer.json`) and loaded from
  `app/Config/bootstrap.php`.
* A few small fixes were made on top of the fork for PHP 8.4/8.5 deprecations
  (null passed to string functions, null used as an array key,
  `ReflectionProperty::setAccessible()`, a dynamic property) and for a
  `mail()` call that passed `null`. They are listed in
  `lib/cakephp2-php8-patches.diff`, so they can be applied again if you
  update the fork.

### Application and bundled plugins

* PHP 7/8 removals: `each()`, `eregi()`, `split()`, `$php_errormsg`,
  `= & new`, classes extending the reserved name `Object` (now `CakeObject`),
  `String::` (now `CakeText::`), `utf8_decode()` (deprecated in 8.2).
* Method signatures that PHP 8 rejects with a fatal error: the Utils, DebugKit
  and Search plugin behaviors (`setup()`, `beforeSave()`, `afterFind()`,
  `beforeDelete()`, … taking `&$Model` or missing parameters) and the Utils
  Gravatar/HtmlPlus helpers.
* PHP 8 `TypeError` / `DivisionByZeroError` problems that appeared for players
  with no kills, deaths, weapons, maps or achievements, and when no servers
  are configured.
* Validation rule `notEmpty` → `notBlank`; `Form->create()` options `action`
  → `url` (CakePHP 2.10 deprecations).
* Installer: checks for PHP 8.1+, `pdo_mysql` and `mbstring` (instead of
  PHP 5.3 and the removed `mysql` extension). It also escapes quotes in the
  database password and e-mail address it writes to the config files, and
  sets a compatible `sql_mode`, since MySQL 8 strict mode broke the
  "first server" step.
* Bugs found while testing:
  * Monthly stats always failed ("Missing Database Table").
  * Sorting the Dashboard *Servers* and *Users* DataTables always failed
    ("Missing fields option in Paginate").
  * The x-editable endpoints (`options/edit`, `server_options/edit`,
    `server_groups/edit`) could write empty values when opened with GET.
    They now require POST.
  * Map and weapon pages for unknown ids now return 404.
* APCu detection for the cache engine (the old APC extension no longer
  exists).

## How it was tested

* All app classes were loaded one by one to catch signature errors, and every
  `.php`/`.ctp` file was linted under PHP 8.3.
* A complete run of the installer (all 6 steps) on PHP 8.3 and 8.5, against
  MariaDB in MySQL 8 strict mode
  (`ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,…`).
* A browser crawl of about 140 public and dashboard pages, including the AJAX
  DataTables, logged in as admin, on PHP 8.3, 8.4 and 8.5 with
  `error_reporting=E_ALL`, against a seeded B3 + xlrstats database.
* Forms: registration, login, search, add/edit server, add server group,
  x-editable option saves, change password, profile edit, "my soldier"
  bookmark, cache clearing, logout.
* The public pages were checked with each of the 18 game configs in
  `app/Config/games`.
* The console works: `app/Console/cake ClearCache.clear_cache`.

Not tested: sending e-mail through a real mail server, reading `status.xml`
over HTTP, and the RSS feed page (it loads an external feed).

## Security fixes

A detailed list (where each problem was, its impact and the fix) is in
[SECURITY.md](SECURITY.md).

The original package was marked as "contains security risks". The following was fixed
(and tested with a browser crawl on PHP 8.3, 8.4 and 8.5):

* **SQL injection** (unauthenticated): every public controller method is an action in
  CakePHP 2, so helpers like `getPlayerLeagueRanking()` / `getTopWeapons()` were reachable
  by URL with their arguments going into SQL. Helper methods are now blocked for direct
  requests (`$_internalActions`, `AppController::_denyInternalActions()`), and their
  parameters are whitelisted / cast. DataTables search values are bound.
* **XSS**: player names, aliases, penalty reasons/data, map/weapon names, server names
  (also `sv_hostname` from the game server), user names, profile fields, flash messages,
  the search term, page titles, chart labels in `<script>` blocks and the RSS feed are
  escaped. DataTables JSON cells are escaped before they reach the browser.
* **Debug output**: the dashboard controllers forced `debug = 2` (DebugKit toolbar and SQL
  log for everyone, also on the login page). `debug` now defaults to `0`. Debug actions
  that dumped records (`opponents/index`, `opponents/detail`) and `webroot/test.php` were
  removed.
* **CSRF**: Security component (form tokens) for the dashboard and "My Soldiers"; session
  cookie is `HttpOnly` and `SameSite=Lax`.
* **Access control**: admins could promote users (or themselves) above their own level on
  save; anyone could edit/delete other users' "My Soldiers" and claim players without the
  in-game token. Unused Users plugin actions (`index`, `view`, `search`, `dashboard`) are
  blocked.
* **Passwords and tokens**: bcrypt (`password_hash`) instead of salted SHA1, old hashes are
  upgraded on the next login. Reset / verification tokens and install secrets use a CSPRNG;
  empty tokens are rejected. Failed logins are throttled (5 per 15 minutes per IP / e-mail).
  The "remember me" cookie is AES encrypted and removed on logout.
* **Other**: open redirect via `return_to`; e-mail links no longer depend on the `Host`
  header (`App.mailBaseUrl`, see below); security headers (`X-Frame-Options`,
  `X-Content-Type-Options`, `Referrer-Policy`); the phone-home license request (license key,
  site url and install path over plain http) was removed; Bootstrap 3.4.1 and
  jQuery 3.7.1 (+ jquery-migrate) instead of versions with known XSS issues.

**Existing installs** should add this line to `app/Config/security.php` (with the real
address of the site), new installs get it from the installer:

```php
Configure::write('App.mailBaseUrl', 'https://stats.example.com');
```

Not covered: there is no rate limiting besides the login throttle, and the installer is
open to anyone until the installation is finished (finish it right after uploading).

The upstream warning still applies: *this package contains security risks and
should not be used in a public/production environment* without your own review.
