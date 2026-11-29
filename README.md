# XLRstats-web-v3

Here is our beta code for the **XLRstats v3 - League Edition**

***The package contains security risks and should NOT be used in a public/production environment!***

> **This fork** runs on PHP 8.1 – 8.5 and fixes the known security problems of the original
> (SQL injection, XSS, CSRF, debug output, weak password hashing, access control).
> See [PHP8.md](PHP8.md) for what changed and how to upgrade an existing install.
> Review it yourself before running it on a public server.

```
This project is NO LONGER actively maintained! It is provided 'as is' in its current state!
No pull requests will be accepted.
```

[Here is a fork that has a number of fixes/updates](https://github.com/LandGame/xlrstats-web-v3)

## requirements

* B3 version 1.10.0 or newer with xlrstats plugin enabled (will still work with older B3 versions although some features will be missing)
* Hosting environment with __mod_rewrite__ enabled
* PHP version 8.1 or newer (tested on PHP 8.3, 8.4 and 8.5) with the `pdo_mysql` and `mbstring` extensions — see [PHP8.md](PHP8.md)
* MySQL (5.5 – 8.x) or MariaDB database to store the configuration for the website

## installation

You will find the [installation instructions here](https://github.com/XLRstats/xlrstats-web-v3/blob/master/INSTALL.md).

## updating

During beta we will provide the update instructions with our releases on [our releases page](https://github.com/XLRstats/xlrstats-web-v3/releases).

----
More information on [www.xlrstats.com](http://www.xlrstats.com/)

----
<p style="text-align:center">XLRstats is developed with <a href="https://www.jetbrains.com/phpstorm/" target = "_blank"><img src="http://www.xlrstats.com/xlrstats_home/img/phpstorm.svg"></a>
</p>


