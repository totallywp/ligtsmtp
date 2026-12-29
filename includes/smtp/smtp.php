<?php
/**
 * SMTP, by PHPMailer itself.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets the server on the PHPMailer of wp_mail().
 *
 * @param PHPMailer\PHPMailer\PHPMailer $mailer PHPMailer.
 */
function ligtsmtp_smtp_configure( $mailer ) {
	$encryption = ligtsmtp_setting( 'smtp_encryption' );
	$auth       = ligtsmtp_setting( 'smtp_auth' );

	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's names.
	$mailer->isSMTP();
	$mailer->Host        = ligtsmtp_setting( 'smtp_host' );
	$mailer->Port        = ligtsmtp_setting( 'smtp_port' );
	$mailer->SMTPSecure  = 'none' === $encryption ? '' : $encryption;
	$mailer->SMTPAutoTLS = false;
	$mailer->SMTPAuth    = $auth;
	$mailer->Username    = $auth ? ligtsmtp_setting( 'smtp_username' ) : '';
	$mailer->Password    = $auth ? ligtsmtp_setting( 'smtp_password' ) : '';
	// PHPMailer waits five minutes; a visitor does not.
	$mailer->Timeout = 20;
	// phpcs:enable
}
