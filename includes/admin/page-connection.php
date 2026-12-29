<?php
/**
 * Connection: how the site sends.
 *
 * @package LigtSMTP
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ligtsmtp_chosen = ligtsmtp_setting( 'connection' );
$ligtsmtp_sends  = LigtSMTP_Mailer::connection();

self::form_start( 'connection' );
UI::title( __( 'Connection', 'ligtsmtp' ), array( 'text' => __( 'How this site sends its email.', 'ligtsmtp' ) ) );
self::done();

foreach ( self::conflicts() as $ligtsmtp_conflict ) {
	UI::notice( esc_html( $ligtsmtp_conflict ), 'warn' );
}

if ( $ligtsmtp_sends ) {
	/* translators: 1: name of the connection, 2: link to the test page. */
	UI::notice( sprintf( __( 'Email goes through %1$s. %2$s', 'ligtsmtp' ), esc_html( ligtsmtp_module_text( $ligtsmtp_sends['id'] ) ), '<a href="' . esc_url( self::url( 'test' ) ) . '">' . esc_html__( 'Send a test', 'ligtsmtp' ) . '</a>' ), 'good' );
} elseif ( '' !== $ligtsmtp_chosen ) {
	UI::notice( esc_html( self::problem() ), 'warn' );
}

$ligtsmtp_options = array( '' => array( __( 'WordPress', 'ligtsmtp' ), __( 'As without this plugin: PHP hands the email to the server. It often lands in spam.', 'ligtsmtp' ) ) );
foreach ( ligtsmtp_modules( 'connection' ) as $ligtsmtp_id => $ligtsmtp_module ) {
	$ligtsmtp_name                    = ligtsmtp_module_text( $ligtsmtp_id );
	$ligtsmtp_options[ $ligtsmtp_id ] = array( 'pro' === $ligtsmtp_module['edition'] ? $ligtsmtp_name . ' (' . __( 'Pro', 'ligtsmtp' ) . ')' : $ligtsmtp_name, ligtsmtp_module_text( $ligtsmtp_id, 'description' ) );
}
UI::panel_start();
self::field(
	'connection',
	array(
		'type'    => 'cards',
		'id'      => 'ligtsmtp-connection',
		'label'   => __( 'Send through', 'ligtsmtp' ),
		'options' => $ligtsmtp_options,
	)
);
UI::panel_end();

// Without JavaScript every panel shows; assets/admin.js shows the one that is chosen.
echo '<noscript><style>[data-ligtsmtp-connection][hidden]{display:block!important}</style></noscript>';
foreach ( ligtsmtp_modules( 'connection' ) as $ligtsmtp_id => $ligtsmtp_module ) {
	printf( '<div data-ligtsmtp-connection="%1$s"%2$s>', esc_attr( $ligtsmtp_id ), $ligtsmtp_id === $ligtsmtp_chosen ? '' : ' hidden' );
	UI::panel_start( ligtsmtp_module_text( $ligtsmtp_id ), array( 'narrow' => true ) );
	self::fields( $ligtsmtp_id );
	UI::panel_end();
	echo '</div>';
}

self::form_end();
