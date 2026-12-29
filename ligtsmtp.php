<?php
/**
 * Plugin Name:       LigtSMTP
 * Plugin URI:        https://github.com/totallywp/ligtsmtp
 * Description:       Sends the email of your site through SMTP, Amazon SES or SendGrid, and keeps a log of it if you like.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            TotallyWP
 * Author URI:        https://totallywp.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ligtsmtp
 * Domain Path:       /languages
 * Update URI:        https://github.com/totallywp/ligtsmtp
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Keep equal to "Version" above. */
define( 'LIGTSMTP_VERSION', '1.0.0' );
define( 'LIGTSMTP_FILE', __FILE__ );
define( 'LIGTSMTP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LIGTSMTP_URL', plugin_dir_url( __FILE__ ) );

/**
 * What an add-on such as LigtSMTP Pro can build on (docs/developers/pro.md).
 *
 * An add-on asks for this number, never for a version. Raise it when an add-on
 * needs something new from this plugin, and never remove it.
 */
define( 'LIGTSMTP_CORE', 1 );

require_once LIGTSMTP_DIR . 'includes/admin-ui/loader.php';
require_once LIGTSMTP_DIR . 'includes/core/registry.php';
require_once LIGTSMTP_DIR . 'includes/core/settings.php';
require_once LIGTSMTP_DIR . 'includes/core/http.php';
require_once LIGTSMTP_DIR . 'includes/core/class-ligtsmtp-mailer.php';
require_once LIGTSMTP_DIR . 'includes/class-ligtsmtp-updater.php';

LigtSMTP_Mailer::init();
LigtSMTP_Updater::init();

if ( is_admin() ) {
	require_once LIGTSMTP_DIR . 'includes/admin/class-ligtsmtp-admin.php';
	LigtSMTP_Admin::init();
}

add_action(
	'init',
	function () {
		load_plugin_textdomain( 'ligtsmtp', false, dirname( plugin_basename( LIGTSMTP_FILE ) ) . '/languages' );
	},
	1
);

register_deactivation_hook( __FILE__, 'ligtsmtp_clear_cron' );
