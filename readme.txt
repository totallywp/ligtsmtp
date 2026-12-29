=== LigtSMTP ===
Contributors: totallywp
Tags: smtp, email, amazon ses, sendgrid, email log
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sends the email of your site through SMTP, Amazon SES or SendGrid, and keeps a log of it if you like.

== Description ==

WordPress hands its email to the server, which often can't send it or sends it to spam. LigtSMTP (from "licht", Dutch for light) sends it through a service that can.

= Connections =

* **SMTP**: any mail server, with STARTTLS, SSL/TLS or no encryption.
* **Amazon SES**: through the API, so it also works where the host blocks SMTP.
* **SendGrid**: through the API, global or EU.

= Email log =

Switch it on under Features. For every email it keeps to whom it went, when, which plugin or theme sent it, through which connection, the ID the service gave it, and the error when it failed. Keeping the text of emails is a separate choice: you can then read an email and send it again.

The log says what the mail server answered. It does not know whether an email was opened or bounced later.

= Private things =

* Passwords and keys are encrypted in the database and never shown again. You can also set them in `wp-config.php`.
* The log is off until you switch it on, deletes emails after 30 days, and takes part in WordPress's export and erasure of personal data.

== Installation ==

1. Upload `ligtsmtp.zip` under Plugins > Add New > Upload Plugin, and activate it.
2. Open Settings > LigtSMTP, choose a connection and fill in its fields.
3. Fill in the sender, with an address of a domain your email service knows.
4. Send a test.

== Frequently Asked Questions ==

= Can I set everything in wp-config.php? =

Yes. The name is `LIGTSMTP_` and the name of the setting in capitals:

`define( 'LIGTSMTP_CONNECTION', 'smtp' );`
`define( 'LIGTSMTP_SMTP_HOST', 'smtp.example.com' );`
`define( 'LIGTSMTP_SMTP_USERNAME', 'hello@example.com' );`
`define( 'LIGTSMTP_SMTP_PASSWORD', '...' );`

The other settings are in [the documentation](https://github.com/totallywp/ligtsmtp/blob/main/docs/guide/wp-config.md). When the password or key of a connection is in `wp-config.php`, all settings of that connection are read from there, so nobody can point it at another server.

= And on a multisite? =

Every site has its own settings. Set them in `wp-config.php` to use one connection for all sites.

= What happens when the connection isn't complete? =

WordPress sends the email itself, as without the plugin, and every admin page says so.

= I changed the salts in wp-config.php =

The passwords and keys were encrypted with them. Enter them again.

== Changelog ==

= 1.0.0 =

* First version: SMTP, Amazon SES, SendGrid, sender, test email and an email log.
* Updates come from GitHub releases.
