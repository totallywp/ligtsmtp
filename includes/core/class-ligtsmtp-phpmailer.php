<?php
/**
 * PHPMailer that hands the finished email to a connection with an API.
 *
 * Loaded only when such a connection sends.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';

// WordPress 6.8 and newer has its own, with translated errors.
if ( file_exists( ABSPATH . WPINC . '/class-wp-phpmailer.php' ) ) {
	require_once ABSPATH . WPINC . '/class-wp-phpmailer.php';
	class_alias( 'WP_PHPMailer', 'LigtSMTP_PHPMailer_Base' );
} else {
	class_alias( 'PHPMailer\PHPMailer\PHPMailer', 'LigtSMTP_PHPMailer_Base' );
}

/**
 * PHPMailer with one more way to send. The settings are PHPMailer's own.
 */
class LigtSMTP_PHPMailer extends LigtSMTP_PHPMailer_Base { // phpcs:ignore Generic.Classes.DuplicateClassName.Found

	/**
	 * Sends the email: callable( LigtSMTP_PHPMailer $mailer ), returns the id the
	 * service gave it, or a WP_Error.
	 *
	 * @var callable|null
	 */
	public $ligtsmtp_sender = null;

	/**
	 * PHPMailer calls this for the mailer "ligtsmtp".
	 *
	 * @param string $header Headers.
	 * @param string $body   Body.
	 * @return bool
	 * @throws PHPMailer\PHPMailer\Exception When it is not sent.
	 */
	protected function ligtsmtpSend( $header, $body ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter -- PHPMailer's names.
		$result = call_user_func( $this->ligtsmtp_sender, $this );
		if ( is_wp_error( $result ) ) {
			// Plain text: it is escaped where it is shown.
			throw new PHPMailer\PHPMailer\Exception( $result->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		LigtSMTP_Mailer::$message_id = (string) $result;

		return true;
	}

	/**
	 * The addresses of one kind, without their names.
	 *
	 * @param string $kind to, cc or bcc.
	 * @return string[]
	 */
	public function ligtsmtp_addresses( $kind ) {
		return array_map(
			function ( $address ) {
				return $this->punyencodeAddress( $address[0] );
			},
			$this->{$kind}
		);
	}
}
