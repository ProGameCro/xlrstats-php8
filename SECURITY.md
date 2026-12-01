# Security: vulnerabilities found and fixed

The original XLRstats web v3 package was published with the warning "contains security
risks" and has not been maintained for years. This document lists every vulnerability that
was found while porting it to PHP 8, what an attacker could do with it, and how it was
fixed in this version.

Severity: **Critical** = remote attack without an account that reads or changes data;
**High** = account takeover or privilege escalation; **Medium** = needs user interaction or
leaks information; **Low** = hardening.

| # | Vulnerability | Severity | Needs an account |
|---|---|---|---|
| 1 | [SQL injection through helper methods reachable by URL](#1-sql-injection-through-helper-methods-reachable-by-url) | Critical | no |
| 2 | [SQL injection in DataTables search and sorting](#2-sql-injection-in-datatables-search-and-sorting) | Critical | no |
| 3 | [Debug mode forced on in the Dashboard](#3-debug-mode-forced-on-in-the-dashboard) | High | no |
| 4 | [Debug actions dumping the opponents table](#4-debug-actions-dumping-the-opponents-table) | High | no |
| 5 | [`webroot/test.php` left in the package](#5-webroottestphp-left-in-the-package) | Medium | no |
| 6 | [Stored and reflected XSS](#6-stored-and-reflected-xss) | High | no |
| 7 | [No CSRF protection](#7-no-csrf-protection) | High | no (victim must be logged in) |
| 8 | [Admins could raise their own or other users' level](#8-admins-could-raise-their-own-or-other-users-level) | High | admin |
| 9 | ["My Soldiers": edit/delete other users' entries, claim any player](#9-my-soldiers-editdelete-other-users-entries-claim-any-player) | Medium | user |
| 10 | [Unused Users plugin actions reachable](#10-unused-users-plugin-actions-reachable) | Medium | no |
| 11 | [Weak password hashing (salted SHA1)](#11-weak-password-hashing-salted-sha1) | High | - |
| 12 | [Predictable tokens and install secrets](#12-predictable-tokens-and-install-secrets) | High | no |
| 13 | [Empty verification / reset token accepted](#13-empty-verification--reset-token-accepted) | High | no |
| 14 | [No brute force protection on login](#14-no-brute-force-protection-on-login) | Medium | no |
| 15 | [Session fixation, weak session and "remember me" cookies](#15-session-fixation-weak-session-and-remember-me-cookies) | Medium | no |
| 16 | [Open redirect after login (`return_to`)](#16-open-redirect-after-login-return_to) | Medium | no |
| 17 | [Password reset links built from the `Host` header](#17-password-reset-links-built-from-the-host-header) | High | no |
| 18 | [Phone-home license check leaking site details](#18-phone-home-license-check-leaking-site-details) | Medium | - |
| 19 | [Outdated JavaScript libraries with known XSS issues](#19-outdated-javascript-libraries-with-known-xss-issues) | Medium | no |
| 20 | [Missing security headers, no HTTPS enforcement](#20-missing-security-headers-no-https-enforcement) | Low | no |
| 21 | [x-editable endpoints writing on GET](#21-x-editable-endpoints-writing-on-get) | Low | admin |
| 22 | [Users deleted with a plain link (CSRF)](#22-users-deleted-with-a-plain-link-csrf) | Medium | admin (victim) |

---

## 1. SQL injection through helper methods reachable by URL

**Where:** `LeaguesController`, `PlayerStatsController`, `WeaponStatsController`,
`MapStatsController`, `PlayerWeaponsController`, `PlayerMapsController`,
`PenaltiesController`, `OpponentsController`, `ServerInfoController`,
`ServerPlayersController`, `UserSoldiersController`, `FeedsController` and the Dashboard
`ServersController`.

**Problem:** in CakePHP 2 every public method of a controller is an action that can be
called by URL. Helper methods meant only for internal use (through `requestAction()`), such
as `getPlayerLeagueRanking()`, `getTopWeapons()`, `getMia()`, `getAwards()` or
`getLastSeen()`, were public. Their arguments came straight from the URL and were put into
SQL. For example:

```
/1/player_stats/getPlayerLeagueRanking/1/7 OR SLEEP(5)
/1/weapon_stats/getTopWeapons/sleep(5)
/1/leagues/getMia/1/1/5 OR SLEEP(5)
```

**Impact:** anyone could read the whole B3 database (player IPs, GUIDs, admin passwords
stored by B3) and the XLRstats database (user e-mails and password hashes).

**Fix:**
* Each controller lists its helper methods in `$_internalActions`.
  `AppController::_denyInternalActions()` returns 404 when such a method, or a public helper
  of `AppController`, is requested by URL. Only `requestAction()` can still call them.
* The parameters are also whitelisted or cast: ids and limits to `int` with a range,
  `$action` in `getTopWeapons()` only to known columns
  (`kills`, `deaths`, `teamkills`, `teamdeaths`, `suicides`).

## 2. SQL injection in DataTables search and sorting

**Where:** `app/Controller/Component/DataTableComponent.php` (all AJAX tables: players,
weapons, maps, penalties, aliases, Dashboard users and servers).

**Problem:** the search text (`sSearch`) was concatenated into
`... LIKE "%<search>%"`, and the sort column (`iSortCol_0`) was used as an array index
without checks.

**Impact:** the same as #1, without an account.

**Fix:** the search value is passed as a bound parameter. The sort column must be a number
that exists in the server side field list. `iDisplayStart`, `iDisplayLength` and `sEcho`
are cast to integers with limits (they are also echoed back in the JSON).

## 3. Debug mode forced on in the Dashboard

**Where:** `app/Plugin/Dashboard/Controller/DashboardAppController.php`, `app/Config/core.php`.

**Problem:** the Dashboard set `Configure::write('debug', 2)`. That enabled the DebugKit
toolbar and the SQL log for every visitor, including on the login page.

**Impact:** every SQL query (with data), file paths, the session and configuration were
visible to anyone.

**Fix:** the line was removed. `debug` is `0` by default, and PHP deprecation notices are not
shown.

## 4. Debug actions dumping the opponents table

**Where:** `OpponentsController::index()` and `detail()`.

**Problem:** the actions loaded the whole opponents table, or one record with all related
data, and printed it with `pr()`.

**Impact:** players' IP addresses and GUIDs leaked. The full table dump could also be
used to overload the server.

**Fix:** both actions return 404.

## 5. `webroot/test.php` left in the package

**Problem:** a development test script was publicly reachable.

**Fix:** the file was removed.

## 6. Stored and reflected XSS

**Where:** most views, the JSON views of the DataTables, flash messages, layouts, the RSS
feed and the Dashboard.

**Problem:** data that players control was printed without escaping:
* player names and aliases (a player can join the game server with a name like
  `<script>...`),
* penalty reasons and data written by admins/bots,
* map and weapon names, the server name (`sv_hostname` from the game server),
* user names, profile fields (Steam, Twitter, ... links), clan tags,
* the search term, the player id in error messages, page titles,
* chart labels inside `<script>` blocks, the RSS feed content,
* the x-editable option value in the Dashboard (fixed in a follow-up commit).

**Impact:** a player could run JavaScript in the browser of every visitor, and of the admin
in the Dashboard (session theft, actions as admin).

**Fix:** everything is escaped with `h()`. Values inside JavaScript are written with
`json_encode(..., JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)`. The
DataTables JSON cells are escaped on the server before they reach the browser. Profile
links are URL encoded.

## 7. No CSRF protection

**Where:** all Dashboard forms (users, servers, server groups, options, cache), "My Soldiers".

**Problem:** a page on another site could submit these forms in the name of a logged in admin.

**Impact:** an attacker could create an admin user, change servers or delete data just by
getting an admin to open a link.

**Fix:** the CakePHP Security component (form tokens) is on for the Dashboard and "My
Soldiers". The session cookie is `SameSite=Lax`. The x-editable AJAX saves accept only
POST requests made by script (a cross site form cannot send them).

## 8. Admins could raise their own or other users' level

**Where:** `app/Plugin/Dashboard/Controller/AppUsersController.php` (`admin_add`, `admin_edit`).

**Problem:** the level check was only done when showing the form, not when saving it.
The group, server groups and password fields came straight from the posted data.

**Impact:** a lower level admin could make themselves or others super admin, edit users
above their level, or change their password.

**Fix:** the same checks run on save. Only groups up to your own level can be assigned, and
only super admins can change server group membership. Only allowed fields are saved
(password changes go through the password forms).

## 9. "My Soldiers": edit/delete other users' entries, claim any player

**Where:** `app/Controller/UserSoldiersController.php`.

**Problem:** `view`, `edit` and `delete` did not check who owns the entry. `add` trusted the
posted `user_id` and player id, without checking the in-game claim code (`id_token`).

**Impact:** a user could delete or change other users' soldiers and claim any player as
their own.

**Fix:** entries are always looked up with the logged in user's id. Claiming a player
requires the in-game token to match. `edit` was removed (delete and claim again), and only
`user_id`, `server_id` and `playerstats_id` are saved.

## 10. Unused Users plugin actions reachable

**Problem:** the Users plugin actions `index`, `view`, `search`, `dashboard`,
`admin_search` and `admin_view` were reachable and listed user accounts.

**Fix:** they return 404 (`$_internalActions`). `edit` and `change_password` require a
login.

## 11. Weak password hashing (salted SHA1)

**Problem:** passwords were stored as salted SHA1, which is fast to brute force when the
database leaks (see #1 and #2).

**Fix:** `XlrPasswordHasher` uses bcrypt (`password_hash()`). Existing SHA1 hashes keep
working and are replaced with bcrypt on the user's next login.

## 12. Predictable tokens and install secrets

**Problem:** password reset and verification tokens, generated passwords, `Security.salt`
and `Security.cipherSeed` were made with `mt_rand()` / `srand(microtime())` /
`Security::generateAuthKey()`. These values are predictable.

**Impact:** an attacker could guess a password reset token and take over an account. The
salt and seed protect cookies and form tokens.

**Fix:** `random_bytes()` / `random_int()` (a cryptographically secure generator) are used
everywhere.

## 13. Empty verification / reset token accepted

**Problem:** an empty token turned into `token IS NULL` in the SQL query, which matches every
account that has no pending token.

**Impact:** an account could be verified, or its password reset, without the e-mail.

**Fix:** empty and non-string tokens are rejected before the query.

## 14. No brute force protection on login

**Fix:** failed logins are counted per IP address and per e-mail address. After 5 failures
in 15 minutes, login is blocked for that IP / e-mail for 15 minutes.

## 15. Session fixation, weak session and "remember me" cookies

**Problems and fixes:**
* The session id was not changed on login (session fixation). It is now renewed.
* The session cookie had no `HttpOnly` / `SameSite` / `Secure` flags. It now has
  `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, and `session.use_strict_mode`.
* The "remember me" cookie contained the login data, used the weak `cipher` encryption,
  was valid for 99 years and was not deleted on logout. It now uses AES, is `HttpOnly`
  (and `Secure` on HTTPS), lasts 30 days and is deleted on logout.

## 16. Open redirect after login (`return_to`)

**Problem:** the `return_to` parameter could point to any site, so a login link could send
users to a phishing page.

**Fix:** only paths on this site are accepted (`AppController::_localUrl()`).

## 17. Password reset links built from the `Host` header

**Problem:** links in e-mails (password reset, account verification) were built from the
`Host` header of the request. An attacker could request a password reset for a victim with
a forged `Host`. The e-mail then contained a link to the attacker's site with a valid token.

**Impact:** account takeover (including admin) if the victim clicks the link.

**Fix:** e-mail links use the fixed site address `App.mailBaseUrl` from
`app/Config/security.php` (written by the installer). When it is not set, links fall back
to the current host. Set it when upgrading an old install (see the README).

## 18. Phone-home license check leaking site details

**Where:** `XlrFunctionsComponent` (license check).

**Problem:** the site regularly sent the license key, the site URL and the full install path
on the server to a hard coded host. It used plain HTTP with TLS checks turned off. That host
no longer exists.

**Fix:** the request was removed.

## 19. Outdated JavaScript libraries with known XSS issues

**Problem:** jQuery 1.11.1 and Bootstrap JS 3.3.7 have published XSS vulnerabilities
(for example CVE-2015-9251, CVE-2019-11358, CVE-2020-11022/11023 for jQuery;
CVE-2018-14040/14041/14042, CVE-2019-8331 for Bootstrap).

**Fix:** jQuery 3.7.1 (with jquery-migrate 3.4.1 for old plugins) and Bootstrap JS 3.4.1.

Related: Google Maps (which needed an API key and loaded third-party scripts on every page)
was replaced with a self-hosted Leaflet map using OpenStreetMap tiles, loaded only on the
players map page.

## 20. Missing security headers, no HTTPS enforcement

**Fix:**
* Every response has `X-Frame-Options: SAMEORIGIN` (clickjacking),
  `X-Content-Type-Options: nosniff` and `Referrer-Policy: same-origin`.
* Optional HTTPS only mode: `Configure::write('App.forceHttps', true);` in
  `app/Config/security.php`. It redirects `http://` to `https://` (301), sends HSTS and makes
  the session cookie HTTPS only. It turns on by itself when `App.mailBaseUrl` starts with
  `https://`. An invalid `Host` header falls back to the configured address.

## 21. x-editable endpoints writing on GET

**Where:** Dashboard `options/edit`, `server_options/edit`, `server_groups/edit`.

**Problem:** these actions saved data on a GET request, so even a link or an image tag could
change settings. Empty values could also be saved.

**Fix:** they only save on POST requests and check the value.

## 22. Users deleted with a plain link (CSRF)

**Where:** Dashboard > Users, `AppUsersController::admin_delete()`.

**Problem:** the delete button was a plain link (GET). An admin who opened a page or image with
that URL on another site deleted the user without noticing.

**Fix:** the action only accepts POST requests with the form token. The button is a small form
(`postLink`), and a GET request answers 405.

---

## How the fixes were tested

All tests ran against a complete install on PHP 8.3, 8.4 and 8.5 (MariaDB in MySQL 8 strict
mode, seeded B3 + xlrstats data):

* SQL injection: time based probes (`SLEEP(2)`) on all helper URLs and DataTables
  parameters all return immediately or 404.
* XSS: players, aliases, penalties and users with `<x-xss>` / `<script>` names. A browser
  crawl of about 140 pages checks that the payload is never rendered as HTML. Reflected
  input (search, player id, JSON paging) was checked too.
* CSRF: forms posted from another origin and from the same site without a token are
  rejected.
* Access control: a regular user cannot open Dashboard pages, other users' soldiers or the
  blocked actions. An admin cannot assign a higher group.
* Login: the 6th failed attempt is blocked. Old SHA1 passwords still work and are upgraded.
* Anonymous requests to `/dashboard/*`, `/users/*`, `/install`, `/test.php` and the debug
  actions are redirected or return 403/404.
* Headers and the HTTPS redirect were checked with `curl`.

## Review of CakePHP 2 and the bundled libraries (December 2026)

**CakePHP 2.** CakePHP 2 is no longer maintained by the CakePHP team. This version uses the
community fork [kamilwylegala/cakephp2-php8](https://github.com/kamilwylegala/cakephp2-php8) at
its latest commit (`b024bc1`, 2.10.24), which keeps CakePHP 2 running on PHP 8.1 - 8.5. Its two
security fixes are included:

* CSRF protection could be skipped with a made up HTTP method (fork commit `c0fb45e`);
* `Xml::build()` could read local files when it was given a `https://` looking string (`b024bc1`).

There are no newer fixes in the fork. The fork only follows PHP; security problems of the
application itself are fixed in this repository (the list above).

**Application code review.** Searched again for the usual CakePHP 2 problems:

| Check | Result |
|---|---|
| Raw SQL with request values | one raw query left, the id is cast to an integer, the conditions are built and quoted by CakePHP |
| `unserialize()` on user data | only in the Utils plugin's SerializableBehavior, which is not used anywhere |
| `eval`, `exec`, `system`, includes from request values | none |
| Pagination / sorting from the URL | all tables go through DataTableComponent: sort columns whitelisted, search values bound |

**JavaScript libraries.**

| Library | Version | Note |
|---|---|---|
| jQuery | 3.7.1 (+ migrate 3.4.1) | current |
| Bootstrap JS | 3.4.1 | last 3.x release, fixes the known Bootstrap XSS issues |
| DataTables | 1.10.12 | not affected by the old DataTables XSS (fixed in 1.10.10) |
| Leaflet | 1.9.4 | current |
| Highcharts | 4.2.7 | old, has published XSS issues for unescaped chart texts. All chart texts here (weapon, map and player names) are HTML escaped before they are passed to Highcharts, so they can not be used. Upgrading means rewriting every chart; not done. |
| X-editable | 1.5.0 | unmaintained, only used in the Dashboard (admins); values are escaped. |

**Removed:** `less.min.js` (only for developing styles in the browser), `jquery.ui.map.full.min.js`
and `markerclusterer.js` (left over from Google Maps, replaced by Leaflet). They were not loaded
by any page, only mentioned in commented out lines, which were removed too. Less files are
compiled with `lessc` (see the README).

## Still your responsibility

* The code is CakePHP 2 (fork [kamilwylegala/cakephp2-php8](https://github.com/kamilwylegala/cakephp2-php8)).
  CakePHP 2 itself is no longer maintained upstream. Keep the server, PHP and MySQL updated.
* Finish the web installer right after uploading the files: it is open until the install
  is done.
* Give XLRstats a MySQL user with **read only** (`SELECT`) access to the B3 database.
* Use HTTPS and set `App.mailBaseUrl` to your real `https://` address.
* Never leave `debug` above `0` on a public site, and keep PHP's `display_errors` off.
* Keep PHP and MySQL / MariaDB updated, and back up both databases and `app/Config` regularly.

## Reporting a problem

Open an issue in this repository. Do not post working exploits for unfixed problems in a
public issue. Ask for a private contact instead.
