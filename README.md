# XLRstats v3 za PHP 8

Web stranica sa statistikom igrača za game servere koje nadzire **B3 (Big Brother Bot)**.
Ovo je verzija originalnog [XLRstats web v3](https://github.com/XLRstats/xlrstats-web-v3) (League Edition)
prebačena na **PHP 8.1 – 8.5**, s popravljenim sigurnosnim rupama originala.

Original se više ne održava i radi samo na PHP 5/7. Detalji o promjenama su u [PHP8.md](PHP8.md).

---

## Što radi

- **Rang lista i lige**: igrači su raspoređeni u lige prema skillu, s rangovima, levelima i nagradama.
- **Profil igrača**: kill/death omjer, skill, nizovi, oružja, mape, pogoci po dijelovima tijela,
  protivnici, usporedba s drugim igračem, tjedna/mjesečna povijest, aktivnost, kazne, aliasi, achievementi.
- **Statistika servera**: oružja, mape, kazne (uključujući "Wall of Shame") i nagrade.
- **Status servera uživo**: tko je trenutno na serveru, trenutna mapa i karta svijeta s igračima.
- **Korisnički računi**: igrači se registriraju i "prisvoje" svog igrača (kod u igri), pa im profil
  dobiva clan tag i linkove na Steam/Twitter i slično.
- **Admin dashboard**: više game servera i grupa servera, opcije po serveru, korisnici i ovlasti,
  čišćenje cachea.

Podržane igre: Battlefield 3, Battlefield 4, Battlefield Bad Company 2, Call of Duty 1, 2, 4, 5 (World at War),
6 (MW2), 7 (Black Ops), United Offensive, Urban Terror 4.1 i 4.2, Medal of Honor, Medal of Honor: Warfighter,
Smokin Guns, Soldier of Fortune 2 i World of Padman.

## Kako radi

```
 Game server ──log──> B3 bot + xlrstats plugin ──piše──> B3 baza (MySQL)
                                                                │ čita
                                                                ▼
                     posjetitelj <──── web server (PHP) ── XLRstats
                                                                │ čita/piše
                                                                ▼
                                                     XLRstats baza (MySQL):
                                                     korisnici, serveri, opcije
```

1. **B3** prati log game servera. Njegov **xlrstats plugin** računa ubojstva, smrti, skill, oružja,
   mape i ostalo te sve sprema u **B3 bazu** (tablice `xlr_*`, `clients`, `penalties`, `aliases`...).
2. **XLRstats** (ova stranica) samo **čita** B3 bazu i prikazuje statistiku. Ne treba biti na istom
   računalu kao game server ni B3, dovoljno je da se može spojiti na B3 bazu.
3. XLRstats ima i **svoju malu bazu** za postavke stranice: admin korisnike, popis game servera
   s podacima za spajanje na njihove B3 baze, opcije i registrirane korisnike.
4. Jedna XLRstats instalacija može prikazivati **više game servera**. Svaki ima svoju B3 bazu,
   a stranice su pod `/1/...`, `/2/...` i tako dalje.
5. Za **status uživo** (tko je trenutno online) B3 treba imati uključen **status plugin**. On podatke
   upisuje u tablice `current_svars`/`current_clients` u B3 bazi ili u datoteku `status.xml`.

## Što server mora imati

### Web server

| | Minimum | Napomena |
|---|---|---|
| **PHP** | **8.1** ili noviji | testirano na 8.3, 8.4 i 8.5 |
| PHP ekstenzije | `pdo_mysql`, `mbstring`, `json`, `openssl` | obavezno |
| | `curl` **ili** `allow_url_fopen = On` | za RSS i `status.xml` preko HTTP-a |
| | `intl` | preporučeno, nije obavezno |
| | `apcu` | nije obavezno; ako postoji, koristi se za cache |
| **Web server** | Apache 2.4 s `mod_rewrite` **ili** nginx | vidi konfiguraciju niže |
| **Baza** | MySQL 5.7 / 8.x ili MariaDB 10.x | radi i MySQL 5.5 |
| **E-mail** | ispravan PHP `mail()` (sendmail/postfix) | bez toga registracija ne radi, jer se šalje e-mail za potvrdu računa |
| Prostor | oko 50 MB | |
| `memory_limit` | 512M | postavlja se sam u `app/webroot/index.php` |

Na Debianu/Ubuntuu je to otprilike ovo (verziju PHP-a prilagodite):

```bash
apt install apache2 php8.3 libapache2-mod-php8.3 php8.3-mysql php8.3-mbstring \
            php8.3-curl php8.3-intl mariadb-server
a2enmod rewrite
```

Composer **ne treba**: sve potrebne biblioteke su već u repou (`lib/`, `vendors/`).

### Game server strana

- **B3** verzija **1.10.0** ili novija (radi i sa starijom, ali neke stvari tada fale),
  s uključenim **xlrstats** pluginom. Za status uživo uključite i **status** plugin.
- B3 mora spremati podatke u **MySQL** bazu na koju se web server može spojiti.
  Ako je baza na drugom računalu, MySQL korisnik mora smjeti spajanje s adrese web servera.
  XLRstatsu je za B3 bazu dovoljno pravo čitanja (`SELECT`).

## Instalacija

1. **Napravite praznu MySQL bazu** i korisnika za XLRstats (to nije B3 baza):

   ```sql
   CREATE DATABASE xlrstats CHARACTER SET utf8;
   CREATE USER 'xlrstats'@'localhost' IDENTIFIED BY 'jaka-lozinka';
   GRANT ALL ON xlrstats.* TO 'xlrstats'@'localhost';
   ```

2. **Kopirajte datoteke** na web server, u korijen domene ili u podmapu.

3. **Dajte web serveru pravo pisanja** u `app/tmp` (sa svim podmapama) i u `app/Config`:

   ```bash
   chown -R www-data:www-data app/tmp app/Config
   ```

4. **Podesite web server** (vidi niže).

5. **Otvorite stranicu u pregledniku** i pokrenut će se installer. Ima 6 koraka:
   licenca, provjera servera, baza, admin račun, prvi game server (podaci za spajanje na njegovu
   B3 bazu) i kraj.

   > Installer je otvoren svakome dok instalacija ne završi, zato ga dovršite odmah nakon uploada.

6. Nakon instalacije prijavite se i otvorite **Dashboard** (izbornik pod vašim imenom).
   Tamo dodajete servere, mijenjate opcije i upravljate korisnicima.

Postupak bez installera opisan je u [INSTALL.md](INSTALL.md).

### Apache

Uz `mod_rewrite` sve radi s priloženim `.htaccess` datotekama. Za mapu stranice mora biti uključen
`AllowOverride All`:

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

Najsigurnije je, kao u primjeru, staviti `DocumentRoot` na **`app/webroot`**. Tada konfiguracija,
logovi i kod uopće nisu dostupni preko weba.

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

Preporučeno, npr. s Let's Encrypt (`certbot`). Kad stranica radi na HTTPS-u, kolačići se automatski
šalju samo preko HTTPS-a.

### Povezivanje B3 plugina sa stranicom

U `b3/extplugins/conf/plugin_xlrstats.ini` postavite:

```ini
webfrontversion: 3
webfronturl: https://stats.example.com
# broj servera u XLRstatsu, npr. za https://stats.example.com/1 je to 1
servernumber: 1
```

Tako B3 komande u igri (npr. `!xlrtopstats`) daju iste rezultate kao stranica.

## Nadogradnja stare instalacije (PHP 5/7)

1. Napravite backup datoteka `app/Config/database.php`, `email.php`, `security.php` i `install`
   te obje baze.
2. Prebacite nove datoteke, pa vratite te 4 datoteke na mjesto.
3. U `app/Config/database.php` dodajte `#[\AllowDynamicProperties]` iznad `class DATABASE_CONFIG {`
   i ovu liniju u `$default` niz:
   ```php
   'settings' => array('sql_mode' => "'NO_ENGINE_SUBSTITUTION'"),
   ```
4. U `app/Config/security.php` dodajte pravu adresu stranice (o njoj ovise linkovi u e-mailovima):
   ```php
   Configure::write('App.fullBaseUrl', 'https://stats.example.com');
   ```
5. Obrišite datoteke (ne mape) u `app/tmp/cache/*/`.

Stare lozinke korisnika i dalje rade. Pri prvoj prijavi automatski se prebacuju na sigurniji
hash (bcrypt).

## Rješavanje problema

- **"Cannot continue" u installeru**: `app/Config` ili `app/tmp` nisu zapisivi za web server.
- **404 na svakoj stranici osim početne**: `mod_rewrite` nije uključen ili nije postavljen
  `AllowOverride All`. Kod nginxa provjerite `try_files`.
- **Prazna statistika**: provjerite podatke za B3 bazu u Dashboard → Servers i da B3 xlrstats
  plugin stvarno upisuje podatke (tablica `xlr_playerstats`).
- **Ne stiže e-mail za potvrdu registracije**: PHP `mail()` ne radi na serveru. Instalirajte
  sendmail/postfix ili podesite SMTP u `app/Config/email.php`.
- **Detalji greške**: `app/tmp/logs/error.log`. Za privremeno debugiranje stavite
  `Configure::write('debug', 1);` u `app/Config/core.php`, ali **nikad** to ne ostavljajte
  na javnoj stranici.

## Sigurnost

Original je bio označen kao "contains security risks". U ovoj verziji popravljeni su SQL injection,
XSS, CSRF, javni debug ispis, slabo hashiranje lozinki i greške u kontroli pristupa. Popis je u
[PHP8.md](PHP8.md#security-fixes). Kod je star (CakePHP 2), pa ga prije javnog korištenja ipak
pregledajte i sami.

## Licenca

XLRstats: [CC BY-NC-SA 3.0](http://creativecommons.org/licenses/by-nc-sa/3.0/)
(Mark Weirath, Özgür Uysal), besplatno za nekomercijalnu upotrebu.
CakePHP 2 (fork [kamilwylegala/cakephp2-php8](https://github.com/kamilwylegala/cakephp2-php8)): MIT.
