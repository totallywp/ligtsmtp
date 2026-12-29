# LigtSMTP

Sends the email of a WordPress site through **SMTP**, **Amazon SES** or **SendGrid**, and keeps a log of it if you like. The name is a play on *licht*, Dutch for light.

![The Connection page of LigtSMTP](docs/images/connection.webp)

- **Three connections.** SMTP with STARTTLS or SSL/TLS. Amazon SES and SendGrid through their APIs, which also work where the host blocks SMTP.
- **An email log**, off until you switch it on: to whom, when, which plugin sent it, and why it failed. Search it, and send an email again.
- **Careful with secrets.** Passwords and keys are encrypted in the database and never shown again, or set in `wp-config.php`.
- **Never in the way.** While a connection is not complete, WordPress sends email itself and the admin says so.
- **Made of modules**, so other plugins can add a connection or a feature.

![The email log](docs/images/email-log.webp)

## Getting started

Needs WordPress 6.4 and PHP 7.4 or newer.

1. Download `ligtsmtp.zip` from the [releases](https://github.com/totallywp/ligtsmtp/releases) and upload it under Plugins > Add New > Upload Plugin.
2. Choose a connection under **Settings > LigtSMTP**, fill in the sender and send a test.

New versions show up in WordPress like any other update.

## Documentation

- **[For site administrators](docs/README.md#for-site-administrators)**: installing, each connection, the log, `wp-config.php` and multisite, when email does not arrive
- **[For developers](docs/README.md#for-developers)**: how it works, modules, testing, releases

## License

[GPL-2.0-or-later](LICENSE)
