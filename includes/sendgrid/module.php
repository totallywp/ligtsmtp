<?php
/**
 * Connection: SendGrid, through its API.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

ligtsmtp_register_module(
	'sendgrid',
	array(
		'label'       => function () {
			return __( 'SendGrid', 'ligtsmtp' );
		},
		'description' => function () {
			return __( 'Through the API of Twilio SendGrid, with one key.', 'ligtsmtp' );
		},
		'order'       => 30,
		'connection'  => array(
			'send' => function ( $mailer ) {
				require_once __DIR__ . '/sendgrid.php';
				return ligtsmtp_sendgrid_send( $mailer );
			},
		),
		'settings'    => array(
			'sendgrid_api_key' => array(
				'default'  => '',
				'secret'   => true,
				'required' => true,
				'sanitize' => 'trim',
				'field'    => function () {
					return array(
						'label' => __( 'API key', 'ligtsmtp' ),
						'help'  => __( 'Make one in SendGrid under Settings > API Keys, with restricted access and only “Mail Send”.', 'ligtsmtp' ),
					);
				},
			),
			'sendgrid_region'  => array(
				'default'  => 'global',
				'sanitize' => function ( $value ) {
					return 'eu' === $value ? 'eu' : 'global';
				},
				'field'    => function () {
					return array(
						'type'    => 'segmented',
						'label'   => __( 'Region', 'ligtsmtp' ),
						'help'    => __( 'EU is only for the key of an EU subuser. Every other key needs Global.', 'ligtsmtp' ),
						'options' => array(
							'global' => __( 'Global', 'ligtsmtp' ),
							'eu'     => __( 'EU', 'ligtsmtp' ),
						),
					);
				},
			),
		),
	)
);
