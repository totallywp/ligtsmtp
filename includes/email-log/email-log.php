<?php
/**
 * The email log: writing it, cleaning it, and personal data.
 *
 * An email is written once, after WordPress sent it or failed to.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- A table of our own, that has to be right now.

/** Raise when the table changes. */
const LIGTSMTP_EMAIL_LOG_SCHEMA = '1';

/**
 * Hooks the log. Cleaning up and personal data go on while the log is off.
 *
 * @param bool $active Whether the log is on.
 */
function ligtsmtp_email_log_setup( $active ) {
	if ( $active ) {
		add_action( 'init', 'ligtsmtp_email_log_install' );
		// After everything that changes the email.
		add_filter( 'wp_mail', 'ligtsmtp_email_log_remember', PHP_INT_MAX );
		add_action( 'wp_mail_succeeded', 'ligtsmtp_email_log_succeeded' );
		add_action( 'wp_mail_failed', 'ligtsmtp_email_log_failed' );
	}

	add_filter( 'wpmu_drop_tables', 'ligtsmtp_email_log_drop_table', 10, 2 );

	if ( ! ligtsmtp_email_log_exists() && ! $active ) {
		return;
	}
	add_action( 'ligtsmtp_email_log_cleanup', 'ligtsmtp_email_log_cleanup' );
	add_action(
		'init',
		function () {
			if ( ! wp_next_scheduled( 'ligtsmtp_email_log_cleanup' ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ligtsmtp_email_log_cleanup' );
			}
		}
	);
	add_filter(
		'wp_privacy_personal_data_exporters',
		function ( $exporters ) {
			$exporters['ligtsmtp-email-log'] = array(
				'exporter_friendly_name' => __( 'Email log', 'ligtsmtp' ),
				'callback'               => 'ligtsmtp_email_log_export',
			);
			return $exporters;
		}
	);
	add_filter(
		'wp_privacy_personal_data_erasers',
		function ( $erasers ) {
			$erasers['ligtsmtp-email-log'] = array(
				'eraser_friendly_name' => __( 'Email log', 'ligtsmtp' ),
				'callback'             => 'ligtsmtp_email_log_erase',
			);
			return $erasers;
		}
	);
}

/**
 * Name of the table on this site.
 *
 * @return string
 */
function ligtsmtp_email_log_table() {
	global $wpdb;

	return $wpdb->prefix . 'ligtsmtp_email_log';
}

/**
 * Whether the table was made.
 *
 * @return bool
 */
function ligtsmtp_email_log_exists() {
	return false !== get_option( 'ligtsmtp_email_log_schema' );
}

/**
 * Makes the table, or changes it after an update.
 */
function ligtsmtp_email_log_install() {
	global $wpdb;

	if ( get_option( 'ligtsmtp_email_log_schema' ) === LIGTSMTP_EMAIL_LOG_SCHEMA ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = ligtsmtp_email_log_table();
	dbDelta(
		"CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL auto_increment,
			sent_at datetime NOT NULL,
			status varchar(10) NOT NULL,
			connection varchar(40) NOT NULL default '',
			source varchar(190) NOT NULL default '',
			sender varchar(320) NOT NULL default '',
			recipients text NOT NULL,
			subject text NOT NULL,
			headers text NOT NULL,
			content_type varchar(100) NOT NULL default '',
			body longtext NULL,
			attachments text NOT NULL,
			message_id varchar(255) NOT NULL default '',
			error text NOT NULL,
			PRIMARY KEY  (id),
			KEY sent_at (sent_at),
			KEY status (status)
		) {$wpdb->get_charset_collate()};"
	);
	update_option( 'ligtsmtp_email_log_schema', LIGTSMTP_EMAIL_LOG_SCHEMA );
}

/**
 * Has the table dropped together with a site of a multisite.
 *
 * @param string[] $tables  Tables.
 * @param int      $site_id Site.
 * @return string[]
 */
function ligtsmtp_email_log_drop_table( $tables, $site_id ) {
	global $wpdb;

	$tables[] = $wpdb->get_blog_prefix( $site_id ) . 'ligtsmtp_email_log';

	return $tables;
}

/**
 * Remembers the email as it was given to wp_mail(): afterwards WordPress has taken
 * the headers apart.
 *
 * @param array<string, mixed>|null $atts Arguments of wp_mail(), or null to ask for them.
 * @return array<string, mixed>
 */
function ligtsmtp_email_log_remember( $atts = null ) {
	static $email = array();

	if ( null === $atts ) {
		return $email;
	}
	$email = $atts;

	return $atts;
}

/**
 * Logs an email that was sent.
 *
 * @param array<string, mixed> $data What wp_mail() sent.
 */
function ligtsmtp_email_log_succeeded( $data ) {
	ligtsmtp_email_log_add( 'sent', $data, '' );
}

/**
 * Logs an email that was not sent.
 *
 * @param WP_Error $error What went wrong.
 */
function ligtsmtp_email_log_failed( $error ) {
	ligtsmtp_email_log_add( 'failed', (array) $error->get_error_data(), $error->get_error_message() );
}

/**
 * Writes an email to the log.
 *
 * @param string               $status sent or failed.
 * @param array<string, mixed> $data   What wp_mail() told.
 * @param string               $error  What went wrong.
 */
function ligtsmtp_email_log_add( $status, $data, $error ) {
	global $wpdb, $phpmailer;

	ligtsmtp_email_log_install();

	$email  = array_merge( $data, ligtsmtp_email_log_remember() );
	$mailer = $phpmailer instanceof PHPMailer\PHPMailer\PHPMailer ? $phpmailer : null;
	$lines  = function ( $value ) {
		return implode( "\n", array_filter( array_map( 'trim', is_array( $value ) ? array_map( 'strval', $value ) : explode( "\n", str_replace( "\r", '', (string) $value ) ) ) ) );
	};

	// Headers can also be given as name => value.
	$headers = $email['headers'] ?? '';
	if ( is_array( $headers ) ) {
		foreach ( $headers as $name => $value ) {
			$headers[ $name ] = is_string( $name ) ? $name . ': ' . $value : $value;
		}
	}
	$recipients = $email['to'] ?? '';

	// A file can be given as name => path; the name is what the recipient sees.
	$files = $email['attachments'] ?? '';
	$files = is_array( $files ) ? $files : explode( "\n", $lines( $files ) );
	foreach ( $files as $name => $path ) {
		$files[ $name ] = is_string( $name ) && '' !== $name ? $name : wp_basename( (string) $path );
	}
	$files = array_filter( $files );

	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's names.
	$row = array(
		'sent_at'      => gmdate( 'Y-m-d H:i:s' ),
		'status'       => $status,
		'connection'   => LigtSMTP_Mailer::$connection,
		'source'       => substr( ligtsmtp_email_log_source(), 0, 190 ),
		'sender'       => $mailer ? substr( $mailer->From, 0, 320 ) : '',
		'recipients'   => is_array( $recipients ) ? implode( ', ', $recipients ) : (string) $recipients,
		'subject'      => (string) ( $email['subject'] ?? '' ),
		'headers'      => $lines( $headers ),
		'content_type' => $mailer ? substr( LigtSMTP_Mailer::content_type( $mailer ), 0, 100 ) : '',
		'attachments'  => implode( "\n", $files ),
		'message_id'   => 'sent' === $status ? substr( '' !== LigtSMTP_Mailer::$message_id ? LigtSMTP_Mailer::$message_id : ( $mailer ? $mailer->getLastMessageID() : '' ), 0, 255 ) : '',
		'error'        => $error,
	);
	// phpcs:enable
	if ( ligtsmtp_setting( 'email_log_content' ) ) {
		$row['body'] = (string) ( $email['message'] ?? '' );
	}

	$wpdb->insert( ligtsmtp_email_log_table(), $row );
}

/**
 * Who called wp_mail(): the plugin or theme nearest to it, else WordPress.
 *
 * @return string Such as plugin:woocommerce, theme:twentytwentyfive or wordpress.
 */
function ligtsmtp_email_log_source() {
	$folders = array(
		'plugin' => array( WP_PLUGIN_DIR, WPMU_PLUGIN_DIR ),
		'theme'  => array( get_theme_root() ),
	);
	$inside  = true; // Until wp_mail() itself, the calls are about sending and logging.

	foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $call ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Reads who called.
		$inside = $inside && 'wp_mail' !== $call['function'];
		if ( $inside || empty( $call['file'] ) ) {
			continue;
		}
		$file = wp_normalize_path( $call['file'] );
		foreach ( $folders as $kind => $paths ) {
			foreach ( $paths as $path ) {
				$path = trailingslashit( wp_normalize_path( (string) realpath( $path ) ) );
				if ( '/' !== $path && 0 === strpos( wp_normalize_path( (string) realpath( $file ) ), $path ) ) {
					return $kind . ':' . basename( explode( '/', substr( wp_normalize_path( (string) realpath( $file ) ), strlen( $path ) ) )[0], '.php' );
				}
			}
		}
	}

	return 'wordpress';
}

