# Installing

You need WordPress 6.4 or newer, PHP 7.4 or newer, and an account at a mail server or email service.

1. Download `ligtsmtp.zip` from the [releases](https://github.com/totallywp/ligtsmtp/releases). Not GitHub's "Source code" zip: that one has development files and another folder name.
2. In WordPress, open **Plugins > Add New > Upload Plugin**, choose the file, install and activate it.
3. Open **Settings > LigtSMTP**.

Nothing changes until you choose a connection: WordPress keeps sending email itself.

## Setting it up

**1. Choose a connection** and fill in its fields: [SMTP](smtp.md), [Amazon SES](amazon-ses.md) or [SendGrid](sendgrid.md). Press **Save changes**.

![The Connection page](../images/connection.webp)

The green line says that email goes through your choice. When something is missing, a yellow line says what, and WordPress keeps sending in the meantime.

**2. Fill in the [sender](sender.md)**, with an address of your own domain.

**3. Send a test** to an address you can open.

![Send a test](../images/test.webp)

"Accepted" means that the mail server took the email. Look in the inbox, and in the spam folder, to see that it arrived. If the test fails, the page shows the reason, and for SMTP the conversation with the server. See [When email does not arrive](troubleshooting.md).

## Other mail plugins

Use one plugin that sends email. LigtSMTP warns when it sees WP Mail SMTP, FluentSMTP, Post SMTP or Easy WP SMTP, or when another plugin replaced WordPress's `wp_mail()`.
