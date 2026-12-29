<?php
/**
 * Amazon SES: the SendEmail call of API v2, with the finished email of PHPMailer.
 *
 * @link https://docs.aws.amazon.com/ses/latest/APIReference-V2/API_SendEmail.html
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The regions with SES. Names of places are not translated: AWS shows them like this.
 *
 * @link https://docs.aws.amazon.com/general/latest/gr/ses.html
 *
 * @return array<string, string>
 */
function ligtsmtp_amazon_ses_regions() {
	$regions = array(
		'eu-west-1'      => 'Europe (Ireland)',
		'eu-west-2'      => 'Europe (London)',
		'eu-west-3'      => 'Europe (Paris)',
		'eu-central-1'   => 'Europe (Frankfurt)',
		'eu-central-2'   => 'Europe (Zurich)',
		'eu-north-1'     => 'Europe (Stockholm)',
		'eu-south-1'     => 'Europe (Milan)',
		'eu-south-2'     => 'Europe (Spain)',
		'us-east-1'      => 'US East (N. Virginia)',
		'us-east-2'      => 'US East (Ohio)',
		'us-west-1'      => 'US West (N. California)',
		'us-west-2'      => 'US West (Oregon)',
		'ca-central-1'   => 'Canada (Central)',
		'ca-west-1'      => 'Canada West (Calgary)',
		'mx-central-1'   => 'Mexico (Central)',
		'sa-east-1'      => 'South America (São Paulo)',
		'af-south-1'     => 'Africa (Cape Town)',
		'il-central-1'   => 'Israel (Tel Aviv)',
		'me-south-1'     => 'Middle East (Bahrain)',
		'me-central-1'   => 'Middle East (UAE)',
		'ap-south-1'     => 'Asia Pacific (Mumbai)',
		'ap-south-2'     => 'Asia Pacific (Hyderabad)',
		'ap-east-2'      => 'Asia Pacific (Taipei)',
		'ap-northeast-1' => 'Asia Pacific (Tokyo)',
		'ap-northeast-2' => 'Asia Pacific (Seoul)',
		'ap-northeast-3' => 'Asia Pacific (Osaka)',
		'ap-southeast-1' => 'Asia Pacific (Singapore)',
		'ap-southeast-2' => 'Asia Pacific (Sydney)',
		'ap-southeast-3' => 'Asia Pacific (Jakarta)',
		'ap-southeast-4' => 'Asia Pacific (Melbourne)',
		'ap-southeast-5' => 'Asia Pacific (Malaysia)',
		'ap-southeast-6' => 'Asia Pacific (New Zealand)',
		'ap-southeast-7' => 'Asia Pacific (Thailand)',
		'us-gov-east-1'  => 'AWS GovCloud (US-East)',
		'us-gov-west-1'  => 'AWS GovCloud (US-West)',
	);
	foreach ( $regions as $code => $name ) {
		$regions[ $code ] = $name . ' – ' . $code;
	}

	return $regions;
}

/**
 * Sends an email.
 *
 * @param LigtSMTP_PHPMailer $mailer PHPMailer with the email.
 * @return string|WP_Error Id SES gave it.
 */
function ligtsmtp_amazon_ses_send( $mailer ) {
	$region = ligtsmtp_setting( 'amazon_ses_region' );
	if ( ! preg_match( '/^[a-z0-9-]+$/', $region ) ) {
		return new WP_Error( 'ligtsmtp_ses', __( 'The region of Amazon SES is not valid.', 'ligtsmtp' ) );
	}

	// The envelope: Bcc is not in the headers of the email, so SES has to hear it here.
	$destination = array_filter(
		array(
			'ToAddresses'  => $mailer->ligtsmtp_addresses( 'to' ),
			'CcAddresses'  => $mailer->ligtsmtp_addresses( 'cc' ),
			'BccAddresses' => $mailer->ligtsmtp_addresses( 'bcc' ),
		)
	);

	$body = ligtsmtp_json(
		array(
			'Destination' => $destination,
			'Content'     => array(
				'Raw' => array( 'Data' => base64_encode( $mailer->getSentMIMEMessage() ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- What the API asks for.
			),
		)
	);
	if ( is_wp_error( $body ) ) {
		return $body;
	}

	$host    = 'email.' . $region . '.amazonaws.com';
	$path    = '/v2/email/outbound-emails';
	$headers = ligtsmtp_amazon_ses_sign( $host, $path, $body, $region, ligtsmtp_setting( 'amazon_ses_access_key' ), ligtsmtp_setting( 'amazon_ses_secret_key' ), gmdate( 'Ymd\THis\Z' ) );
	$answer  = ligtsmtp_post_json( 'https://' . $host . $path, $body, $headers );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	if ( 200 === $answer['code'] ) {
		return (string) ( $answer['data']['MessageId'] ?? '' );
	}

	$reason = $answer['data']['message'] ?? $answer['data']['Message'] ?? '';
	$type   = explode( ':', (string) wp_remote_retrieve_header( array( 'headers' => $answer['headers'] ), 'x-amzn-errortype' ) )[0];

	/* translators: 1: HTTP status code, 2: reason. */
	return new WP_Error( 'ligtsmtp_ses', sprintf( __( 'Amazon SES refused the email (%1$d): %2$s', 'ligtsmtp' ), $answer['code'], trim( $type . ' ' . $reason ) ) );
}

/**
 * Signs a request with Signature Version 4.
 *
 * @link https://docs.aws.amazon.com/IAM/latest/UserGuide/create-signed-request.html
 *
 * @param string $host   Host.
 * @param string $path   Path.
 * @param string $body   Body.
 * @param string $region Region.
 * @param string $key    Access key ID.
 * @param string $secret Secret access key.
 * @param string $time   Now, as 20261229T120000Z.
 * @return array<string, string> Headers to send.
 */
function ligtsmtp_amazon_ses_sign( $host, $path, $body, $region, $key, $secret, $time ) {
	$date   = substr( $time, 0, 8 );
	$scope  = "$date/$region/ses/aws4_request";
	$signed = 'content-type;host;x-amz-date';

	$request   = "POST\n$path\n\ncontent-type:application/json\nhost:$host\nx-amz-date:$time\n\n$signed\n" . hash( 'sha256', $body );
	$to_sign   = "AWS4-HMAC-SHA256\n$time\n$scope\n" . hash( 'sha256', $request );
	$signature = 'AWS4' . $secret;
	foreach ( array( $date, $region, 'ses', 'aws4_request' ) as $part ) {
		$signature = hash_hmac( 'sha256', $part, $signature, true );
	}
	$signature = hash_hmac( 'sha256', $to_sign, $signature );

	return array(
		'X-Amz-Date'    => $time,
		'Authorization' => "AWS4-HMAC-SHA256 Credential=$key/$scope, SignedHeaders=$signed, Signature=$signature",
	);
}
