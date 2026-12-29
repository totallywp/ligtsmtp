<?php
/**
 * Settings: one option, ligtsmtp_settings, for the plugin and all its modules.
 *
 * Every setting can be fixed in wp-config.php: smtp_host is LIGTSMTP_SMTP_HOST.
 * Secrets are encrypted in the database and never sent back to the browser.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings that belong to no module.
 *
 * @return array<string, array<string, mixed>>
 */
function ligtsmtp_core_settings() {
	return array(
		// Module id of the connection, or '' to let WordPress send.
		'connection'  => ligtsmtp_setting_defaults(
			array(
				'sanitize' => function ( $value ) {
					return isset( ligtsmtp_modules( 'connection' )[ $value ] ) ? $value : '';
				},
			),
			''
		),
		'from_email'  => ligtsmtp_setting_defaults(
			array(
				'sanitize' => function ( $value ) {
					$value = trim( $value );
					return '' === $value || is_email( $value ) ? $value : new WP_Error( 'email', __( 'Enter a full email address, such as hello@example.com.', 'ligtsmtp' ) );
				},
			),
			''
		),
		'from_name'   => ligtsmtp_setting_defaults( array(), '' ),
		'force_from'  => ligtsmtp_setting_defaults( array( 'default' => false ), '' ),
		'delete_data' => ligtsmtp_setting_defaults( array( 'default' => false ), '' ),
	);
}

/**
 * Definition of a setting. The switch of a feature is a setting with the id of
 * the module as its key.
 *
 * @param string $key Key.
 * @return array<string, mixed>|null
 */
function ligtsmtp_setting_definition( $key ) {
	$core = ligtsmtp_core_settings();
	if ( isset( $core[ $key ] ) ) {
		return $core[ $key ];
	}
	foreach ( ligtsmtp_modules() as $id => $module ) {
		if ( isset( $module['settings'][ $key ] ) ) {
			return $module['settings'][ $key ];
		}
		if ( $id === $key && null === $module['connection'] ) {
			return ligtsmtp_setting_defaults( array( 'default' => false ), '' );
		}
	}

	return null;
}

/**
 * Name of the constant that fixes a setting.
 *
 * @param string $key Key.
 * @return string
 */
function ligtsmtp_setting_constant( $key ) {
	return 'LIGTSMTP_' . strtoupper( $key );
}

/**
 * Whether wp-config.php decides about a setting.
 *
 * When a secret of a module is in wp-config.php, all settings of that module are:
 * otherwise anybody who can change the host could have the password sent to a
 * server of their own.
 *
 * @param string $key Key.
 * @return bool
 */
