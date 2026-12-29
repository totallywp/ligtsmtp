<?php
/**
 * Connection: any SMTP server.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

ligtsmtp_register_module(
	'smtp',
	array(
		'label'       => function () {
			return __( 'SMTP', 'ligtsmtp' );
		},
		'description' => function () {
			return __( 'Any mail server: of your host, your mailbox or an email service.', 'ligtsmtp' );
		},
		'order'       => 10,
		'connection'  => array(
			'configure' => function ( $mailer ) {
				require_once __DIR__ . '/smtp.php';
				ligtsmtp_smtp_configure( $mailer );
			},
		),
		'settings'    => array(
			'smtp_host'       => array(
				'default'  => '',
				'required' => true,
				'sanitize' => function ( $value ) {
					return '' === $value || preg_match( '/^(\[[0-9a-f:.]+\]|[a-z0-9._-]+)$/i', $value ) ? $value : new WP_Error( 'host', __( 'Enter only the name of the server, such as smtp.example.com. The port and encryption have their own fields.', 'ligtsmtp' ) );
				},
				'field'    => function () {
					return array(
						'label'      => __( 'Server', 'ligtsmtp' ),
						'attributes' => array(
							'placeholder'  => 'smtp.example.com',
							'autocomplete' => 'off',
							'spellcheck'   => 'false',
						),
					);
				},
			),
			'smtp_encryption' => array(
				'default'  => 'tls',
				'sanitize' => function ( $value ) {
					return in_array( $value, array( 'tls', 'ssl', 'none' ), true ) ? $value : 'tls';
				},
				'field'    => function () {
					return array(
						'type'    => 'segmented',
						'label'   => __( 'Encryption', 'ligtsmtp' ),
						'help'    => __( 'Use “None” only for a server on this computer or network: passwords and emails are then readable on the way.', 'ligtsmtp' ),
						'options' => array(
							'tls'  => 'STARTTLS',
							'ssl'  => 'SSL/TLS',
							'none' => __( 'None', 'ligtsmtp' ),
						),
					);
				},
			),
			'smtp_port'       => array(
				'default'  => 587,
				'sanitize' => function ( $value ) {
					return ctype_digit( $value ) && $value >= 1 && $value <= 65535 ? $value : new WP_Error( 'port', __( 'Enter a number from 1 to 65535.', 'ligtsmtp' ) );
				},
				'field'    => function () {
					return array(
						'type'       => 'number',
						'label'      => __( 'Port', 'ligtsmtp' ),
						'size'       => 'small',
						'help'       => __( 'Usually 587 for STARTTLS and 465 for SSL/TLS.', 'ligtsmtp' ),
						'attributes' => array(
							'min' => 1,
							'max' => 65535,
						),
					);
				},
			),
			'smtp_auth'       => array(
				'default' => true,
				'field'   => function () {
					return array( 'label' => __( 'The server asks for a username and password', 'ligtsmtp' ) );
				},
			),
			'smtp_username'   => array(
				'default'  => '',
				'parent'   => 'smtp_auth',
				'required' => function () {
					return ligtsmtp_setting( 'smtp_auth' );
				},
				'field'    => function () {
					return array(
						'label'      => __( 'Username', 'ligtsmtp' ),
						'attributes' => array(
							'autocomplete' => 'off',
							'spellcheck'   => 'false',
						),
					);
				},
			),
			'smtp_password'   => array(
				'default'  => '',
				'parent'   => 'smtp_auth',
				'secret'   => true,
				'required' => function () {
					return ligtsmtp_setting( 'smtp_auth' );
				},
				'field'    => function () {
					return array(
						'label' => __( 'Password', 'ligtsmtp' ),
						'help'  => __( 'Gmail and Microsoft accounts with two-step sign-in need an app password.', 'ligtsmtp' ),
					);
				},
			),
		),
	)
);
