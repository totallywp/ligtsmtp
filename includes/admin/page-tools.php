<?php
/**
 * Tools and updates.
 *
 * @package LigtSMTP
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

self::form_start( 'tools' );
UI::title( __( 'Tools and updates', 'ligtsmtp' ) );
self::done();
LigtSMTP_Updater::render_section();
UI::section_start( __( 'When the plugin is deleted', 'ligtsmtp' ) );
UI::panel_start();
self::field(
	'delete_data',
	array(
		'label' => __( 'Delete the settings and the email log too', 'ligtsmtp' ),
		'help'  => __( 'Off: everything is still there when you install LigtSMTP again.', 'ligtsmtp' ),
	)
);
UI::panel_end();
UI::section_end();
self::form_end();
