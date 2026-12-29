# How it works

## The way of an email

LigtSMTP does not replace `wp_mail()`. WordPress still builds the email, so headers, attachments, `wp_mail_succeeded` and `wp_mail_failed` work as always.

1. Filter `wp_mail`: when the connection sends through an API, `LigtSMTP_Mailer::prepare()` puts a `LigtSMTP_PHPMailer` in the global `$phpmailer`.
2. Filters `wp_mail_from` and `wp_mail_from_name` (priority 1000): the sender.
3. Action `phpmailer_init` (priority 1000): the connection sets PHPMailer up. Your own changes to the email, at a normal priority, come before it.
4. PHPMailer sends by SMTP, or `LigtSMTP_PHPMailer` calls `send` of the connection. A `WP_Error` becomes a PHPMailer exception, and so `wp_mail_failed`.
5. The email log listens to `wp_mail_succeeded` and `wp_mail_failed`.

A connection that is not complete, or not there, never stops email: `LigtSMTP_Mailer::connection()` is then null and WordPress sends.

## Files

| Path | What |
| --- | --- |
| `ligtsmtp.php` | Constants, what is loaded |
| `includes/core/registry.php` | [Modules](modules.md). Also loaded by `uninstall.php`, without the plugin |
| `includes/core/settings.php` | The option `ligtsmtp_settings`, constants, encryption |
| `includes/core/class-ligtsmtp-mailer.php`, `class-ligtsmtp-phpmailer.php` | The steps above |
| `includes/core/http.php` | `ligtsmtp_post_json()`, `ligtsmtp_json()` for APIs |
| `includes/<module>/module.php` | Registration of a module; the rest of its folder is loaded when needed |
| `includes/admin/` | Settings > LigtSMTP |
| `includes/admin-ui/` | A copy of TotallyWP Admin UI, the design system. Never changed here |
| `includes/class-ligtsmtp-updater.php` | [Updates](releasing.md) |

## Stored

| Name | What |
| --- | --- |
| Option `ligtsmtp_settings` | All settings of the plugin and its modules, secrets encrypted |
| Option `ligtsmtp_email_log_schema` | Version of the table |
| Table `{prefix}ligtsmtp_email_log` | The log, per site |
| Cron `ligtsmtp_email_log_cleanup` | Daily |
| Site option `ligtsmtp_last_release`, site transient `ligtsmtp_github_release` | What the updater found |

## For other plugins

| What | |
| --- | --- |
| Action `ligtsmtp_register_modules` | Register modules here |
| `LIGTSMTP_CORE` | A number: what an add-on can build on. Ask for this, not for a version |
| `ligtsmtp_setting( $key )` | A setting, from `wp-config.php`, the database or its default |
| `ligtsmtp_module_is_active( $id )` | Whether a connection is chosen or a feature is on |
| Filter `ligtsmtp_updater_is_checkout` | Whether this copy is a development copy, which gets no updates |
| Filter `ligtsmtp_update_base_url` | Another update server, on local and development sites only |

To act on every email, use WordPress's own hooks.

## Security

- A secret is encrypted with sodium, never printed, and never in an error. The key comes from the salts.
- When one secret of a connection is in `wp-config.php`, the whole connection is read from there. Otherwise an administrator of one site of a multisite could change the host and receive the password.
- Every form has a nonce and asks for `manage_options`.
- HTML from the log is shown in an iframe with an empty `sandbox` and a content security policy: no scripts, no forms.
- Requests to an API follow no redirects, so a key never goes to another address.
