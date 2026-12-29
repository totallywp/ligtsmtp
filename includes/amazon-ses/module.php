<?php
/**
 * Connection: Amazon SES, through its API.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

ligtsmtp_register_module(
	'amazon_ses',
	array(
		'label'       => function () {
			return __( 'Amazon SES', 'ligtsmtp' );
		},
		'description' => function () {
			return __( 'Through the API, so it also works where the host blocks SMTP.', 'ligtsmtp' );
		},
		'order'       => 20,
		'connection'  => array(
			'send' => function ( $mailer ) {
				require_once __DIR__ . '/amazon-ses.php';
				return ligtsmtp_amazon_ses_send( $mailer );
			},
		),
		'settings'    => array(
			'amazon_ses_region'     => array(
				'default'  => 'eu-west-1',
				'required' => true,
				'sanitize' => function ( $value ) {
					require_once __DIR__ . '/amazon-ses.php';
					return isset( ligtsmtp_amazon_ses_regions()[ $value ] ) ? $value : 'eu-west-1';
				},
				'field'    => function () {
					require_once __DIR__ . '/amazon-ses.php';
					return array(
						'type'    => 'select',
						'label'   => __( 'Region', 'ligtsmtp' ),
						'help'    => __( 'The region where you verified your domain.', 'ligtsmtp' ),
						'options' => ligtsmtp_amazon_ses_regions(),
					);
				},
			),
			'amazon_ses_access_key' => array(
				'default'  => '',
				'required' => true,
				'field'    => function () {
					return array(
						'label'      => __( 'Access key ID', 'ligtsmtp' ),
						'help'       => __( 'Of an IAM user that has only the permissions <code>ses:SendEmail</code> and <code>ses:SendRawEmail</code>. These are not the SMTP credentials of SES.', 'ligtsmtp' ),
						'attributes' => array(
							'autocomplete' => 'off',
							'spellcheck'   => 'false',
						),
					);
				},
			),
			'amazon_ses_secret_key' => array(
				'default'  => '',
				'secret'   => true,
				'required' => true,
				'sanitize' => 'trim',
				'field'    => function () {
					return array(
						'label' => __( 'Secret access key', 'ligtsmtp' ),
						'help'  => __( 'A new account is in the sandbox: it only sends to addresses you verified, until AWS gives you production access.', 'ligtsmtp' ),
					);
				},
			),
		),
	)
);
