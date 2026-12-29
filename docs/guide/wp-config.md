# Settings in wp-config.php

Everything is under Settings > LigtSMTP. Each setting can also be fixed in `wp-config.php`, with `LIGTSMTP_` and its name in capitals. It then can't be changed on the screen.

```php
define( 'LIGTSMTP_CONNECTION', 'smtp' );
define( 'LIGTSMTP_SMTP_HOST', 'smtp.example.com' );
define( 'LIGTSMTP_SMTP_USERNAME', 'hello@example.com' );
define( 'LIGTSMTP_SMTP_PASSWORD', 'the password' );
define( 'LIGTSMTP_FROM_EMAIL', 'hello@example.com' );
```

Put them above the line "That's all, stop editing!".

**Multisite:** every site has its own settings. With these constants all sites share one connection, and no site administrator can see or change it.

| Constant | Values | Default |
| --- | --- | --- |
| `LIGTSMTP_CONNECTION` | `smtp`, `amazon_ses`, `sendgrid`, or `''` for WordPress itself | `''` |
| `LIGTSMTP_FROM_EMAIL`, `LIGTSMTP_FROM_NAME` | sender, when a plugin sets none | |
| `LIGTSMTP_FORCE_FROM` | `true`: that sender for every email | `false` |
| `LIGTSMTP_SMTP_HOST`, `LIGTSMTP_SMTP_PORT` | | port `587` |
| `LIGTSMTP_SMTP_ENCRYPTION` | `tls` (STARTTLS), `ssl` or `none` | `tls` |
| `LIGTSMTP_SMTP_AUTH` | `false`: no username and password | `true` |
| `LIGTSMTP_SMTP_USERNAME`, `LIGTSMTP_SMTP_PASSWORD` | | |
| `LIGTSMTP_AMAZON_SES_REGION` | such as `eu-west-1` | `eu-west-1` |
| `LIGTSMTP_AMAZON_SES_ACCESS_KEY`, `LIGTSMTP_AMAZON_SES_SECRET_KEY` | of an IAM user with `ses:SendEmail` and `ses:SendRawEmail` | |
| `LIGTSMTP_SENDGRID_API_KEY` | | |
| `LIGTSMTP_SENDGRID_REGION` | `global` or `eu` | `global` |
| `LIGTSMTP_EMAIL_LOG` | `true`: keep a log | `false` |
| `LIGTSMTP_EMAIL_LOG_CONTENT` | `true`: also the text of emails | `false` |
| `LIGTSMTP_EMAIL_LOG_DAYS` | `0` keeps everything | `30` |
| `LIGTSMTP_DELETE_DATA` | the uninstall reads only the switch on the screen | `false` |

When the password or key of a connection is in `wp-config.php`, all settings of that connection are read from there: put the host there too.

Secrets saved on the screen are encrypted with a key made from the salts in `wp-config.php`. After changing the salts, or moving the database to a site with others, enter them again.
