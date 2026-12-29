<?php
/**
 * Puts the chosen connection between wp_mail() and the outside world.
 *
 * WordPress still builds the email. For SMTP its own PHPMailer gets the settings; for an
 * API it is replaced by one that hands the finished email to the connection. So
 * headers, attachments, wp_mail_succeeded and wp_mail_failed work as always.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends email through the chosen connection.
 */
final class LigtSMTP_Mailer {

	/**
	 * Connection the last email went through, or '' for WordPress itself.
	 *
	 * @var string
	 */
	public static $connection = '';

	/**
	 * Id the service gave the last email.
	 *
	 * @var string
	 */
	public static $message_id = '';

	/**
	 * Hooks everything.
	 */
	public static function init() {
		// The last filter before wp_mail() looks for its PHPMailer.
		add_filter( 'wp_mail', array( __CLASS__, 'prepare' ), PHP_INT_MAX );
		add_filter( 'wp_mail_from', array( __CLASS__, 'from_email' ), 1000 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'from_name' ), 1000 );
		// After plugins that change the email itself, such as adding a plain text version.
		add_action( 'phpmailer_init', array( __CLASS__, 'configure' ), 1000 );
	}

	/**
	 * The connection that sends now: the chosen one, when it is there and complete.
	 * Otherwise WordPress sends, as it does without this plugin.
	 *
	 * @return array<string, mixed>|null Module.
	 */
	public static function connection() {
		$id     = ligtsmtp_setting( 'connection' );
		$module = '' !== $id ? ligtsmtp_module( $id ) : null;

		return $module && null !== $module['connection'] && ! ligtsmtp_module_missing( $id ) ? $module : null;
	}

	/**
	 * Gives wp_mail() a PHPMailer that can send through an API.
	 *
	 * @param array<string, mixed> $atts Arguments of wp_mail().
	 * @return array<string, mixed>
	 */
	public static function prepare( $atts ) {
		global $phpmailer;

		self::$connection = '';
		self::$message_id = '';

		$module = self::connection();
		if ( $module && ! empty( $module['connection']['send'] ) && ! ( class_exists( 'LigtSMTP_PHPMailer', false ) && $phpmailer instanceof LigtSMTP_PHPMailer ) ) {
			require_once LIGTSMTP_DIR . 'includes/core/class-ligtsmtp-phpmailer.php';
			$phpmailer = new LigtSMTP_PHPMailer( true ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- wp_mail() uses the one that is there.
		}

		return $atts;
	}

	/**
	 * Sets the connection on the PHPMailer.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer PHPMailer of wp_mail().
	 */
	public static function configure( $phpmailer ) {
		$module = self::connection();
		if ( ! $module ) {
			return;
		}

		if ( ! empty( $module['connection']['configure'] ) ) {
			call_user_func( $module['connection']['configure'], $phpmailer );
		}
		if ( ! empty( $module['connection']['send'] ) ) {
			if ( ! $phpmailer instanceof LigtSMTP_PHPMailer ) {
				return; // Another plugin put its own in place after prepare(): it sends.
			}
			$phpmailer->Mailer          = 'ligtsmtp'; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's.
			$phpmailer->ligtsmtp_sender = $module['connection']['send'];
		}
		self::$connection = $module['id'];
	}

	/**
	 * Type of the email. PHPMailer changes its own to multipart/alternative once
	 * a plugin adds a plain text version; Body is then still the HTML.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer PHPMailer.
	 * @return string
	 */
	public static function content_type( $phpmailer ) {
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's names.
		return '' !== (string) $phpmailer->AltBody ? 'text/html' : $phpmailer->ContentType;
	}

	/**
	 * The address WordPress sends from when nobody chose one.
	 *
	 * @return string
	 */
	public static function default_from() {
		$host = (string) wp_parse_url( network_home_url(), PHP_URL_HOST );

		return 'wordpress@' . ( 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host );
	}

	/**
	 * The address to send from. An address that starts with wordpress@ is the one WordPress
	 * makes up, also on a mapped domain.
	 *
	 * @param string $email Address so far.
	 * @return string
	 */
	public static function from_email( $email ) {
		$ours = ligtsmtp_setting( 'from_email' );

		return '' !== $ours && ( ligtsmtp_setting( 'force_from' ) || 0 === strpos( $email, 'wordpress@' ) ) ? $ours : $email;
	}

	/**
	 * The name to send from.
	 *
	 * @param string $name Name so far.
	 * @return string
	 */
	public static function from_name( $name ) {
		$ours = ligtsmtp_setting( 'from_name' );

		return '' !== $ours && ( ligtsmtp_setting( 'force_from' ) || 'WordPress' === $name ) ? $ours : $name;
	}
}
