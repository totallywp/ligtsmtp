# Testing

Use a local site: `wp_get_environment_type()` has to be `local`. The tests need no Composer.

```sh
wp eval-file wp-content/plugins/ligtsmtp/tests/test.php
```

It tests settings, encryption, the emails for Amazon SES and SendGrid, the sender, the log, personal data, and a module of another plugin. No email leaves the computer: the answers of the services are made up. Settings and log are put back afterwards.

With [Mailpit](https://mailpit.axllent.org/) running it also sends by SMTP:

```sh
mailpit --smtp 127.0.0.1:1026 --listen 127.0.0.1:8026 --smtp-auth-accept-any --smtp-auth-allow-insecure
wp eval-file wp-content/plugins/ligtsmtp/tests/test.php mailpit
```

Also run:

```sh
find . -name '*.php' -not -path './build/*' -print0 | xargs -0 -n1 php -l   # also with PHP 7.4
node --check assets/admin.js
.github/scripts/build.sh v1.0.0                                              # the version of now
```

Before a release, also try in a browser: every connection with a real account, a forgotten password from request to new password, the log, and an [update](releasing.md#testing-an-update).
