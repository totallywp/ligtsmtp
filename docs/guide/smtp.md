# SMTP

For any mail server: of your web host, your mailbox, or an email service that gives you SMTP details.

![SMTP settings](../images/smtp.webp)

| Field | What to fill in |
| --- | --- |
| Server | Only the name, such as `smtp.example.com` |
| Encryption | **STARTTLS** in most cases, **SSL/TLS** when your provider says port 465. **None** only for a server on the same computer or network |
| Port | Follows the encryption: 587 for STARTTLS, 465 for SSL/TLS. Change it when your provider uses another |
| Username, password | Often your full email address and its password. Switch the question off for a server that asks for none |

The password is encrypted in the database and never shown again. Leave the field empty to keep it, type to replace it.

## Good to know

- **Gmail and Microsoft** accounts with two-step sign-in need an *app password*, not your normal password. Some organisations switched this way of signing in off.
- The certificate of the server has to be valid, for the name you filled in. There is no setting to skip that check.
- **Some hosts block SMTP.** The test then says that it can't connect. Ask your host, or use [Amazon SES](amazon-ses.md) or [SendGrid](sendgrid.md), which don't use SMTP.
