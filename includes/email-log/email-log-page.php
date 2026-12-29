<?php
/**
 * The page of the email log: the list, and one email.
 *
 * @package LigtSMTP
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the page.
 */
function ligtsmtp_email_log_page() {
	UI::body_start();
	$id = absint( LigtSMTP_Admin::query( 'email' ) );
	if ( $id ) {
		ligtsmtp_email_log_page_email( ligtsmtp_email_log_get( $id ) );
	} else {
		ligtsmtp_email_log_page_list();
	}
	UI::body_end();
}

/**
 * Status of an email, as HTML.
 *
 * @param object $email Row.
 * @return string
 */
function ligtsmtp_email_log_status( $email ) {
	return 'sent' === $email->status ? UI::get( 'status', __( 'Sent', 'ligtsmtp' ), 'good' ) : UI::get( 'status', __( 'Failed', 'ligtsmtp' ), 'bad' );
}

/**
 * Name of who sent an email.
 *
 * @param string $source Such as plugin:woocommerce.
 * @return string
 */
function ligtsmtp_email_log_source_name( $source ) {
	$parts = explode( ':', $source, 2 );
	if ( ! isset( $parts[1] ) ) {
		return 'WordPress';
	}
	/* translators: %s: folder of a plugin. */
	$plugin = __( 'Plugin: %s', 'ligtsmtp' );
	/* translators: %s: folder of a theme. */
	$theme = __( 'Theme: %s', 'ligtsmtp' );

	return sprintf( 'theme' === $parts[0] ? $theme : $plugin, $parts[1] );
}

/**
 * Date and time in the time zone of the site.
 *
 * @param object $email Row.
 * @return string
 */
function ligtsmtp_email_log_date( $email ) {
	return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) strtotime( $email->sent_at . ' UTC' ) );
}

/**
 * Prints the list.
 */