/**
 * Deletes what is older than the setting.
 */
function ligtsmtp_email_log_cleanup() {
	global $wpdb;

	$days = ligtsmtp_setting( 'email_log_days' );
	if ( $days > 0 && ligtsmtp_email_log_exists() ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE sent_at < %s', ligtsmtp_email_log_table(), gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}
}

/**
 * One email of the log.
 *
 * @param int $id Id.
 * @return object|null
 */
function ligtsmtp_email_log_get( $id ) {
	global $wpdb;

	return ligtsmtp_email_log_exists() ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', ligtsmtp_email_log_table(), $id ) ) : null;
}

/**
 * Whether an email of the log can be sent again: its text was kept and it had
 * no attachments, which are not kept.
 *
 * @param object $email Row.
 * @return bool
 */
function ligtsmtp_email_log_can_resend( $email ) {
	return null !== $email->body && '' === $email->attachments;
}

/**
 * Sends an email of the log again.
 *
 * @param object $email Row.
 * @return bool
 */
function ligtsmtp_email_log_resend( $email ) {
	$headers = array_filter( explode( "\n", $email->headers ) );
	// A plugin can have set the type with a filter in place of a header.
	if ( '' !== $email->content_type && ! preg_grep( '/^content-type\s*:/i', $headers ) ) {
		$headers[] = 'Content-Type: ' . $email->content_type;
	}

	return wp_mail( $email->recipients, $email->subject, $email->body, $headers );
}

/**
 * The emails to or about an address. The database finds candidates, and then only
 * those with exactly this address count: jan@example.com is not arjan@example.com.
 *
 * @param string $address Email address.
 * @param int    $after   Only ids above this.
 * @param int    $limit   Number of candidates to look at.
 * @return array{emails: object[], last: int, done: bool}
 */
function ligtsmtp_email_log_of( $address, $after, $limit ) {
	global $wpdb;

	$like = '%' . $wpdb->esc_like( $address ) . '%';
	$rows = ! ligtsmtp_email_log_exists() ? array() : (array) $wpdb->get_results(
		$wpdb->prepare( 'SELECT * FROM %i WHERE id > %d AND ( recipients LIKE %s OR headers LIKE %s ) ORDER BY id LIMIT %d', ligtsmtp_email_log_table(), $after, $like, $like, $limit )
	);
	$last = $rows ? (int) end( $rows )->id : $after;

	return array(
		'emails' => array_values(
			array_filter(
				$rows,
				function ( $row ) use ( $address ) {
					return (bool) preg_match( '/(^|[\s,;:<>"\'])' . preg_quote( $address, '/' ) . '($|[\s,;<>"\'])/i', $row->recipients . "\n" . $row->headers );
				}
			)
		),
		'last'   => $last,
		'done'   => count( $rows ) < $limit,
	);
}

/**
 * Personal data export.
 *
 * @param string $address Email address.
 * @return array<string, mixed>
 */
function ligtsmtp_email_log_export( $address ) {
	$items = array();
	$after = 0;
	do {
		$found = ligtsmtp_email_log_of( $address, $after, 500 );
		$after = $found['last'];
		foreach ( $found['emails'] as $email ) {
			$items[] = array(
				'group_id'    => 'ligtsmtp-email-log',
				'group_label' => __( 'Emails sent by this site', 'ligtsmtp' ),
				'item_id'     => 'ligtsmtp-email-' . $email->id,
				'data'        => array(
					array(
						'name'  => __( 'Date', 'ligtsmtp' ),
						'value' => $email->sent_at . ' UTC',
					),
					array(
						'name'  => __( 'To', 'ligtsmtp' ),
						'value' => $email->recipients,
					),
					array(
						'name'  => __( 'Subject', 'ligtsmtp' ),
						'value' => $email->subject,
					),
				),
			);
		}
	} while ( ! $found['done'] );

	return array(
		'data' => $items,
		'done' => true,
	);
}

/**
 * Personal data erasure.
 *
 * @param string $address Email address.
 * @return array<string, mixed>
 */
function ligtsmtp_email_log_erase( $address ) {
	global $wpdb;

	$removed = 0;
	$after   = 0;
	do {
		$found = ligtsmtp_email_log_of( $address, $after, 500 );
		$after = $found['last'];
		foreach ( $found['emails'] as $email ) {
			$removed += (int) $wpdb->delete( ligtsmtp_email_log_table(), array( 'id' => $email->id ) );
		}
	} while ( ! $found['done'] );

	return array(
		'items_removed'  => $removed,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);
}
