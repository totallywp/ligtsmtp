# When email does not arrive

Start with **Settings > LigtSMTP > Send a test**. Switch on the [email log](email-log.md) to see what happens to other emails.

## The test fails

| What it says | What to do |
| --- | --- |
| Could not connect to SMTP host | Check the server name and port. Does it still fail, then your host may block SMTP: ask it, or use Amazon SES or SendGrid |
| certificate verify failed | The certificate of the server is not valid for the name you filled in. Ask your provider which name to use |
| Could not authenticate | Username or password is wrong. Gmail and Microsoft need an app password |
| Amazon SES: `SignatureDoesNotMatch` | The secret access key is wrong. Fill it in again |
| Amazon SES: `UnrecognizedClientException` | The access key ID is wrong or was deleted |
| Amazon SES: `MessageRejected`, not verified | The sender is not of a verified domain in this region, or the account is still in the sandbox |
| Amazon SES: `AccessDenied` | The IAM user misses `ses:SendEmail` or `ses:SendRawEmail` |
| SendGrid (401) | The API key is wrong or was deleted, or the region does not fit the key |
| SendGrid (403) | The key misses the permission Mail Send, or the sender is not verified |
| Invalid address: (From) | Fill in an email address under Sender |

## The test arrives, another email does not

Look for it in the log.

- **It is there, and failed:** the reason is with it. If the sender is refused, switch on "Use these for every email" under [Sender](sender.md).
- **It is there, and sent:** the server took it. Look in the spam folder, and search for the message ID at your email service.
- **It is not there:** WordPress never sent it. Look at the settings of the plugin that should have.

## It arrives in spam

Your domain needs the DNS records SPF, DKIM and DMARC. Amazon SES and SendGrid show which when you verify the domain.

## "LigtSMTP does not send through … yet"

A field is missing, and WordPress sends email itself. If you filled everything in before, the salts in `wp-config.php` were changed, or the database was moved to another site: passwords and keys can't be read any more. Enter them again.
