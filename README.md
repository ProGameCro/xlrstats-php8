# XLRstats v3 for PHP 8

Player statistics website for game servers monitored by **B3 (Big Brother Bot)**.
This is the original [XLRstats web v3](https://github.com/XLRstats/xlrstats-web-v3) (League Edition)
ported to **PHP 8.1 – 8.5**, with the security problems of the original fixed.

The original is no longer maintained and only runs on PHP 5/7. See [PHP8.md](PHP8.md) for what changed.

---

## Features

- **Rankings and leagues**: players are placed in leagues by skill, with ranks, levels and awards.
- **Player profiles**: kill/death ratio, skill, streaks, weapons, maps, hit zones, opponents,
  head-to-head comparison, weekly/monthly history, activity, penalties, aliases and achievements.
- **Server statistics**: weapons, maps, penalties (including a "Wall of Shame") and awards.
- **Live server status**: who is playing right now, the current map and a world map of the players.
- **User accounts**: players can register and claim their in-game player (with a code they set
  in game). Their profile then shows a clan tag and links to Steam, Twitter and similar sites.
- **Admin dashboard**: multiple game servers and server groups, per-server options, users and
  permissions, cache clearing.

Supported games: Battlefield 3, Battlefield 4, Battlefield Bad Company 2, Call of Duty 1, 2, 4,
5 (World at War), 6 (MW2), 7 (Black Ops), United Offensive, Urban Terror 4.1 and 4.2,
Medal of Honor, Medal of Honor: Warfighter, Smokin Guns, Soldier of Fortune 2 and World of Padman.

## How it works

```
 Game server ──log──> B3 bot + xlrstats plugin ──writes──> B3 database (MySQL)
                                                                │ reads
                                                                ▼
                      visitor <──── web server (PHP) ── XLRstats
                                                                │ reads/writes
                                                                ▼
                                                     XLRstats database (MySQL):
                                                     users, servers, options
```

1. **B3** follows the game server log. Its **xlrstats plugin** counts kills, deaths, skill,
   weapons, maps and more, and stores everything in the **B3 database** (`xlr_*`, `clients`,
   `penalties`, `aliases` and other tables).
2. **XLRstats** (this website) only **reads** the B3 database and shows the statistics. It does not
   have to run on the same machine as the game server or B3. It only needs to connect to the
   B3 database.
3. XLRstats has a **small database of its own** for the website settings: admin users, the list of
   game servers with the connection details of their B3 databases, options and registered users.
4. One XLRstats install can show **several game servers**. Each one has its own B3 database, and
   its pages are under `/1/...`, `/2/...` and so on.
5. For the **live status** (who is online), B3 needs its **status plugin** enabled. It writes the
   data to the `current_svars`/`current_clients` tables in the B3 database or to a `status.xml` file.

## Server requirements

### Web server

| | Minimum | Notes |
|---|---|---|
| **PHP** | **8.1** or newer | tested on 8.3, 8.4 and 8.5 |
| PHP extensions | `pdo_mysql`, `mbstring`, `json`, `openssl` | required |
| | `curl` **or** `allow_url_fopen = On` | for the RSS feed and `status.xml` over HTTP |
| | `gd` | recommended: profile picture uploads |
| | `intl` | recommended, not required |
| | `apcu` | optional; used for caching when available |
| **Web server** | Apache 2.4 with `mod_rewrite` **or** nginx | see the configuration below |
| **Database** | MySQL 5.7 / 8.x or MariaDB 10.x | MySQL 5.5 also works |
| **E-mail** | a working PHP `mail()` (sendmail/postfix) | without it registration does not work, because an account confirmation e-mail is sent |
| Disk space | about 50 MB | |
| `memory_limit` | 512M | set automatically in `app/webroot/index.php` |

On Debian/Ubuntu this is roughly (adjust the PHP version):

```bash
apt install apache2 php8.3 libapache2-mod-php8.3 php8.3-mysql php8.3-mbstring \
            php8.3-curl php8.3-intl mariadb-server
a2enmod rewrite
```

Composer is **not needed**: all required libraries are included in the repository (`lib/`, `vendors/`).

### Game server side

- **B3** version **1.10.0** or newer (older versions work too, but some features are missing),
  with the **xlrstats** plugin enabled. Enable the **status** plugin as well for the live status.
- B3 must store its data in a **MySQL** database that the web server can connect to. If the
  database is on another machine, the MySQL user must be allowed to connect from the web
  server's address. XLRstats only needs read access (`SELECT`) to the B3 database.

## Installation

1. **Create an empty MySQL database** and a user for XLRstats (this is not the B3 database):

   ```sql
   CREATE DATABASE xlrstats CHARACTER SET utf8;
   CREATE USER 'xlrstats'@'localhost' IDENTIFIED BY 'a-strong-password';
   GRANT ALL ON xlrstats.* TO 'xlrstats'@'localhost';
   ```

2. **Copy the files** to the web server, into the root of the domain or into a subfolder.

3. **Make `app/tmp` (with all subfolders) and `app/Config` writable** by the web server:

   ```bash
   chown -R www-data:www-data app/tmp app/Config
   ```

4. **Configure the web server** (see below).

5. **Open the site in a browser** to start the installer. It has 6 steps: license, server test,
   database, admin account, first game server (connection details of its B3 database) and finish.

   > The installer is open to anyone until the installation is finished, so complete it right
   > after uploading the files.

6. After installing, log in and open the **Dashboard** (in the menu under your name). From there
   you add servers, change options and manage users.

The manual installation without the installer is described in [INSTALL.md](INSTALL.md).

### Apache

With `mod_rewrite` everything works with the included `.htaccess` files. `AllowOverride All` must be
enabled for the site folder:

```apache
<VirtualHost *:80>
    ServerName stats.example.com
    DocumentRoot /var/www/xlrstats/app/webroot

    <Directory /var/www/xlrstats/app/webroot>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

It is safest to point the `DocumentRoot` at **`app/webroot`**, as in this example. The
configuration, logs and code are then not reachable from the web at all.

### nginx

```nginx
server {
    listen 80;
    server_name stats.example.com;
    root /var/www/xlrstats/app/webroot;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

### HTTPS

Recommended, for example with Let's Encrypt (`certbot`). When the site runs on HTTPS, cookies are
automatically sent over HTTPS only.

To make the site **HTTPS only** (http:// requests are redirected to https://, and browsers are told
with HSTS to always use https), add this to `app/Config/security.php`:

```php
Configure::write('App.forceHttps', true);
```

This is switched on automatically when `App.mailBaseUrl` in the same file starts with `https://`.
`Configure::write('App.forceHttps', false);` switches it off. Get a working certificate first,
because browsers remember the HSTS setting for a year.

### Connecting the B3 plugin to the website

In `b3/extplugins/conf/plugin_xlrstats.ini` set:

```ini
webfrontversion: 3
webfronturl: https://stats.example.com
# the server number in XLRstats, for https://stats.example.com/1 this is 1
servernumber: 1
```

B3 commands in game (such as `!xlrtopstats`) then give the same results as the website.

## Themes and mobile

The site works on phones and tablets: the menu collapses into a button and wide tables
scroll sideways inside their own box.

Two themes are included:

| Theme | |
|---|---|
| `default` | the original light XLRstats look |
| `Dark` | dark colors, same layout |

Select the theme in **Dashboard → Options → XLRstats Options → theme** (type `Dark` or
`default`), then clear the cache (Dashboard → Maintenance). The Dashboard itself always uses
its own light design.

The older themes `DefaultDark` and `10Tr` in `app/View/Themed` come from the original package;
they have their own, non-responsive layouts.

### Connect button

The *Connect* button on the server header opens `cod4://ip:port` for Call of Duty 4 and also copies
`/connect ip:port`, to paste in the game console. A `cod4://` link only starts the game on
computers where a program is registered for such links. Use another link format with
(`{address}` is `ip:port`):

```php
Configure::write('App.connectUrl', 'cod4x://{address}');
```

Set it to `''` to only copy the command.

### Profile pictures

Users can upload their own profile picture on the Profile page (instead of Gravatar). Pictures are
checked, cut to a square, resized to 256x256 and saved as JPEG in `app/webroot/img/avatars`, which
must be writable by the web server. The PHP `gd` extension is needed for PNG, GIF and WebP uploads.

### Text logo

To show your own name instead of the XLRstats logo image, add this to `app/Config/security.php`:

```php
Configure::write('App.logoText', 'MyClan|EU|');
```

The part from the first `|` on is shown in the accent color. The favicon and the icon for phone
home screens are drawn from it as well (first letter and an accent bar, needs the PHP `gd` extension
with FreeType); without `App.logoText` the XLRstats favicon is used.

### Changing the styles

The stylesheets are compiled from the [less](https://lesscss.org) sources in
`app/webroot/css/less` with lessc 1.7 (`npm install less@1.7.5`):

```bash
cd app/webroot/css
lessc --compress less/xlrstats.generic.less > xlrstats.generic.css   # default theme
lessc less/responsive.less > xlrstats.responsive.css                 # phone / tablet layout

cd ../../View/Themed/Dark/webroot/css
lessc --compress less/xlrstats.dark.less > xlrstats.generic.css      # Dark theme
lessc less/xlrstats.responsive.dark.less > xlrstats.responsive.css

cd ../../../../../Plugin/Dashboard/webroot/css
lessc --compress less/dashboard.less > dashboard.css                 # Dashboard, login, register
lessc --compress less/dashboard.dark.less > dashboard.dark.css       # the same for the Dark theme
```

The Dashboard and the login / register pages use the dark stylesheet automatically when the
site theme is `Dark`.

A new theme is a folder `app/View/Themed/<Name>/webroot` with its own `css/xlrstats.generic.css`
(and optionally `css/xlrstats.responsive.css` and `js/highcharts-theme.js` for the chart colors).
Files that a theme does not have are taken from the default theme.

## Upgrading an old install (PHP 5/7)

1. Back up `app/Config/database.php`, `email.php`, `security.php`, `mail_settings.php`, `antibot_settings.php` and `access_rules.php` (if they exist) and `install`, and both databases.
2. Replace the files with this version, then put those 4 files back.
3. In `app/Config/database.php`, add `#[\AllowDynamicProperties]` on the line above
   `class DATABASE_CONFIG {` and add this line to the `$default` array:
   ```php
   'settings' => array('sql_mode' => "'NO_ENGINE_SUBSTITUTION'"),
   ```
4. In `app/Config/security.php`, add the real address of the site (links in e-mails depend on it):
   ```php
   Configure::write('App.mailBaseUrl', 'https://stats.example.com');
   ```
5. Delete the files (not the folders) in `app/tmp/cache/*/`.

Existing user passwords keep working. They are switched to a stronger hash (bcrypt) automatically
on the next login.

## Troubleshooting

- **"Cannot continue" in the installer**: `app/Config` or `app/tmp` is not writable by the web server.
- **404 on every page except the home page**: `mod_rewrite` is not enabled or `AllowOverride All`
  is not set. With nginx, check the `try_files` line.
- **No statistics**: check the B3 database details in Dashboard → Servers, and check that the B3
  xlrstats plugin actually writes data (the `xlr_playerstats` table).
- **The registration confirmation e-mail does not arrive**: open **Dashboard → Mail** (Super Admin),
  choose a provider (Brevo API, Gmail, Brevo SMTP, Mailgun, SendGrid, Zoho, a cPanel mailbox or any
  SMTP server) and click *Save and send test mail*. **Brevo API** sends over HTTPS (port 443) and also
  works when the server blocks all SMTP ports: create a free brevo.com account, verify the sender
  address or domain, create an API key and paste it there. The page shows the error when sending fails. Many VPS / cloud
  providers block outgoing port 25, so the server's own PHP `mail()` never delivers: use an SMTP
  provider then. Errors are also written to `app/tmp/logs/error.log`. Check the spam folder, and use
  a sender address on your own domain (or the provider's address, e.g. with Gmail), otherwise
  SPF/DMARC checks fail. The settings are stored in `app/Config/mail_settings.php` (the SMTP password
  encrypted). Without them, `app/Config/email.php` is used, and the sender can be set in
  `app/Config/security.php` with `Configure::write('App.defaultEmail', 'stats@example.com');`.
- **Error details**: `app/tmp/logs/error.log`. For temporary debugging set
  `Configure::write('debug', 1);` in `app/Config/core.php`, but **never** leave it on for a public site.

## Anti-bot (Cloudflare Turnstile)

**Dashboard → Anti-bot** (Super Admin) adds a Cloudflare Turnstile check to the registration and
password reset forms, and optionally to the login. Turnstile is free; your domain does not need
to use Cloudflare. Create a widget on dash.cloudflare.com → Turnstile (hostname = your site,
mode Managed), paste the site key and the secret key, tick the forms and switch it on. The secret
key is stored encrypted in `app/Config/antibot_settings.php`. Locked out (for example a wrong site
key with the login protected)? Delete that file on the server.

## Moderating users

**Dashboard → Users → ⚖ button** (Admins and Super Admins): suspend an account for 1 hour up to
30 days (or until a date), lock it until an admin unlocks it, ban it permanently, or lift the
restriction. The reason you enter is shown to the user when the login is refused, and a user who
is logged in is logged out within a minute. Admins can not moderate themselves or accounts of the
same or a higher level. The list shows the status next to the user name.

## E-mail rules and VPN / proxy detection

On the **Dashboard → Anti-bot** page you can also block temporary / disposable e-mail addresses
(about 10 500 known services, plus a check of the mail server: new domains of these services receive their mail on the same servers), free webmail providers (Gmail, Outlook, Yahoo, ...; off by default) and your
own list of domains at registration, with exceptions. VPN / proxy detection uses proxycheck.io
(100 checks a day without a key, 1000 with a free key; one check per IP and day) and can block
registration and / or login; admins are never blocked, and visitors are let through when the
service can not be reached. Stored in `app/Config/access_rules.php`.

## Security

The original was marked as "contains security risks". This version fixes SQL injection, XSS, CSRF,
public debug output, weak password hashing and access control problems. Every vulnerability,
its impact and its fix is described in [SECURITY.md](SECURITY.md). The code is old (CakePHP 2), so review it yourself before using
it on a public site.

## License

XLRstats: [CC BY-NC-SA 3.0](http://creativecommons.org/licenses/by-nc-sa/3.0/)
(Mark Weirath, Özgür Uysal), free for non-commercial use.
CakePHP 2 (fork [kamilwylegala/cakephp2-php8](https://github.com/kamilwylegala/cakephp2-php8)): MIT.
