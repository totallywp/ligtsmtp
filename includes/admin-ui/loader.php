<?php
/**
 * Loads TotallyWP Admin UI, once, whatever number of plugins bring a copy.
 *
 * Copy the folder lib/ into your plugin and require this file:
 *
 *     require_once __DIR__ . '/includes/admin-ui/loader.php';
 *
 * Every copy says which version it is; on `init` the newest one is loaded and
 * the others stay unused. So call TotallyWP_Admin_UI from `admin_menu` on,
 * never while your plugin's files load.
 *
 * @package TotallyWP_Admin_UI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'TotallyWP_Admin_UI_Versions', false ) ) {

	/**
	 * Knows every copy on the site. Keep this class as small as it is: the
	 * first copy that loads decides which version of it runs.
	 */
	final class TotallyWP_Admin_UI_Versions {

		/**
		 * Version => folder.
		 *
		 * @var array<string, string>
		 */
		private static $copies = array();

		/**
		 * Adds a copy.
		 *
		 * @param string $version Version of the copy.
		 * @param string $dir     Its folder, without a slash at the end.
		 */
		public static function add( $version, $dir ) {
			if ( ! self::$copies ) {
				add_action( 'init', array( __CLASS__, 'load' ), 0 );
			}
			if ( ! isset( self::$copies[ $version ] ) ) {
				self::$copies[ $version ] = $dir;
			}
			// Required after init (a test, a late include).
			if ( did_action( 'init' ) && ! doing_action( 'init' ) ) {
				self::load();
			}
		}

		/**
		 * Loads the newest copy.
		 */
		public static function load() {
			if ( class_exists( 'TotallyWP_Admin_UI', false ) ) {
				return;
			}
			uksort( self::$copies, 'version_compare' );
			require_once end( self::$copies ) . '/class-totallywp-admin-ui.php';
		}

		/**
		 * The copies, for a look at what a site has.
		 *
		 * @return array<string, string>
		 */
		public static function all() {
			return self::$copies;
		}
	}
}

TotallyWP_Admin_UI_Versions::add( '1.2.1', __DIR__ );
