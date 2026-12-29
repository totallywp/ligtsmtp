<?php
/**
 * Tests, run on a local site with WP-CLI (AGENTS.md, "Checks"):
 *
 *   studio wp eval-file wp-content/plugins/ligtsmtp/tests/test.php [mailpit]
 *
 * No email leaves the computer: answers of SES and SendGrid are made up here. With "mailpit" it also
 * sends through a Mailpit on 127.0.0.1:1026 (its API on 8026). Settings and log are put back afterwards.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'WP_CLI' ) || 'local' !== wp_get_environment_type() ) {
	exit( "Only with WP-CLI, on a local site.\n" );
}

$failed = 0;
$check  = function ( $name, $ok, $got = null ) use ( &$failed ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . ( $ok || null === $got ? '' : ' -- ' . wp_json_encode( $got ) ) . "\n";
	$failed += $ok ? 0 : 1;
};

global $wpdb;
require_once LIGTSMTP_DIR . 'includes/email-log/email-log.php';
$before_settings = get_option( 'ligtsmtp_settings' );
$set             = function ( $values ) {
	return ligtsmtp_save_settings( array_keys( $values ), $values );
};
$last            = function () use ( $wpdb ) {
	return $wpdb->get_row( 'SELECT * FROM ' . ligtsmtp_email_log_table() . ' ORDER BY id DESC LIMIT 1' );
};
ligtsmtp_email_log_install();
$first_id = (int) $wpdb->get_var( 'SELECT MAX(id) FROM ' . ligtsmtp_email_log_table() );
delete_option( 'ligtsmtp_settings' );
if ( ! has_action( 'wp_mail_succeeded', 'ligtsmtp_email_log_succeeded' ) ) {
	ligtsmtp_email_log_setup( true );
}

// What the "services" got and answer.
$http   = array();
$answer = array();
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) use ( &$http, &$answer ) {
		if ( ! preg_match( '/amazonaws|sendgrid/', $url ) ) {
			return $pre;
		}
		$http = array( 'url' => $url, 'args' => $args, 'data' => json_decode( $args['body'], true ) );
		return $answer;
	},
	10,
	3
);
$reply = function ( $code, $body, $headers = array() ) {
	return array( 'response' => array( 'code' => $code, 'message' => '' ), 'headers' => new WpOrg\Requests\Utility\CaseInsensitiveDictionary( $headers ), 'body' => $body, 'cookies' => array() );
};

// Settings.
$errors = $set( array( 'smtp_host' => 'https://example.com/x', 'smtp_port' => '70000', 'from_email' => 'nope' ) );
$check( 'wrong values are refused', array( 'smtp_host', 'smtp_port', 'from_email' ) === array_keys( $errors ), $errors );
$check( 'and not saved', '' === ligtsmtp_setting( 'smtp_host' ) && 587 === ligtsmtp_setting( 'smtp_port' ) );
$set( array( 'smtp_password' => ' p"a\\ss<b> ' ) );
$check( 'a secret comes back as typed', ' p"a\\ss<b> ' === ligtsmtp_setting( 'smtp_password' ), ligtsmtp_setting( 'smtp_password' ) );
$check( 'and is encrypted in the database', false === strpos( wp_json_encode( get_option( 'ligtsmtp_settings' ) ), 'ss<b' ) && 0 === strpos( get_option( 'ligtsmtp_settings' )['smtp_password'], 'v1:' ) );
$set( array( 'smtp_password' => '' ) );
$check( 'an empty secret keeps the old one', '' !== ligtsmtp_setting( 'smtp_password' ) );
$check( 'a changed secret box is no secret', '' === ligtsmtp_decrypt( 'v1:' . base64_encode( str_repeat( 'x', 60 ) ) ) );
update_option( 'ligtsmtp_settings', array_merge( get_option( 'ligtsmtp_settings' ), array( 'pro_thing' => 'x' ) ) );
$set( array( 'from_name' => 'Shop' ) );
$check( 'settings of a module that is not there stay', 'x' === get_option( 'ligtsmtp_settings' )['pro_thing'] );

// Not complete: WordPress sends.
$set( array( 'connection' => 'sendgrid' ) );
$check( 'a connection without its key does not send', null === LigtSMTP_Mailer::connection() && array( 'sendgrid_api_key' ) === ligtsmtp_module_missing( 'sendgrid' ) );

// SendGrid.
$set( array( 'sendgrid_api_key' => 'SG.key', 'from_email' => 'shop@example.com', 'email_log' => '1', 'email_log_content' => '1' ) );
$file = wp_tempnam( 'invoice' ) . '.txt';
file_put_contents( $file, 'Invoice €' );
$answer = $reply( 202, '', array( 'X-Message-Id' => 'sg-1' ) );
$plain  = function ( $mailer ) {
	$mailer->AltBody = 'Plain';
};
add_action( 'phpmailer_init', $plain );
$sent = wp_mail( array( 'Zoë <zoe@example.com>', 'b@example.com' ), 'Hé “you”', '<p>Hallo €</p>', array( 'Content-Type: text/html; charset=UTF-8', 'Cc: c@example.com', 'Bcc: d@example.com, B@example.com', 'Reply-To: Help <help@example.com>', 'X-Order: 12' ), array( $file ) );
remove_action( 'phpmailer_init', $plain );
$data = $http['data'];
$check( 'SendGrid: sent', true === $sent && 'https://api.sendgrid.com/v3/mail/send' === $http['url'] && 'Bearer SG.key' === $http['args']['headers']['Authorization'] );
$check( 'SendGrid: people', array( 'to' => array( array( 'email' => 'zoe@example.com', 'name' => 'Zoë' ), array( 'email' => 'b@example.com' ) ), 'cc' => array( array( 'email' => 'c@example.com' ) ), 'bcc' => array( array( 'email' => 'd@example.com' ) ) ) === $data['personalizations'][0], $data['personalizations'] );
$check( 'SendGrid: sender and reply to', array( 'email' => 'shop@example.com', 'name' => 'Shop' ) === $data['from'] && array( array( 'email' => 'help@example.com', 'name' => 'Help' ) ) === $data['reply_to_list'], $data );
$check( 'SendGrid: plain text first', array( array( 'type' => 'text/plain', 'value' => 'Plain' ), array( 'type' => 'text/html', 'value' => '<p>Hallo €</p>' ) ) === $data['content'], $data['content'] );
$check( 'SendGrid: subject and headers', 'Hé “you”' === $data['subject'] && array( 'X-Order' => '12' ) === $data['headers'], $data );
$check( 'SendGrid: attachment', 'Invoice €' === base64_decode( $data['attachments'][0]['content'] ) && basename( $file ) === $data['attachments'][0]['filename'] );
$row = $last();
$check( 'log: an email with a plain text version is HTML', 'text/html' === $row->content_type, $row->content_type );
$check( 'log: sent through SendGrid', 'sent' === $row->status && 'sendgrid' === $row->connection && 'sg-1' === $row->message_id && 'shop@example.com' === $row->sender, $row );
$check( 'log: recipients, headers, file and text', 'Zoë <zoe@example.com>, b@example.com' === $row->recipients && false !== strpos( $row->headers, 'Bcc: d@example.com' ) && basename( $file ) === $row->attachments && '<p>Hallo €</p>' === $row->body, $row );
$check( 'log: an email with files can’t be sent again', ! ligtsmtp_email_log_can_resend( $row ) );
$set( array( 'sendgrid_region' => 'eu' ) );
$answer = $reply( 401, '{"errors":[{"message":"The provided authorization grant is invalid","field":null}]}' );
$check( 'SendGrid: refused', false === wp_mail( 'a@example.com', 'x', 'y' ) && 0 === strpos( $http['url'], 'https://api.eu.sendgrid.com/' ) );
$row = $last();
$check( 'log: failed, with the reason', 'failed' === $row->status && false !== strpos( $row->error, '401' ) && false !== strpos( $row->error, 'authorization grant is invalid' ), $row->error );
$answer = new WP_Error( 'http', 'cURL error 28' );
$check( 'SendGrid: no answer', false === wp_mail( 'a@example.com', 'x', 'y' ) && 'cURL error 28' === $last()->error );

wp_mail( 'a@example.com', 'x', 'y', '', array( 'Invoice.txt' => $file ) );
$check( 'log: a file under the name it was given', 'Invoice.txt' === $last()->attachments, $last()->attachments );

// Sender.
$answer = $reply( 202, '' );
wp_mail( 'a@example.com', 'x', 'y', 'From: Other <other@example.org>' );
$check( 'sender: a plugin’s own stays', array( 'email' => 'other@example.org', 'name' => 'Other' ) === $http['data']['from'], $http['data']['from'] );
$set( array( 'force_from' => '1' ) );
wp_mail( 'a@example.com', 'x', 'y', 'From: Other <other@example.org>' );
$check( 'sender: forced', array( 'email' => 'shop@example.com', 'name' => 'Shop' ) === $http['data']['from'], $http['data']['from'] );

// Send again.
wp_mail( 'jan@example.com', 'Again', '<b>x</b>', "Content-Type: text/html\r\nX-A: 1" );
$row  = $last();
$http = array();
ligtsmtp_email_log_resend( $row );
$check( 'send again: the same email', 'jan@example.com' === $http['data']['personalizations'][0]['to'][0]['email'] && 'text/html' === $http['data']['content'][0]['type'] && array( 'X-A' => '1' ) === $http['data']['headers'], $http['data'] );

// Amazon SES.
$set( array( 'connection' => 'amazon_ses', 'amazon_ses_region' => 'eu-central-1', 'amazon_ses_access_key' => 'AKIDEXAMPLE', 'amazon_ses_secret_key' => 'wJalrXUtnFEMI/K7MDENG+bPxRfiCYEXAMPLEKEY' ) );
$answer = $reply( 200, '{"MessageId":"ses-1"}' );
$sent   = wp_mail( 'Zoë <zoe@example.com>', 'Hé', 'Tekst €', array( 'Cc: c@example.com', 'Bcc: d@example.com' ), array( $file ) );
$raw    = base64_decode( $http['data']['Content']['Raw']['Data'] );
$check( 'SES: sent', true === $sent && 'https://email.eu-central-1.amazonaws.com/v2/email/outbound-emails' === $http['url'] && 'ses-1' === $last()->message_id );
$check( 'SES: envelope with Bcc', array( 'ToAddresses' => array( 'zoe@example.com' ), 'CcAddresses' => array( 'c@example.com' ), 'BccAddresses' => array( 'd@example.com' ) ) === $http['data']['Destination'], $http['data']['Destination'] );
$check( 'SES: whole email, without Bcc', false !== strpos( $raw, 'From: Shop <shop@example.com>' ) && false !== strpos( $raw, 'Subject: =?' ) && false !== strpos( $raw, basename( $file ) ) && false === strpos( $raw, 'd@example.com' ), $raw );
file_put_contents( sys_get_temp_dir() . '/ligtsmtp-ses.json', wp_json_encode( array( 'headers' => $http['args']['headers'], 'body' => $http['args']['body'], 'url' => $http['url'] ) ) );
$answer = $reply( 400, '{"message":"Email address is not verified."}', array( 'x-amzn-ErrorType' => 'MessageRejected:http://x' ) );
$check( 'SES: refused', false === wp_mail( 'a@example.com', 'x', 'y' ) && false !== strpos( $last()->error, '(400): MessageRejected Email address is not verified.' ), $last()->error );

// Log: not keeping text, source, wrong address, cleaning, personal data.
$answer = $reply( 200, '{"MessageId":"ses-2"}' );
$set( array( 'email_log_content' => '' ) );
require __DIR__ . '/send.php'; // Code of eval-file itself has no file.

$row = $last();
$check( 'log: no text unless asked', null === $row->body && ! ligtsmtp_email_log_can_resend( $row ) );
$check( 'log: who sent it', 'plugin:ligtsmtp' === $row->source, $row->source );
wp_mail( 'jan@example.com', 'For Jan', 'x' );
wp_mail( 'x@example.com', 'Jan in Bcc', 'x', 'Bcc: jan@example.com' );
$export = ligtsmtp_email_log_export( 'jan@example.com' );
$titles = array_map( function ( $item ) { return $item['data'][2]['value']; }, $export['data'] );
$check( 'personal data: only of that address', in_array( 'For Jan', $titles, true ) && in_array( 'Jan in Bcc', $titles, true ) && ! in_array( 'Secret', $titles, true ), $titles );
$erased = ligtsmtp_email_log_erase( 'jan@example.com' );
$check( 'personal data: erased, others stay', count( $titles ) === $erased['items_removed'] && ! ligtsmtp_email_log_export( 'jan@example.com' )['data'] && 1 === count( ligtsmtp_email_log_export( 'arjan@example.com' )['data'] ), $erased );
wp_mail( 'old@example.com', 'Old', 'x' );
$old = $last()->id;
$wpdb->update( ligtsmtp_email_log_table(), array( 'sent_at' => gmdate( 'Y-m-d H:i:s', time() - 31 * DAY_IN_SECONDS ) ), array( 'id' => $old ) );
$set( array( 'email_log_days' => '0' ) );
ligtsmtp_email_log_cleanup();
$check( 'cleaning: 0 keeps everything', null !== ligtsmtp_email_log_get( $old ) );
$set( array( 'email_log_days' => '30' ) );
$count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ligtsmtp_email_log_table() );
ligtsmtp_email_log_cleanup();
$check( 'cleaning: only what is old', null === ligtsmtp_email_log_get( $old ) && $count - 1 === (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ligtsmtp_email_log_table() ) );

// A module of another plugin, as LigtSMTP Pro would add it.
$check( 'module: registered', ligtsmtp_register_module( 'pro_demo', array( 'edition' => 'pro', 'connection' => array( 'send' => function ( $mailer ) { return 'demo-' . $mailer->Subject; } ), 'settings' => array( 'pro_demo_key' => array( 'default' => '', 'secret' => true, 'required' => true ) ) ) ) );
$set( array( 'connection' => 'pro_demo', 'pro_demo_key' => 'k' ) );
$check( 'module: sends', wp_mail( 'a@example.com', 'x', 'y' ) && 'demo-x' === $last()->message_id && 'pro_demo' === $last()->connection );
unset( LigtSMTP_Registry::$modules['pro_demo'] );
$check( 'module: gone, so WordPress sends', null === LigtSMTP_Mailer::connection() );
$check( 'module: its choice and key stay', 'pro_demo' === ligtsmtp_setting( 'connection' ) && isset( get_option( 'ligtsmtp_settings' )['pro_demo_key'] ) );

// wp-config.php. Last: a constant stays.
define( 'LIGTSMTP_SMTP_PASSWORD', 'from-config' );
$set( array( 'smtp_host' => 'evil.example.com' ) );
$check( 'wp-config: a secret there locks the whole connection', 'from-config' === ligtsmtp_setting( 'smtp_password' ) && '' === ligtsmtp_setting( 'smtp_host' ) );
define( 'LIGTSMTP_SMTP_HOST', '127.0.0.1' );
define( 'LIGTSMTP_SMTP_PORT', 1026 );
define( 'LIGTSMTP_SMTP_USERNAME', 'user' );
define( 'LIGTSMTP_SMTP_ENCRYPTION', defined( 'LIGTSMTP_TEST_TLS' ) ? 'tls' : 'none' );
$check( 'wp-config: the rest of it', '127.0.0.1' === ligtsmtp_setting( 'smtp_host' ) && 1026 === ligtsmtp_setting( 'smtp_port' ) );

// SMTP.
if ( in_array( 'mailpit', $args ?? array(), true ) ) {
	$set( array( 'connection' => 'smtp' ) );
	$subject = 'SMTP ' . wp_generate_password( 8, false );
	$sent    = wp_mail( 'Zoë <zoe@example.com>', $subject, '<p>€</p>', array( 'Content-Type: text/html', 'Bcc: d@example.com' ), array( $file ) );
	$check( 'SMTP: sent', $sent && 'smtp' === $last()->connection, $last()->error );
	$found = json_decode( wp_remote_retrieve_body( wp_remote_get( 'http://127.0.0.1:8026/api/v1/search?query=' . rawurlencode( 'subject:"' . $subject . '"' ) ) ), true );
	$mail  = $found['messages'][0] ?? array();
	$check( 'SMTP: arrived', 'shop@example.com' === ( $mail['From']['Address'] ?? '' ) && 'd@example.com' === ( $mail['Bcc'][0]['Address'] ?? '' ) && 1 === ( $mail['Attachments'] ?? 0 ), $mail );
	// The same PHPMailer after an API connection, and back to WordPress.
	$set( array( 'connection' => '' ) );
	$mailer_name = '';
	add_action( 'phpmailer_init', function ( $mailer ) use ( &$mailer_name ) { $mailer_name = $mailer->Mailer; $mailer->Mailer = 'smtp'; $mailer->SMTPAutoTLS = false; }, 2000 );
	wp_mail( 'a@example.com', 'x', 'y' );
	$check( 'no connection: WordPress’s own way', 'mail' === $mailer_name && '' === $last()->connection, $mailer_name );
}

// Put everything back.
unlink( $file );
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id > %d', ligtsmtp_email_log_table(), $first_id ) );
false === $before_settings ? delete_option( 'ligtsmtp_settings' ) : update_option( 'ligtsmtp_settings', $before_settings );
echo $failed ? "\n$failed failed\n" : "\nAll passed\n";
exit( $failed ? 1 : 0 );
