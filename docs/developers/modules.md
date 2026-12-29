# Modules

Every connection and every feature is a module: one `ligtsmtp_register_module()` call in `includes/<module>/module.php`. The settings, the menu, saving, `wp-config.php` constants, encryption and the uninstall follow from it. It is the idea of CommunityKit's registry, smaller.

- A **connection** has `connection`. One is chosen on the Connection page.
- A **feature** has not. It gets a switch on Features, off at first, and a page in the menu while it is on.

Modules of this plugin are found by their folder. Another plugin registers its own on the action `ligtsmtp_register_modules`, which runs once on `plugins_loaded` priority 1.

## Arguments

| Argument | What |
| --- | --- |
| `label`, `description` | Callables that return translated text. Called from `init` on, never before |
| `edition` | `'pro'` shows the mark "Pro" |
| `order` | Place among the others, default 100. The plugin's own use 10, 20, 30 |
| `connection` | `configure`: callable( `PHPMailer` ) that sets it up, such as for SMTP. And/or `send`: callable( `LigtSMTP_PHPMailer` ) that sends the email through an API and returns its id, or a `WP_Error` with a reason a person understands |
| `settings` | Key => definition, see below. Every key starts with the module id and an underscore |
| `render` | Prints the page of a feature. Without it the page is its settings |
| `load` | callable( `bool $active` ), on `plugins_loaded`. Load files and add hooks here |
| `options`, `tables`, `cron` | What the uninstall and deactivation clean up. Tables without prefix |

A setting: `default` (its type decides: a bool is a switch, an int a number), `sanitize` (returns the value or a `WP_Error`, whose text is shown at the field), `secret`, `required` (bool or callable), `parent` (key of the switch that opens it), `field` (callable that returns arguments of `TotallyWP_Admin_UI::field()`).

## Example: a connection

```php
add_action( 'ligtsmtp_register_modules', function () {
	ligtsmtp_register_module( 'postbode', array(
		'label'       => function () { return __( 'Postbode', 'my-plugin' ); },
		'description' => function () { return __( 'Through the API of Postbode.', 'my-plugin' ); },
		'edition'     => 'pro',
		'connection'  => array(
			'send' => function ( $mailer ) {
				$answer = ligtsmtp_post_json(
					'https://api.example.com/send',
					ligtsmtp_json( array( 'email' => base64_encode( $mailer->getSentMIMEMessage() ) ) ),
					array( 'Authorization' => 'Bearer ' . ligtsmtp_setting( 'postbode_key' ) )
				);
				if ( is_wp_error( $answer ) ) {
					return $answer;
				}
				return 200 === $answer['code'] ? $answer['data']['id'] : new WP_Error( 'postbode', $answer['body'] );
			},
		),
		'settings'    => array(
			'postbode_key' => array(
				'default'  => '',
				'secret'   => true,
				'required' => true,
				'field'    => function () { return array( 'label' => __( 'API key', 'my-plugin' ) ); },
			),
		),
	) );
} );
```

`ligtsmtp_module_is_active( $id )`, `ligtsmtp_setting( $key )` and `ligtsmtp_modules( 'connection' )` are for everybody.
