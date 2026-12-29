<?php
/**
 * Feature: a log of every email the site sends.
 *
 * Also loaded by uninstall.php, without the plugin: only callables here.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

ligtsmtp_register_module(
	'email_log',
	array(
		'label'       => function () {
			return __( 'Email log', 'ligtsmtp' );
		},
		'description' => function () {
			return __( 'Keeps a list of every email: to whom, when, which plugin sent it, and what the mail server said.', 'ligtsmtp' );
		},
		'order'       => 10,
		'settings'    => array(
			'email_log_content' => array(
				'default' => false,
				'field'   => function () {
					return array(
						'label' => __( 'Also keep the text of emails', 'ligtsmtp' ),
						'help'  => __( 'Needed to read an email or send it again. Emails can hold private things, such as a link to set a new password: every administrator of this site can then read them.', 'ligtsmtp' ),
					);
				},
			),
			'email_log_days'    => array(
				'default'  => 30,
				'sanitize' => function ( $value ) {
					return ctype_digit( $value ) && $value <= 3650 ? $value : new WP_Error( 'days', __( 'Enter a number of days from 0 to 3650.', 'ligtsmtp' ) );
				},
				'field'    => function () {
					return array(
						'type'       => 'number',
						'label'      => __( 'Delete after', 'ligtsmtp' ),
						'after'      => __( 'days', 'ligtsmtp' ),
						'size'       => 'small',
						'help'       => __( 'Use 0 to keep everything.', 'ligtsmtp' ),
						'attributes' => array(
							'min' => 0,
							'max' => 3650,
						),
					);
				},
			),
		),
		'render'      => function () {
			require_once __DIR__ . '/email-log-page.php';
			ligtsmtp_email_log_page();
		},
		'load'        => function ( $active ) {
			require_once __DIR__ . '/email-log.php';
			ligtsmtp_email_log_setup( $active );
		},
		'options'     => array( 'ligtsmtp_email_log_schema' ),
		'tables'      => array( 'ligtsmtp_email_log' ),
		'cron'        => array( 'ligtsmtp_email_log_cleanup' ),
	)
);
