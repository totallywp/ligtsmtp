<?php
/**
 * Settings > LigtSMTP: the menu, the pages and saving them.
 *
 * Printed with TotallyWP Admin UI (includes/admin-ui/, a copy that is never changed here).
 *
 * @package LigtSMTP
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings screen.
 */
final class LigtSMTP_Admin {

	const PAGE       = 'ligtsmtp';
	const CAPABILITY = 'manage_options';

	/**
	 * What was wrong with the form that was just sent: key => message.
	 *
	 * @var array<string, string>
	 */
	private static $errors = array();

	/**
	 * What was typed in those fields.
	 *
	 * @var array<string, string>
	 */
	private static $typed = array();

	/**
	 * Hooks everything.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LIGTSMTP_FILE ), array( __CLASS__, 'action_links' ) );
		foreach ( array( 'save', 'test', 'log_resend', 'log_delete', 'log_clear' ) as $action ) {
			add_action( 'admin_post_ligtsmtp_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
	}

	/* Addresses ------------------------------------------------------------- */

	/**
	 * Address of a page.
	 *
	 * @param string               $tab  Page.
	 * @param array<string, mixed> $args More in the address.
	 * @return string Not escaped.
	 */
	public static function url( $tab = 'connection', $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE, 'tab' => $tab ), $args ), admin_url( 'options-general.php' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
	}

	/**
	 * A word from the address.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function query( $name ) {
		return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks what is shown.
	}

	/**
	 * Goes back to a page after something was done.
	 *
	 * @param string               $tab     Page.
	 * @param string               $tone    good, warn or bad.
	 * @param string               $message What happened.
	 * @param array<string, mixed> $more    More to keep for the page: errors, typed, transcript.
	 * @param array<string, mixed> $args    More in the address.
	 */
	private static function back( $tab, $tone, $message, $more = array(), $args = array() ) {
		$more['tone']    = $tone;
		$more['message'] = $message;
		set_transient( 'ligtsmtp_done_' . get_current_user_id(), $more, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url( $tab, $args ) );
		exit;
	}

	/**
	 * Stops who may not do this.
	 *
	 * @param string $action Name after ligtsmtp_.
	 */
	private static function check( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ligtsmtp' ), 403 );
		}
		check_admin_referer( 'ligtsmtp_' . $action );
	}

	/* Screen ------------------------------------------------------------------ */

	/**
	 * Adds the page.
	 */
	public static function menu() {
		add_options_page( 'LigtSMTP', 'LigtSMTP', self::CAPABILITY, self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Adds "Settings" on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'ligtsmtp' ) . '</a>' );

		return $links;
	}

	/**
	 * Loads the design system and the few lines of our own.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		UI::enqueue(
			array(
				'strings' => array(
					'clean'        => __( 'No unsaved changes', 'ligtsmtp' ),
					'dirtyOne'     => __( '1 unsaved change', 'ligtsmtp' ),
					/* translators: %d: number of changes. */
					'dirtyMany'    => __( '%d unsaved changes', 'ligtsmtp' ),
					'show'         => __( 'Show', 'ligtsmtp' ),
					'hide'         => __( 'Hide', 'ligtsmtp' ),
					'cancel'       => __( 'Cancel', 'ligtsmtp' ),
					'confirm'      => __( 'Continue', 'ligtsmtp' ),
					'confirmTitle' => __( 'Are you sure?', 'ligtsmtp' ),
					'close'        => __( 'Close', 'ligtsmtp' ),
					/* translators: 1: number switched on, 2: number of features. */
					'count'        => __( '%1$d of %2$d on', 'ligtsmtp' ),
				),
			)
		);
		wp_enqueue_style( 'ligtsmtp-admin', LIGTSMTP_URL . 'assets/admin.css', array( UI::HANDLE ), LIGTSMTP_VERSION );
		wp_enqueue_script( 'ligtsmtp-admin', LIGTSMTP_URL . 'assets/admin.js', array( UI::HANDLE ), LIGTSMTP_VERSION, true );
	}

	/**
	 * Says on every admin page when the chosen connection does not send.
	 */
	public static function notice() {
		if ( ! current_user_can( self::CAPABILITY ) || '' === ligtsmtp_setting( 'connection' ) || LigtSMTP_Mailer::connection() || self::PAGE === self::query( 'page' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html( self::problem() ),
			esc_url( self::url() ),
			esc_html__( 'Open LigtSMTP', 'ligtsmtp' )
		);
	}

	/**
	 * Why the chosen connection does not send.
	 *
	 * @return string
	 */
	private static function problem() {
		$id = ligtsmtp_setting( 'connection' );
		if ( ! ligtsmtp_module( $id ) ) {
			return __( 'The connection LigtSMTP was set to is not there any more, so WordPress sends email itself. Choose another one.', 'ligtsmtp' );
		}
		$names = array_map(
			function ( $key ) {
				return call_user_func( ligtsmtp_setting_definition( $key )['field'] )['label'];
			},
			ligtsmtp_module_missing( $id )
		);

		/* translators: 1: name of the connection, 2: names of the fields. */
		return sprintf( __( 'LigtSMTP does not send through %1$s yet, so WordPress sends email itself. Still needed: %2$s.', 'ligtsmtp' ), ligtsmtp_module_text( $id ), implode( ', ', $names ) );
	}

	/**
	 * The pages: id => settings on it.
	 *
	 * @return array<string, string[]>
	 */
	private static function pages() {
		$connections = ligtsmtp_modules( 'connection' );
		$features    = ligtsmtp_modules( 'feature' );
		$pages       = array(
			'connection' => array_merge( array( 'connection' ), ...array_values( array_map( array( __CLASS__, 'setting_keys' ), $connections ) ) ),
			'sender'     => array( 'from_email', 'from_name', 'force_from' ),
			'test'       => array(),
			'features'   => array_keys( $features ),
			'tools'      => array( 'delete_data' ),
		);
		foreach ( $features as $id => $module ) {
			if ( ligtsmtp_module_is_active( $id ) && ( $module['render'] || $module['settings'] ) ) {
				$pages[ $id ] = self::setting_keys( $module );
			}
		}

		return $pages;
	}

	/**
	 * Keys of the settings of a module.
	 *
	 * @param array<string, mixed> $module Module.
	 * @return string[]
	 */
	private static function setting_keys( $module ) {
		return array_keys( $module['settings'] );
	}

	/**
	 * Prints the page.
	 */
	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) || ! class_exists( UI::class ) ) {
			return;
		}
		$pages = self::pages();
		$tab   = self::query( 'tab' );
		$tab   = isset( $pages[ $tab ] ) ? $tab : 'connection';

		UI::page_start(
			array(
				'title' => 'LigtSMTP',
				/* translators: %s: version. */
				'meta'  => sprintf( __( 'Version %s', 'ligtsmtp' ), LIGTSMTP_VERSION ),
			)
		);
		UI::layout_start( self::side_menu( $tab, $pages ) );

		$module = ligtsmtp_module( $tab );
		if ( ! $module ) {
			require __DIR__ . '/page-' . $tab . '.php';
		} elseif ( $module['render'] && 'settings' !== self::query( 'view' ) ) {
			call_user_func( $module['render'] );
		} else {
			self::form_start( $tab );
			UI::title(
				ligtsmtp_module_text( $tab ),
				array(
					'text'  => esc_html( ligtsmtp_module_text( $tab, 'description' ) ),
					'badge' => 'pro' === $module['edition'] ? __( 'Pro', 'ligtsmtp' ) : '',
					'link'  => $module['render'] ? array( __( 'Back to the overview', 'ligtsmtp' ) => self::url( $tab ) ) : array(),
				)
			);
			self::done();
			UI::panel_start( '', array( 'narrow' => true ) );
			self::fields( $tab );
			UI::panel_end();
			self::form_end();
		}

		UI::layout_end();
		UI::page_end();
	}

	/**
	 * The menu at the side.
	 *
	 * @param string                  $tab   Page shown.
	 * @param array<string, string[]> $pages Pages.
	 * @return array<string, mixed>
	 */
	private static function side_menu( $tab, $pages ) {
		$item = function ( $id, $label, $more = array() ) use ( $tab ) {
			return array_merge( array( 'label' => $label, 'url' => self::url( $id ), 'current' => $id === $tab ), $more ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		};

		$modules  = ligtsmtp_modules( 'feature' );
		$features = array(
			$item(
				'features',
				__( 'Features', 'ligtsmtp' ),
				/* translators: 1: number switched on, 2: number of features. */
				array( 'meta' => sprintf( __( '%1$d of %2$d on', 'ligtsmtp' ), count( array_filter( array_keys( $modules ), 'ligtsmtp_module_is_active' ) ), count( $modules ) ) )
			),
		);
		foreach ( $modules as $id => $module ) {
			if ( isset( $pages[ $id ] ) ) {
				$features[] = $item( $id, ligtsmtp_module_text( $id ), array( 'badge' => 'pro' === $module['edition'] ? __( 'Pro', 'ligtsmtp' ) : '' ) );
			}
		}

		return array(
			'label'  => __( 'Settings', 'ligtsmtp' ),
			/* translators: %s: name of the page shown. */
			'button' => __( 'Menu: %s', 'ligtsmtp' ),
			'groups' => array(
				array(
					'label' => __( 'Sending', 'ligtsmtp' ),
					'items' => array(
						$item( 'connection', __( 'Connection', 'ligtsmtp' ) ),
						$item( 'sender', __( 'Sender', 'ligtsmtp' ) ),
						$item( 'test', __( 'Send a test', 'ligtsmtp' ) ),
					),
				),
				array(
					'label' => __( 'More', 'ligtsmtp' ),
					'items' => $features,
				),
				array(
					'end'   => true,
					'items' => array( $item( 'tools', __( 'Tools and updates', 'ligtsmtp' ) ) ),
				),
			),
		);
	}

	/* Parts of pages ---------------------------------------------------------- */

	/**
	 * Prints what the last action did, once, and remembers the errors of the form.
	 *
	 * @return array<string, mixed> What was kept for the page.
	 */
	public static function done() {
		$key  = 'ligtsmtp_done_' . get_current_user_id();
		$done = get_transient( $key );
		if ( ! is_array( $done ) ) {
			return array();
		}
		delete_transient( $key );
		self::$errors = $done['errors'] ?? array();
		self::$typed  = $done['typed'] ?? array();
		UI::notice( esc_html( $done['message'] ), $done['tone'], array( 'dismiss' => __( 'Close', 'ligtsmtp' ) ) );

		return $done;
	}

	/**
	 * Starts the form of a page.
	 *
	 * @param string $tab Page.
	 */
	public static function form_start( $tab ) {
		UI::form_start( array( 'action' => admin_url( 'admin-post.php' ), 'novalidate' => true ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		wp_nonce_field( 'ligtsmtp_save' );
		printf( '<input type="hidden" name="action" value="ligtsmtp_save" /><input type="hidden" name="tab" value="%s" />', esc_attr( $tab ) );
		UI::body_start();
	}

	/**
	 * Ends it, with the save bar.
	 */
	public static function form_end() {
		UI::body_end();
		UI::savebar(
			array(
				'save'    => __( 'Save changes', 'ligtsmtp' ),
				'discard' => __( 'Discard', 'ligtsmtp' ),
			)
		);
		UI::form_end();
	}

	/**
	 * Prints one setting.
	 *
	 * @param string               $key   Key.
	 * @param array<string, mixed> $field Arguments of TotallyWP_Admin_UI::field().
	 */
	public static function field( $key, $field ) {
		$definition = ligtsmtp_setting_definition( $key );
		$fixed      = ligtsmtp_setting_is_fixed( $key );
		$value      = ligtsmtp_setting( $key );

		$field = array_merge(
			array(
				'name'       => 'ligtsmtp[' . $key . ']',
				'type'       => is_bool( $definition['default'] ) ? 'switch' : 'text',
				'value'      => $value,
				'error'      => self::$errors[ $key ] ?? '',
				'help'       => '',
				'disabled'   => $fixed,
				'attributes' => array(),
			),
			$field
		);
		if ( isset( self::$typed[ $key ] ) ) {
			$field['value'] = self::$typed[ $key ];
		}
		if ( $definition['secret'] ) {
			$field['type']       = 'password';
			$field['value']      = '';
			$field['attributes'] = array_merge(
				array(
					'autocomplete' => 'new-password',
					'placeholder'  => '' !== $value ? __( 'Saved. Type to replace it.', 'ligtsmtp' ) : '',
				),
				$field['attributes']
			);
			$field['peek']       = $fixed ? '' : __( 'Show', 'ligtsmtp' );
		}
		if ( $fixed ) {
			$field['help'] = __( 'Set in <code>wp-config.php</code>.', 'ligtsmtp' );
		}

		UI::field( $field );
	}

	/**
	 * Prints the settings of a module.
	 *
	 * @param string $id Module id.
	 */
	public static function fields( $id ) {
		$settings = ligtsmtp_module( $id )['settings'];
		foreach ( $settings as $key => $setting ) {
			if ( '' !== $setting['parent'] || ! $setting['field'] ) {
				continue;
			}
			$children = array_filter(
				$settings,
				function ( $other ) use ( $key ) {
					return $other['parent'] === $key;
				}
			);
			$reveal   = 'ligtsmtp-' . $key . '-more';
			self::field( $key, array_merge( call_user_func( $setting['field'] ), $children ? array( 'reveals' => $reveal ) : array() ) );
			if ( $children ) {
				UI::reveal_start( $reveal, (bool) ligtsmtp_setting( $key ) );
				foreach ( $children as $child => $child_setting ) {
					self::field( $child, call_user_func( $child_setting['field'] ) );
				}
				UI::reveal_end();
			}
		}
	}

	/**
	 * Prints a button that does something, as a small form of its own.
	 *
	 * @param string               $action Name after ligtsmtp_.
	 * @param string               $label  Text.
	 * @param array<string, mixed> $button Arguments of TotallyWP_Admin_UI::button().
	 * @param array<string, mixed> $fields Hidden fields.
	 */
	public static function action_button( $action, $label, $button = array(), $fields = array() ) {
		printf( '<form class="ligtsmtp-action" method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( 'ligtsmtp_' . $action, '_wpnonce', false );
		foreach ( array_merge( array( 'action' => 'ligtsmtp_' . $action ), $fields ) as $name => $value ) {
			printf( '<input type="hidden" name="%1$s" value="%2$s" />', esc_attr( $name ), esc_attr( (string) $value ) );
		}
		UI::button( $label, array_merge( array( 'type' => 'submit' ), $button ) );
		echo '</form>';
	}

	/**
	 * Other things on this site that send email too.
	 *
	 * @return string[] Sentences.
	 */
	public static function conflicts() {
		$known   = array(
			'wp-mail-smtp'     => 'WP Mail SMTP',
			'wp-mail-smtp-pro' => 'WP Mail SMTP Pro',
			'fluent-smtp'      => 'FluentSMTP',
			'post-smtp'        => 'Post SMTP',
			'easy-wp-smtp'     => 'Easy WP SMTP',
		);
		$plugins = array_merge( (array) get_option( 'active_plugins', array() ), is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array() );
		$found   = array();
		foreach ( $plugins as $plugin ) {
			$folder = dirname( (string) $plugin );
			if ( isset( $known[ $folder ] ) ) {
				/* translators: %s: name of a plugin. */
				$found[] = sprintf( __( '%s is active too. Two plugins that send email get in each other’s way: deactivate one of them.', 'ligtsmtp' ), $known[ $folder ] );
			}
		}

		$file = wp_normalize_path( (string) ( new ReflectionFunction( 'wp_mail' ) )->getFileName() );
		if ( wp_normalize_path( ABSPATH . WPINC . '/pluggable.php' ) !== $file && ! $found ) {
			/* translators: %s: file. */
			$found[] = sprintf( __( 'Another plugin replaced the function wp_mail() of WordPress, so LigtSMTP may not send anything: %s', 'ligtsmtp' ), str_replace( wp_normalize_path( ABSPATH ), '', $file ) );
		}

		return $found;
	}

	/* What the forms do --------------------------------------------------------- */

	/**
	 * Saves a page.
	 */
	public static function handle_save() {
		self::check( 'save' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- check() did.
		$tab   = isset( $_POST['tab'] ) ? sanitize_key( $_POST['tab'] ) : '';
		$pages = self::pages();
		if ( empty( $pages[ $tab ] ) ) {
			wp_die( esc_html__( 'This page does not exist.', 'ligtsmtp' ), 400 );
		}
		$input = isset( $_POST['ligtsmtp'] ) && is_array( $_POST['ligtsmtp'] ) ? wp_unslash( $_POST['ligtsmtp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ligtsmtp_save_settings() does, by the definition of each setting.
		// phpcs:enable

		$errors = ligtsmtp_save_settings( $pages[ $tab ], $input );
		$args   = ligtsmtp_module( $tab ) && ligtsmtp_module( $tab )['render'] ? array( 'view' => 'settings' ) : array();
		if ( ! $errors ) {
			self::back( $tab, 'good', __( 'Saved.', 'ligtsmtp' ), array(), $args );
		}
		$typed = array();
		foreach ( array_keys( $errors ) as $key ) {
			if ( ! ligtsmtp_setting_definition( $key )['secret'] ) {
				$typed[ $key ] = sanitize_text_field( $input[ $key ] );
			}
		}
		self::back( $tab, 'bad', __( 'Not everything was saved. Look at the marked fields.', 'ligtsmtp' ), compact( 'errors', 'typed' ), $args );
	}

	/**
	 * Sends a test email, and keeps what the server said.
	 */
	public static function handle_test() {
		self::check( 'test' );

		$to = isset( $_POST['to'] ) && is_string( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check() did.
		if ( ! is_email( $to ) ) {
			self::back( 'test', 'bad', __( 'Enter a full email address, such as hello@example.com.', 'ligtsmtp' ) );
		}

		$error      = '';
		$transcript = '';
		add_action(
			'wp_mail_failed',
			function ( $failure ) use ( &$error ) {
				$error = $failure->get_error_message();
			}
		);
		$listen = function ( $mailer ) use ( &$transcript ) {
			// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's names.
			$mailer->SMTPDebug   = 2; // What both sides say. PHPMailer hides the username and password.
			$mailer->Debugoutput = function ( $line ) use ( &$transcript ) {
				$transcript .= trim( $line ) . "\n";
			};
			// phpcs:enable
		};
		add_action( 'phpmailer_init', $listen, 1001 );

		$connection = LigtSMTP_Mailer::connection();
		$name       = $connection ? ligtsmtp_module_text( $connection['id'] ) : 'WordPress';
		$site       = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$sent       = wp_mail(
			$to,
			/* translators: %s: name of the site. */
			sprintf( __( 'Test email from %s', 'ligtsmtp' ), $site ),
			/* translators: 1: address of the site, 2: name of the connection. */
			sprintf( __( "This is a test of LigtSMTP on %1\$s.\n\nIt was sent through %2\$s. If you can read this, it works.", 'ligtsmtp' ), home_url(), $name )
		);

		if ( $sent ) {
			/* translators: 1: name of the connection, 2: email address. */
			$text = sprintf( __( '%1$s accepted the test for %2$s. Look in the inbox, and in the spam folder, to see that it arrived.', 'ligtsmtp' ), $name, $to );
			self::back( 'test', 'good', $text );
		}
		/* translators: %s: reason. */
		$text = sprintf( __( 'The test was not sent. %s', 'ligtsmtp' ), $error );
		self::back( 'test', 'bad', $text, array( 'transcript' => mb_substr( wp_check_invalid_utf8( $transcript, true ), 0, 10000 ) ) );
	}

	/**
	 * Id of the email a form is about.
	 *
	 * @return object
	 */
	private static function posted_email() {
		$email = function_exists( 'ligtsmtp_email_log_get' ) ? ligtsmtp_email_log_get( isset( $_POST['email'] ) ? absint( $_POST['email'] ) : 0 ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check() did.
		if ( ! $email ) {
			self::back( 'email_log', 'warn', __( 'That email is not in the log any more.', 'ligtsmtp' ) );
		}

		return $email;
	}

	/**
	 * Sends an email of the log again.
	 */
	public static function handle_log_resend() {
		self::check( 'log_resend' );
		$email = self::posted_email();
		if ( ! ligtsmtp_email_log_can_resend( $email ) ) {
			self::back( 'email_log', 'bad', __( 'This email can’t be sent again: its text or its attachments were not kept.', 'ligtsmtp' ) );
		}
		if ( ligtsmtp_email_log_resend( $email ) ) {
			self::back( 'email_log', 'good', __( 'Sent again. It is a new line in the log.', 'ligtsmtp' ) );
		}
		self::back( 'email_log', 'bad', __( 'It could not be sent. The new line in the log says why.', 'ligtsmtp' ) );
	}

	/**
	 * Deletes an email of the log.
	 */
	public static function handle_log_delete() {
		global $wpdb;

		self::check( 'log_delete' );
		$wpdb->delete( ligtsmtp_email_log_table(), array( 'id' => self::posted_email()->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Our own table.
		self::back( 'email_log', 'good', __( 'Deleted from the log.', 'ligtsmtp' ) );
	}

	/**
	 * Empties the log.
	 */
	public static function handle_log_clear() {
		global $wpdb;

		self::check( 'log_clear' );
		if ( ligtsmtp_email_log_exists() ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', ligtsmtp_email_log_table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Our own table.
		}
		self::back( 'email_log', 'good', __( 'The log is empty.', 'ligtsmtp' ) );
	}
}
