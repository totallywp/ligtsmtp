<?php
/**
 * Send a test.
 *
 * @package LigtSMTP
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ligtsmtp_sends = LigtSMTP_Mailer::connection();

UI::body_start();
UI::title(
	__( 'Send a test', 'ligtsmtp' ),
	/* translators: %s: name of the connection. */
	array( 'text' => sprintf( __( 'Sends a short email through %s, with the settings that are saved.', 'ligtsmtp' ), esc_html( $ligtsmtp_sends ? ligtsmtp_module_text( $ligtsmtp_sends['id'] ) : 'WordPress' ) ) )
);
$ligtsmtp_done = self::done();

if ( ! empty( $ligtsmtp_done['transcript'] ) ) {
	UI::panel_start( __( 'What was said', 'ligtsmtp' ) );
	echo '<pre class="ligtsmtp-text">' . esc_html( $ligtsmtp_done['transcript'] ) . '</pre>';
	UI::panel_end();
}

printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
wp_nonce_field( 'ligtsmtp_test' );
echo '<input type="hidden" name="action" value="ligtsmtp_test" />';
UI::panel_start( '', array( 'narrow' => true ) );
UI::field(
	array(
		'type'     => 'email',
		'name'     => 'to',
		'label'    => __( 'Send to', 'ligtsmtp' ),
		'value'    => wp_get_current_user()->user_email,
		'required' => true,
	)
);
UI::panel_end();
UI::button(
	__( 'Send test', 'ligtsmtp' ),
	array(
		'variant'    => 'primary',
		'type'       => 'submit',
		'icon'       => 'mail',
		'attributes' => array( 'class' => 'ligtsmtp-below' ),
	)
);
echo '</form>';
UI::body_end();