function ligtsmtp_setting_is_fixed( $key ) {
	if ( defined( ligtsmtp_setting_constant( $key ) ) ) {
		return true;
	}
	$definition = ligtsmtp_setting_definition( $key );
	if ( ! $definition || '' === $definition['module'] ) {
		return false;
	}
	foreach ( ligtsmtp_module( $definition['module'] )['settings'] as $other => $setting ) {
		if ( $setting['secret'] && defined( ligtsmtp_setting_constant( $other ) ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Value of a setting: from wp-config.php, else what was saved, else the default.
 *
 * @param string $key Key.
 * @return bool|int|string Of the type of the default. Null for an unknown key.
 */
function ligtsmtp_setting( $key ) {
	$definition = ligtsmtp_setting_definition( $key );
	if ( ! $definition ) {
		return null;
	}

	$value = $definition['default'];
	if ( defined( ligtsmtp_setting_constant( $key ) ) ) {
		$value = constant( ligtsmtp_setting_constant( $key ) );
	} elseif ( ! ligtsmtp_setting_is_fixed( $key ) ) {
		$stored = (array) get_option( 'ligtsmtp_settings', array() );
		if ( isset( $stored[ $key ] ) ) {
			$value = $definition['secret'] ? ligtsmtp_decrypt( (string) $stored[ $key ] ) : $stored[ $key ];
		}
	}

	if ( is_bool( $definition['default'] ) ) {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	return is_int( $definition['default'] ) ? (int) $value : (string) $value;
}

/**
 * Saves some settings. The others, also those of modules that are not there
 * now, stay as they are.
 *
 * @param string[]             $keys  Keys on the page that was sent. What is missing in $input is off.
 * @param array<string, mixed> $input Values, without slashes.
 * @return array<string, string> Key => what is wrong. Such a value is not saved.
 */
function ligtsmtp_save_settings( $keys, $input ) {
	$stored = (array) get_option( 'ligtsmtp_settings', array() );
	$errors = array();

	foreach ( $keys as $key ) {
		$definition = ligtsmtp_setting_definition( $key );
		if ( ! $definition || ligtsmtp_setting_is_fixed( $key ) ) {
			continue;
		}
		$value = $input[ $key ] ?? '';
		$value = is_scalar( $value ) ? (string) $value : '';

		if ( is_bool( $definition['default'] ) ) {
			$stored[ $key ] = '' !== $value && '0' !== $value;
			continue;
		}
		if ( $definition['secret'] ) {
			$value = str_replace( array( "\r", "\n", "\0" ), '', $value );
			// The form never shows a secret, so empty means: not changed.
			if ( '' === $value ) {
				continue;
			}
		} else {
			$value = sanitize_text_field( $value );
		}
		if ( $definition['sanitize'] ) {
			$value = call_user_func( $definition['sanitize'], $value );
			if ( is_wp_error( $value ) ) {
				$errors[ $key ] = $value->get_error_message();
				continue;
			}
		}
		if ( is_int( $definition['default'] ) ) {
			$value = (int) $value;
		}
		$stored[ $key ] = $definition['secret'] ? ligtsmtp_encrypt( $value ) : $value;
	}

	update_option( 'ligtsmtp_settings', $stored );

	return $errors;
}

/**
 * Whether a module is in use: a connection that is chosen, a feature that is on.
 *
 * @param string $id Module id.
 * @return bool
 */
function ligtsmtp_module_is_active( $id ) {
	$module = ligtsmtp_module( $id );
	if ( ! $module ) {
		return false;
	}

	return null !== $module['connection'] ? ligtsmtp_setting( 'connection' ) === $id : (bool) ligtsmtp_setting( $id );
}

/**
 * The settings a module still needs.
 *
 * @param string $id Module id.
 * @return string[] Keys.
 */
function ligtsmtp_module_missing( $id ) {
	$module  = ligtsmtp_module( $id );
	$missing = array();
	foreach ( $module ? $module['settings'] : array() as $key => $setting ) {
		$required = is_callable( $setting['required'] ) ? call_user_func( $setting['required'] ) : $setting['required'];
		if ( $required && '' === (string) ligtsmtp_setting( $key ) ) {
			$missing[] = $key;
		}
	}

	return $missing;
}

/**
 * The key secrets are encrypted with. It comes from the salts of wp-config.php,
 * so a copy of the database alone does not give the secrets away.
 *
 * @return string 32 bytes.
 */
function ligtsmtp_encryption_key() {
	return hash_hmac( 'sha256', 'ligtsmtp', wp_salt( 'auth' ), true );
}

/**
 * Encrypts a secret.
 *
 * @param string $text Secret.
 * @return string
 */
function ligtsmtp_encrypt( $text ) {
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

	return 'v1:' . base64_encode( $nonce . sodium_crypto_secretbox( $text, $nonce, ligtsmtp_encryption_key() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Bytes in an option.
}

/**
 * Decrypts a secret.
 *
 * @param string $stored What ligtsmtp_encrypt() returned.
 * @return string '' when it can't be read, such as after the salts were changed.
 */
function ligtsmtp_decrypt( $stored ) {
	$bytes = 0 === strpos( $stored, 'v1:' ) ? base64_decode( substr( $stored, 3 ), true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Bytes in an option.
	if ( false === $bytes || strlen( $bytes ) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
		return '';
	}
	$text = sodium_crypto_secretbox_open( substr( $bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), ligtsmtp_encryption_key() );

	return false === $text ? '' : $text;
}