function ligtsmtp_email_log_page_list() {
	global $wpdb;

	UI::title(
		ligtsmtp_module_text( 'email_log' ),
		array(
			'text' => ligtsmtp_setting( 'email_log_days' )
				/* translators: %d: number of days. */
				? sprintf( _n( 'Every email of this site from the last %d day.', 'Every email of this site from the last %d days.', ligtsmtp_setting( 'email_log_days' ), 'ligtsmtp' ), ligtsmtp_setting( 'email_log_days' ) )
				: __( 'Every email of this site.', 'ligtsmtp' ),
			'link' => array( __( 'Settings', 'ligtsmtp' ) => LigtSMTP_Admin::url( 'email_log', array( 'view' => 'settings' ) ) ),
		)
	);
	LigtSMTP_Admin::done();

	$per_page = 25;
	$search   = LigtSMTP_Admin::query( 'search' );
	$status   = in_array( LigtSMTP_Admin::query( 'status' ), array( 'sent', 'failed' ), true ) ? LigtSMTP_Admin::query( 'status' ) : '';
	$page     = max( 1, absint( LigtSMTP_Admin::query( 'paged' ) ) );
	$like     = '%' . $wpdb->esc_like( $search ) . '%';
	$where    = $wpdb->prepare( "( '' = %s OR status = %s ) AND ( '' = %s OR recipients LIKE %s OR subject LIKE %s )", $status, $status, $search, $like, $like );
	$table    = ligtsmtp_email_log_table();

	// phpcs:disable WordPress.DB -- Our own table; $where is prepared above.
	$total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE $where" );
	$emails = $wpdb->get_results( "SELECT id, sent_at, status, connection, source, recipients, subject FROM $table WHERE $where ORDER BY id DESC " . $wpdb->prepare( 'LIMIT %d OFFSET %d', $per_page, ( $page - 1 ) * $per_page ) );
	// phpcs:enable
	$filtered = '' !== $search || '' !== $status;

	if ( ! $total && ! $filtered ) {
		UI::panel_start();
		UI::empty_state( __( 'No emails yet', 'ligtsmtp' ), __( 'The next email this site sends is the first in this list.', 'ligtsmtp' ), 'mail', __( 'Send a test', 'ligtsmtp' ), LigtSMTP_Admin::url( 'test' ) );
		UI::panel_end();
		return;
	}

	echo '<div class="ligtsmtp-bar"><form method="get" action="' . esc_url( admin_url( 'options-general.php' ) ) . '">';
	echo '<input type="hidden" name="page" value="' . esc_attr( LigtSMTP_Admin::PAGE ) . '" /><input type="hidden" name="tab" value="email_log" />';
	UI::control(
		array(
			'type'       => 'select',
			'name'       => 'status',
			'value'      => $status,
			'options'    => array(
				''       => __( 'Sent and failed', 'ligtsmtp' ),
				'sent'   => __( 'Sent', 'ligtsmtp' ),
				'failed' => __( 'Failed', 'ligtsmtp' ),
			),
			'attributes' => array( 'aria-label' => __( 'Status', 'ligtsmtp' ) ),
		)
	);
	UI::control(
		array(
			'type'       => 'search',
			'name'       => 'search',
			'value'      => $search,
			'attributes' => array(
				'aria-label'  => __( 'Search in recipients and subjects', 'ligtsmtp' ),
				'placeholder' => __( 'Recipient or subject', 'ligtsmtp' ),
			),
		)
	);
	UI::button( __( 'Search', 'ligtsmtp' ), array( 'type' => 'submit' ) );
	echo '</form>';
	LigtSMTP_Admin::action_button(
		'log_clear',
		__( 'Empty the log', 'ligtsmtp' ),
		array(
			'variant'    => 'danger',
			'attributes' => array(
				'data-twpa-confirm'        => __( 'Empty the log?', 'ligtsmtp' ),
				'data-twpa-confirm-text'   => __( 'All emails in it are deleted, also those that are not in this list. This can’t be undone.', 'ligtsmtp' ),
				'data-twpa-confirm-button' => __( 'Empty the log', 'ligtsmtp' ),
			),
		)
	);
	echo '</div>';

	UI::panel_start();
	if ( ! $emails ) {
		UI::empty_state( __( 'Nothing found', 'ligtsmtp' ), __( 'No email in the log matches this.', 'ligtsmtp' ), 'search', __( 'Show everything', 'ligtsmtp' ), LigtSMTP_Admin::url( 'email_log' ) );
	} else {
		UI::table(
			array(
				'subject'    => __( 'Subject', 'ligtsmtp' ),
				'recipients' => __( 'To', 'ligtsmtp' ),
				'status'     => __( 'Status', 'ligtsmtp' ),
				'source'     => __( 'Sent by', 'ligtsmtp' ),
				'date'       => __( 'Date', 'ligtsmtp' ),
			),
			array_map(
				function ( $email ) {
					return array(
						'subject'    => array( 'html' => '<a href="' . esc_url( LigtSMTP_Admin::url( 'email_log', array( 'email' => $email->id ) ) ) . '">' . esc_html( '' !== $email->subject ? $email->subject : __( '(no subject)', 'ligtsmtp' ) ) . '</a>' ),
						'recipients' => mb_strlen( $email->recipients ) > 60 ? mb_substr( $email->recipients, 0, 60 ) . '…' : $email->recipients,
						'status'     => array( 'html' => ligtsmtp_email_log_status( $email ) ),
						'source'     => ligtsmtp_email_log_source_name( $email->source ),
						'date'       => ligtsmtp_email_log_date( $email ),
					);
				},
				$emails
			),
			array( 'caption' => ligtsmtp_module_text( 'email_log' ) )
		);
	}
	UI::panel_end();

	$pages = (int) ceil( $total / $per_page );
	if ( $pages > 1 ) {
		$url = function ( $number ) use ( $search, $status ) {
			return LigtSMTP_Admin::url( 'email_log', array_filter( array( 'search' => rawurlencode( $search ), 'status' => $status, 'paged' => $number ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		};
		echo '<nav class="ligtsmtp-bar" aria-label="' . esc_attr__( 'Pages', 'ligtsmtp' ) . '">';
		if ( $page > 1 ) {
			UI::button( __( 'Newer', 'ligtsmtp' ), array( 'url' => $url( $page - 1 ) ) );
		}
		/* translators: 1: page, 2: number of pages. */
		echo '<span class="twpa-quiet">' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'ligtsmtp' ), $page, $pages ) ) . '</span>';
		if ( $page < $pages ) {
			UI::button( __( 'Older', 'ligtsmtp' ), array( 'url' => $url( $page + 1 ) ) );
		}
		echo '</nav>';
	}
}

/**
 * Prints one email.
 *
 * @param object|null $email Row.
 */
