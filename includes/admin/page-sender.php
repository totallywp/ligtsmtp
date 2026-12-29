<?php
/**
 * Sender: the name and address emails come from.
 *
 * @package LigtSMTP
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

self::form_start( 'sender' );
UI::title( __( 'Sender', 'ligtsmtp' ), array( 'text' => __( 'Who your emails come from. Use an address of a domain that is verified at your email service.', 'ligtsmtp' ) ) );
self::done();
UI::panel_start( '', array( 'narrow' => true ) );
self::field(
	'from_email',
	array(
		'type'       => 'email',
		'label'      => __( 'Email address', 'ligtsmtp' ),
		'attributes' => array( 'placeholder' => LigtSMTP_Mailer::default_from() ),
	)
);
self::field(
	'from_name',
	array(
		'label'      => __( 'Name', 'ligtsmtp' ),
		'attributes' => array( 'placeholder' => 'WordPress' ),
	)
);
self::field(
	'force_from',
	array(
		'label' => __( 'Use these for every email', 'ligtsmtp' ),
		'help'  => __( 'Also when a plugin, such as a shop or a contact form, sets a sender of its own. Switch it on when your email service refuses other senders.', 'ligtsmtp' ),
	)
);
UI::panel_end();
self::form_end();
