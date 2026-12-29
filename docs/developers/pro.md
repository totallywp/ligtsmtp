# LigtSMTP Pro

There is no Pro yet. This is how it fits when there is, the way CommunityKit and CommunityKit Pro do it.

| | LigtSMTP | LigtSMTP Pro |
| --- | --- | --- |
| Repository | `totallywp/ligtsmtp` | `totallywp/ligtsmtp-pro`, private |
| Folder | `wp-content/plugins/ligtsmtp` | `wp-content/plugins/ligtsmtp-pro` |
| Modules | SMTP, Amazon SES, SendGrid, Email log | its own, `'edition' => 'pro'` |
| Text domain | `ligtsmtp` | `ligtsmtp-pro` |

## Rules

1. No code of Pro is here, not in a commit and not in the zip.
2. What is here works completely without Pro. Nothing here waits for it.
3. This plugin never calls Pro without asking: a hook, or `function_exists()`.
4. Switching Pro off deletes nothing. Its settings stay in `ligtsmtp_settings`; when its connection was chosen, WordPress sends the email and every admin page says so.
5. Pro asks for `LIGTSMTP_CORE`, never for a version. Raise that number when Pro needs something new from here.

## Its main file

```php
<?php
/**
 * Plugin Name:      LigtSMTP Pro
 * Requires Plugins: ligtsmtp
 * ...
 */

define( 'LIGTSMTP_PRO_NEEDS', 1 );

// Either plugin can load first: use nothing of LigtSMTP before this action.
add_action( 'ligtsmtp_register_modules', function () {
	if ( LIGTSMTP_CORE < LIGTSMTP_PRO_NEEDS ) {
		return; // And say in wp-admin that LigtSMTP has to be updated.
	}
	foreach ( glob( __DIR__ . '/includes/*/module.php' ) as $file ) {
		require_once $file;
	}
} );
```

Updates of a private repository can't work like those of this one: a site can't download its releases. Pro needs its own answer, together with licenses.