function ligtsmtp_email_log_page_email( $email ) {
	$back = array( __( 'Back to the log', 'ligtsmtp' ) => LigtSMTP_Admin::url( 'email_log' ) );
	if ( ! $email ) {
		UI::title( __( 'Email', 'ligtsmtp' ), array( 'link' => $back ) );
		UI::notice( esc_html__( 'This email is not in the log any more.', 'ligtsmtp' ), 'warn' );
		return;
	}

	UI::title( '' !== $email->subject ? $email->subject : __( '(no subject)', 'ligtsmtp' ), array( 'link' => $back ) );
	LigtSMTP_Admin::done();
	if ( '' !== $email->error ) {
		UI::notice( esc_html( $email->error ), 'bad', array( 'title' => __( 'Not sent', 'ligtsmtp' ) ) );
	}

	$connection = '' !== $email->connection ? ligtsmtp_module_text( $email->connection ) : 'WordPress';
	$rows       = array(
		__( 'Status', 'ligtsmtp' )      => array( 'html' => ligtsmtp_email_log_status( $email ) ),
		__( 'Date', 'ligtsmtp' )        => ligtsmtp_email_log_date( $email ),
		__( 'From', 'ligtsmtp' )        => $email->sender,
		__( 'To', 'ligtsmtp' )          => $email->recipients,
		__( 'Headers', 'ligtsmtp' )     => array( 'html' => nl2br( esc_html( $email->headers ) ) ),
		__( 'Attachments', 'ligtsmtp' ) => array( 'html' => nl2br( esc_html( $email->attachments ) ) ),
		__( 'Sent by', 'ligtsmtp' )     => ligtsmtp_email_log_source_name( $email->source ),
		__( 'Connection', 'ligtsmtp' )  => '' !== $connection ? $connection : $email->connection,
		__( 'Message ID', 'ligtsmtp' )  => $email->message_id,
	);
	$table      = array();
	foreach ( $rows as $name => $value ) {
		if ( '' !== $value && array( 'html' => '' ) !== $value ) {
			$table[] = compact( 'name', 'value' );
		}
	}
	UI::panel_start();
	UI::table(
		array(
			'name'  => __( 'About', 'ligtsmtp' ),
			'value' => __( 'This email', 'ligtsmtp' ),
		),
		$table
	);
	UI::panel_end();

	if ( null !== $email->body ) {
		UI::panel_start( __( 'Text', 'ligtsmtp' ) );
		if ( 'text/html' === $email->content_type ) {
			// The email can't run scripts, send forms or read this page.
			printf( '<iframe class="ligtsmtp-email" sandbox="" referrerpolicy="no-referrer" title="%1$s" srcdoc="%2$s"></iframe>', esc_attr__( 'Text of the email', 'ligtsmtp' ), esc_attr( '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src https: data:; style-src \'unsafe-inline\'">' . $email->body ) );
		} else {
			echo '<pre class="ligtsmtp-text">' . esc_html( $email->body ) . '</pre>';
		}
		UI::panel_end();
	} else {
		UI::notice( esc_html__( 'The text of this email was not kept. You can change that in the settings of the log.', 'ligtsmtp' ) );
	}

	echo '<div class="ligtsmtp-bar">';
	if ( ligtsmtp_email_log_can_resend( $email ) ) {
		LigtSMTP_Admin::action_button(
			'log_resend',
			__( 'Send again', 'ligtsmtp' ),
			array(
				'icon'       => 'refresh',
				'attributes' => array(
					'data-twpa-confirm'        => __( 'Send this email again?', 'ligtsmtp' ),
					/* translators: %s: email addresses. */
					'data-twpa-confirm-text'   => sprintf( __( 'It goes to %s, and to everybody in Cc and Bcc.', 'ligtsmtp' ), $email->recipients ),
					'data-twpa-confirm-button' => __( 'Send again', 'ligtsmtp' ),
					'data-twpa-confirm-danger' => 'false',
				),
			),
			array( 'email' => $email->id )
		);
	} elseif ( null !== $email->body ) {
		echo '<span class="twpa-quiet">' . esc_html__( 'It can’t be sent again: attachments are not kept.', 'ligtsmtp' ) . '</span>';
	}
	LigtSMTP_Admin::action_button(
		'log_delete',
		__( 'Delete from the log', 'ligtsmtp' ),
		array(
			'variant'    => 'danger',
			'attributes' => array( 'data-twpa-confirm' => __( 'Delete this email from the log?', 'ligtsmtp' ) ),
		),
		array( 'email' => $email->id )
	);
	echo '</div>';
}
