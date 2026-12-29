<?php
/**
 * SendGrid: the Mail Send call of API v3. It takes no finished email, so the parts
 * are read from PHPMailer.
 *
 * @link https://www.twilio.com/docs/sendgrid/api-reference/mail-send/mail-send
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends an email.
 *
 * @param LigtSMTP_PHPMailer $mailer PHPMailer with the email.
 * @return string|WP_Error Id SendGrid gave it.
 */
function ligtsmtp_sendgrid_send( $mailer ) {
	$data = ligtsmtp_sendgrid_data( $mailer );
	$body = is_wp_error( $data ) ? $data : ligtsmtp_json( $data );
	if ( is_wp_error( $body ) ) {
		return $body;
	}

	$host   = 'eu' === ligtsmtp_setting( 'sendgrid_region' ) ? 'api.eu.sendgrid.com' : 'api.sendgrid.com';
	$answer = ligtsmtp_post_json( 'https://' . $host . '/v3/mail/send', $body, array( 'Authorization' => 'Bearer ' . ligtsmtp_setting( 'sendgrid_api_key' ) ) );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	if ( 202 === $answer['code'] ) {
		return (string) wp_remote_retrieve_header( array( 'headers' => $answer['headers'] ), 'x-message-id' );
	}

	$reasons = array();
	foreach ( (array) ( $answer['data']['errors'] ?? array() ) as $error ) {
		$reasons[] = ( empty( $error['field'] ) ? '' : $error['field'] . ': ' ) . ( $error['message'] ?? '' );
	}

	/* translators: 1: HTTP status code, 2: reason. */
	return new WP_Error( 'ligtsmtp_sendgrid', sprintf( __( 'SendGrid refused the email (%1$d): %2$s', 'ligtsmtp' ), $answer['code'], implode( ' ', $reasons ) ) );
}

/**
 * The email as SendGrid wants it.
 *
 * @param LigtSMTP_PHPMailer $mailer PHPMailer with the email.
 * @return array<string, mixed>|WP_Error
 */
function ligtsmtp_sendgrid_data( $mailer ) {
	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's names.
	$text = function ( $value ) use ( $mailer ) {
		return 0 === strcasecmp( $mailer->CharSet, 'utf-8' ) || ! function_exists( 'mb_convert_encoding' ) ? $value : mb_convert_encoding( $value, 'UTF-8', $mailer->CharSet );
	};
	$list = function ( $addresses ) use ( $mailer, $text ) {
		return array_map(
			function ( $address ) use ( $mailer, $text ) {
				$name = trim( $text( (string) $address[1] ) );
				return array_merge( array( 'email' => $mailer->punyencodeAddress( $address[0] ) ), '' !== $name ? array( 'name' => $name ) : array() );
			},
			array_values( $addresses )
		);
	};

	// PHPMailer already left out an address that is there twice.
	$people = array_filter(
		array(
			'to'  => $list( $mailer->getToAddresses() ),
			'cc'  => $list( $mailer->getCcAddresses() ),
			'bcc' => $list( $mailer->getBccAddresses() ),
		)
	);
	if ( empty( $people['to'] ) ) {
		return new WP_Error( 'ligtsmtp_sendgrid', __( 'SendGrid needs at least one address in “To”.', 'ligtsmtp' ) );
	}

	// Plain text has to be first.
	$type    = LigtSMTP_Mailer::content_type( $mailer );
	$content = array();
	if ( '' !== (string) $mailer->AltBody ) {
		$content[] = array(
			'type'  => 'text/plain',
			'value' => $text( $mailer->AltBody ),
		);
	}
	if ( ! in_array( $type, array( 'text/plain', 'text/html' ), true ) ) {
		/* translators: %s: content type, such as multipart/alternative. */
		return new WP_Error( 'ligtsmtp_sendgrid', sprintf( __( 'SendGrid can’t send an email of the type %s that a plugin put together itself.', 'ligtsmtp' ), $type ) );
	}
	$content[] = array(
		'type'  => $type,
		'value' => $text( $mailer->Body ),
	);

	$data = array(
		'personalizations' => array( $people ),
		'from'             => $list( array( array( $mailer->From, $mailer->FromName ) ) )[0],
		'subject'          => $text( $mailer->Subject ),
		'content'          => $content,
	);

	$reply_to = $list( $mailer->getReplyToAddresses() );
	if ( $reply_to ) {
		$data['reply_to_list'] = $reply_to;
	}

	// SendGrid refuses the whole email when one of these is in it.
	$reserved = array( 'x-sg-id', 'x-sg-eid', 'received', 'dkim-signature', 'content-type', 'content-transfer-encoding', 'to', 'from', 'subject', 'reply-to', 'cc', 'bcc' );
	foreach ( $mailer->getCustomHeaders() as $header ) {
		if ( ! in_array( strtolower( trim( $header[0] ) ), $reserved, true ) ) {
			$data['headers'][ trim( $header[0] ) ] = $text( trim( $header[1] ) );
		}
	}

	// 0 path or the bytes, 2 name, 4 type, 5 whether 0 is the bytes, 6 disposition, 7 content id.
	foreach ( $mailer->getAttachments() as $file ) {
		$bytes = $file[5] ? $file[0] : file_get_contents( $file[0] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
		if ( false === $bytes ) {
			/* translators: %s: file name. */
			return new WP_Error( 'ligtsmtp_sendgrid', sprintf( __( 'The attachment %s could not be read.', 'ligtsmtp' ), $file[2] ) );
		}
		$attachment = array(
			'content'     => base64_encode( $bytes ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- What the API asks for.
			'type'        => $file[4],
			'filename'    => $text( $file[2] ),
			'disposition' => 'inline' === $file[6] ? 'inline' : 'attachment',
		);
		if ( 'inline' === $file[6] && '' !== (string) $file[7] ) {
			$attachment['content_id'] = (string) $file[7];
		}
		$data['attachments'][] = $attachment;
	}
	// phpcs:enable

	return $data;
}
