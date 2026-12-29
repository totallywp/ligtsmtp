<?php
/**
 * What connections through an API share.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends JSON to the API of an email service.
 *
 * @param string                $url     Address.
 * @param string                $body    JSON.
 * @param array<string, string> $headers Headers, with the authorization.
 * @return array{code: int, headers: mixed, data: array<string, mixed>, body: string}|WP_Error
 */
function ligtsmtp_post_json( $url, $body, $headers ) {
	$response = wp_remote_post(
		$url,
		array(
			'timeout'     => 30,
			// Never repeat an email, or a key, at another address.
			'redirection' => 0,
			'headers'     => array_merge( array( 'Content-Type' => 'application/json' ), $headers ),
			'body'        => $body,
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$text = wp_remote_retrieve_body( $response );
	$data = json_decode( $text, true );

	return array(
		'code'    => (int) wp_remote_retrieve_response_code( $response ),
		'headers' => wp_remote_retrieve_headers( $response ),
		'data'    => is_array( $data ) ? $data : array(),
		'body'    => $text,
	);
}

/**
 * JSON of a request, or an error when the email holds what JSON can't.
 *
 * @param array<string, mixed> $data Data.
 * @return string|WP_Error
 */
function ligtsmtp_json( $data ) {
	$json = wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

	return false === $json ? new WP_Error( 'ligtsmtp_json', __( 'The email has characters that can’t be sent.', 'ligtsmtp' ) ) : $json;
}
