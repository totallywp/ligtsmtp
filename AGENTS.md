# LigtSMTP

WordPress plugin, WordPress 6.4+ and PHP 7.4+. No build step, no Composer packages.

## Layout

- `ligtsmtp.php`: constants, what is loaded. `LIGTSMTP_CORE` is what add-ons ask for (`docs/developers/pro.md`)
- `includes/core/`: what every module stands on
  - `registry.php`: `ligtsmtp_register_module()` (`docs/developers/modules.md`). Also loaded by `uninstall.php`, without the plugin
  - `settings.php`: the option `ligtsmtp_settings`, constants of `wp-config.php`, encryption of secrets
  - `class-ligtsmtp-mailer.php`: puts the chosen connection behind `wp_mail()`; `class-ligtsmtp-phpmailer.php` does it for APIs
- `includes/{smtp,amazon-ses,sendgrid,email-log}/module.php`: the modules
- `includes/admin/`: Settings > LigtSMTP. `includes/admin-ui/` is a copy of `lib/` of TotallyWP Admin UI: never change it, replace the folder with a newer one
- `includes/class-ligtsmtp-updater.php`: updates from GitHub releases. The contract with published releases is in `docs/developers/releasing.md`

## Rules

- A new connection or feature is a new module. The core and the admin pages never name a module, apart from the log's three actions in `LigtSMTP_Admin`.
- A feature is off until somebody switches it on.
- A chosen connection that is not complete, or not there, never stops email: WordPress sends it itself and says so.
- Secrets have `'secret' => true`: encrypted in the database, never printed, not even in part. No secret in a log or an error.
- When a secret of a connection is in `wp-config.php`, the whole connection is. Otherwise an administrator of one site of a multisite could have the password sent to a server of their own.
- Emails can hold links to set a password. Their text is only kept when the owner chose that, and HTML from the log is only shown in the sandboxed iframe.
- Saving never drops a setting it does not know: it can be of a module that is off.
- `module.php` has only callables. It also runs from `uninstall.php`.
- Everything has to work without JavaScript.

## Documentation

`docs/guide/` is for site administrators, `docs/developers/` for developers. Change them with the code. Screenshots in `docs/images/` are 1600 pixels wide, WebP, with invented data only.

## Checks

The development site is `~/Studio/ligtsmtp` (WordPress Studio, SQLite). Live sites use MySQL.

- `php -l` on changed PHP, `node --check assets/admin.js`
- `studio wp --path ~/Studio/ligtsmtp eval-file wp-content/plugins/ligtsmtp/tests/test.php`: no email leaves the computer. Add `mailpit` with a Mailpit running: `mailpit --smtp 127.0.0.1:1026 --listen 127.0.0.1:8026 --smtp-auth-accept-any --smtp-auth-allow-insecure`
- `.github/scripts/build.sh v1.0.0` (the version of now): the package is right

## Releases

See `docs/developers/releasing.md`. Release only when the owner asks for it.
