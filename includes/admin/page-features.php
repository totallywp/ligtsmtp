<?php
/**
 * Features: every feature with its switch.
 *
 * @package LigtSMTP
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

self::form_start( 'features' );
UI::title( __( 'Features', 'ligtsmtp' ), array( 'text' => __( 'Switch on what you want. Switching something off keeps its settings and what it stored.', 'ligtsmtp' ) ) );
self::done();
UI::panel_start( __( 'Features', 'ligtsmtp' ), array( 'count' => true ) );
foreach ( ligtsmtp_modules( 'feature' ) as $ligtsmtp_id => $ligtsmtp_module ) {
	$ligtsmtp_on = ligtsmtp_module_is_active( $ligtsmtp_id );
	UI::feature(
		array(
			'id'       => 'feature-' . $ligtsmtp_id,
			'name'     => 'ligtsmtp[' . $ligtsmtp_id . ']',
			'label'    => ligtsmtp_module_text( $ligtsmtp_id ),
			'text'     => ligtsmtp_module_text( $ligtsmtp_id, 'description' ),
			'badge'    => 'pro' === $ligtsmtp_module['edition'] ? __( 'Pro', 'ligtsmtp' ) : '',
			'checked'  => $ligtsmtp_on,
			'disabled' => ligtsmtp_setting_is_fixed( $ligtsmtp_id ),
			'url'      => $ligtsmtp_on && $ligtsmtp_module['settings'] ? self::url( $ligtsmtp_id, $ligtsmtp_module['render'] ? array( 'view' => 'settings' ) : array() ) : '',
			'link'     => __( 'Settings', 'ligtsmtp' ),
		)
	);
}
UI::panel_end();
self::form_end();
