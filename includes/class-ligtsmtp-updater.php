<?php
/**
 * Updates from GitHub releases.
 *
 * The plugin header's "Update URI" points at GitHub, so WordPress asks this
 * class (through the update_plugins_github.com filter) instead of
 * WordPress.org. The newest published, non-draft, non-prerelease GitHub
 * release is the available version: GitHub's "latest release" never points at
 * a draft or a pre-release. WordPress's own update screens, one-click updates
 * and automatic background updates then work as for any other plugin.
 *
 * Each release carries two assets, written by the Release workflow
 * (.github/workflows/release.yml): "ligtsmtp.zip", the package, and
 * "update.json" with the version, requirements and readme sections. update.json
 * is fetched as a plain download from github.com, which, unlike api.github.com,
 * is not rate limited for sites on shared hosting. Only the zip attached to the
 * release is ever installed, never GitHub's source zip (it contains the
 * development files). A release without update.json is not offered.
 *
 * The contract with published releases (repository, asset names, zip folder,
 * update.json fields) is described in docs/developers/releasing.md. Don't break it: every
 * installed copy carries this class and reads releases this way.
 *
 * @package LigtSMTP
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Offers GitHub releases as WordPress plugin updates.
 */
final class LigtSMTP_Updater {

	/**
	 * GitHub repository (owner/name). Part of the updater contract.
	 */
	const REPO = 'totallywp/ligtsmtp';

	/**
	 * Release asset WordPress installs. Part of the updater contract.
	 */
	const ASSET_NAME = 'ligtsmtp.zip';

	/**
	 * Release asset with the version and readme. Part of the updater contract.
	 */
	const META_NAME = 'update.json';

	/**
	 * File that identifies the plugin inside a package.
	 */
	const MAIN_FILE = 'ligtsmtp.php';

	/**
	 * Site transient holding the last answer.
	 */
	const CACHE = 'ligtsmtp_github_release';

	/**
	 * Option holding the last release a check found (version, date, check
	 * time and the base URL it came from). It never expires:
	 * the page falls back to it once the transient is gone. For the whole network.
	 */
	const LAST_RELEASE_OPTION = 'ligtsmtp_last_release';

	/**
	 * How long a release is cached.
	 */
	const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * How long a failed check is cached before trying again.
	 */
	const ERROR_TTL = HOUR_IN_SECONDS;

	/**
	 * Nonce action of the "Check for updates" and automatic-update links.
	 */
	const NONCE = 'ligtsmtp_updates';

	/**
	 * Hooks the updater into WordPress.
	 */
	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'update_info' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_information' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder_name' ), 10, 4 );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_filter( 'http_request_host_is_external', array( __CLASS__, 'allow_test_host' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'after_upgrade' ), 10, 2 );
		add_action( 'admin_post_ligtsmtp_check_updates', array( __CLASS__, 'handle_check_now' ) );
		add_action( 'admin_post_ligtsmtp_auto_update', array( __CLASS__, 'handle_auto_update' ) );
		add_action( 'admin_notices', array( __CLASS__, 'check_notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'check_notice' ) );
	}

	/**
	 * The plugin's basename, e.g. "ligtsmtp/ligtsmtp.php".
	 *
	 * Read from the running copy, so an install in another folder updates itself.
	 *
	 * @return string
	 */
	public static function basename() {
		return plugin_basename( LIGTSMTP_FILE );
	}

	/**
	 * Slug WordPress uses for the "View details" popup: the plugin's folder.
	 *
	 * @return string
	 */
	public static function slug() {
		return dirname( self::basename() );
	}

	/**
	 * GitHub repository URL, for links.
	 *
	 * @return string
	 */
	public static function repo_url() {
		return 'https://github.com/' . self::REPO;
	}

	/**
	 * The page with the updates, Settings > LigtSMTP > Tools and updates.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'options-general.php?page=ligtsmtp&tab=tools' );
	}

	/**
	 * Where releases are read from: the repository URL.
	 *
	 * For testing only, a local or development site can point this at another
	 * server with the same layout (releases/latest/download/update.json and
	 * releases/download/<tag>/ligtsmtp.zip), through the
	 * LIGTSMTP_UPDATE_URL constant or the ligtsmtp_update_base_url filter.
	 * Both are ignored unless wp_get_environment_type() is "local" or
	 * "development", so a production site always reads GitHub.
	 *
	 * @return string URL without a trailing slash.
	 */
	public static function base_url() {
		$base = self::repo_url();

		if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
			return $base;
		}

		$override = defined( 'LIGTSMTP_UPDATE_URL' ) ? (string) LIGTSMTP_UPDATE_URL : '';

		/**
		 * Filters the base URL releases are read from (testing only).
		 *
		 * Only applied on local and development sites.
		 *
		 * @since 1.0.0
		 *
		 * @param string $override Base URL, or '' for GitHub.
		 */
		$override = (string) apply_filters( 'ligtsmtp_update_base_url', $override );
		$override = untrailingslashit( esc_url_raw( $override, array( 'http', 'https' ) ) );

		return '' !== $override ? $override : $base;
	}

	/**
	 * Lets WordPress download the package from a test server on this computer.
	 *
	 * WordPress refuses to download updates from local addresses. Only the host
	 * of a test override (see base_url()) is allowed, so this does nothing on a
	 * site that reads GitHub.
	 *
	 * @param bool   $external Whether the host counts as external.
	 * @param string $host     Host name.
	 * @return bool
	 */
	public static function allow_test_host( $external, $host ) {
		$base = self::base_url();
		if ( self::repo_url() !== $base && strtolower( (string) wp_parse_url( $base, PHP_URL_HOST ) ) === strtolower( (string) $host ) ) {
			return true;
		}

		return $external;
	}

	/**
	 * Whether this copy is a version-control checkout (a development copy).
	 *
	 * WordPress replaces the whole folder on update, including .git, so no
	 * update is offered for a checkout.
	 *
	 * @return bool
	 */
	public static function is_checkout() {
		$checkout = file_exists( LIGTSMTP_DIR . '.git' ) || file_exists( LIGTSMTP_DIR . '.svn' ) || file_exists( LIGTSMTP_DIR . '.hg' );

		/**
		 * Filters whether this copy counts as a development checkout, which is
		 * never offered updates.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $checkout Whether the plugin folder holds .git, .svn or .hg.
		 */
		return (bool) apply_filters( 'ligtsmtp_updater_is_checkout', $checkout );
	}

	/*
	 * Reading the latest release.
	 */

	/**
	 * Latest release, cached.
	 *
	 * @param bool $force Skip the cache.
	 * @return array<string, mixed>|null Release data, or null when none could be read.
	 */
	public static function release( $force = false ) {
		$base   = self::base_url();
		$cached = get_site_transient( self::CACHE );
		if ( ! $force && is_array( $cached ) && ( $cached['base'] ?? '' ) === $base ) {
			return $cached['release'] ?? null;
		}

		$release = self::fetch( $base );
		if ( is_string( $release ) ) {
			self::cache( null, $release, $base );
			return null;
		}
		self::cache( $release, '', $base );
		update_site_option(
			self::LAST_RELEASE_OPTION,
			array(
				'version'   => $release['version'],
				'published' => $release['published'],
				'checked'   => time(),
				'base'      => $base,
			)
		);

		return $release;
	}

	/**
	 * Reads the latest release from its update.json asset.
	 *
	 * @param string $base Base URL (see base_url()).
	 * @return array<string, mixed>|string Release data, or why there is none.
	 */
	private static function fetch( $base ) {
		$response = wp_remote_get(
			$base . '/releases/latest/download/' . self::META_NAME,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/json',
					'User-Agent' => 'LigtSMTP-Updater/' . LIGTSMTP_VERSION,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response->get_error_message();
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return __( 'No published release with update information found on GitHub yet.', 'ligtsmtp' );
		}
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return sprintf( __( 'GitHub answered with HTTP %d.', 'ligtsmtp' ), $code );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['tag'] ) || empty( $data['version'] ) || ! is_string( $data['tag'] ) || ! is_string( $data['version'] ) ) {
			return __( 'The latest release has no valid update information.', 'ligtsmtp' );
		}

		$tag     = $data['tag'];
		$version = $data['version'];

		// Plain versions only. A hyphen marks a pre-release, which is never offered.
		if ( ! preg_match( '/^\d+(\.\d+){1,3}$/', $version ) || false !== strpos( $tag, '-' ) ) {
			/* translators: %s: Git tag name. */
			return sprintf( __( 'The latest release "%s" is not a stable version.', 'ligtsmtp' ), $tag );
		}

		$sections = array();
		foreach ( (array) ( $data['sections'] ?? array() ) as $key => $text ) {
			if ( is_string( $text ) ) {
				$sections[ sanitize_key( (string) $key ) ] = $text;
			}
		}

		$text = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? $data[ $key ] : '';
		};

		return array(
			'version'      => $version,
			'tag'          => $tag,
			// Only ever install the zip attached to a release of this repository.
			'package'      => $base . '/releases/download/' . rawurlencode( $tag ) . '/' . self::ASSET_NAME,
			'html_url'     => self::repo_url() . '/releases/tag/' . rawurlencode( $tag ),
			'notes'        => $text( 'notes' ),
			'published'    => $text( 'published' ),
			'requires'     => $text( 'requires' ),
			'tested'       => $text( 'tested' ),
			'requires_php' => $text( 'requires_php' ),
			'sections'     => $sections,
		);
	}

	/**
	 * Caches a release (or the reason none was found).
	 *
	 * @param array<string, mixed>|null $release Release data.
	 * @param string                    $error   Error message.
	 * @param string                    $base    Base URL it was read from.
	 */
	private static function cache( $release, $error, $base ) {
		set_site_transient(
			self::CACHE,
			array(
				'release' => $release,
				'error'   => $error,
				'checked' => time(),
				'base'    => $base,
			),
			$release ? self::CACHE_TTL : self::ERROR_TTL
		);
	}

	/**
	 * Cached release, error and time of the last check.
	 *
	 * @return array<string, mixed>
	 */
	public static function cached_state() {
		$cached = get_site_transient( self::CACHE );

		return is_array( $cached ) ? $cached : array();
	}

	/**
	 * What the settings page shows: the cached state while the transient
	 * lasts, else the last release a check found (see LAST_RELEASE_OPTION),
	 * read from the same server. Never asks GitHub.
	 *
	 * @return array<string, mixed>
	 */
	public static function display_state() {
		$state = self::cached_state();
		if ( ! empty( $state ) ) {
			return $state;
		}

		$last = get_site_option( self::LAST_RELEASE_OPTION );
		if ( ! is_array( $last ) || empty( $last['version'] ) || ( $last['base'] ?? '' ) !== self::base_url() ) {
			return array();
		}

		return array(
			'release' => array(
				'version'      => (string) $last['version'],
				'published'    => (string) ( $last['published'] ?? '' ),
				'requires'     => '',
				'requires_php' => '',
			),
			'error'   => '',
			'checked' => (int) ( $last['checked'] ?? 0 ),
		);
	}

	/**
	 * Forgets the cached release.
	 */
	public static function flush() {
		delete_site_transient( self::CACHE );
	}

	/**
	 * Whether this site meets a release's "Requires at least" and "Requires PHP".
	 *
	 * @param array<string, mixed> $release Release data.
	 * @return bool
	 */
	public static function is_compatible( $release ) {
		return is_wp_version_compatible( $release['requires'] ) && is_php_version_compatible( $release['requires_php'] );
	}

	/**
	 * Minimal WordPress readme.txt parser, used for the installed readme.txt.
	 *
	 * @param string $text Readme contents.
	 * @return array<string, string> Sections keyed like .github/scripts/release-meta.php keys them.
	 */
	public static function readme_sections( $text ) {
		$text     = str_replace( "\r", '', $text );
		$sections = array();
		$parts    = preg_split( '/^==\s*(.+?)\s*==\s*$/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		$parts    = is_array( $parts ) ? $parts : array();
		$count    = count( $parts );
		for ( $i = 1; $i < $count; $i += 2 ) {
			if ( '=' === $parts[ $i ][0] ) {
				continue; // The "=== Name ===" title line.
			}
			$sections[ sanitize_key( str_replace( ' ', '_', $parts[ $i ] ) ) ] = trim( $parts[ $i + 1 ] ?? '' );
		}

		return $sections;
	}

	/**
	 * Converts readme/Markdown text to the limited HTML WordPress shows in the details popup.
	 *
	 * @param string $text Text.
	 * @return string HTML.
	 */
	public static function to_html( $text ) {
		$lines = explode( "\n", str_replace( "\r", '', trim( $text ) ) );
		$lines = array_merge( $lines, array( '' ) ); // A blank line at the end closes the last paragraph or list.
		$html  = '';
		$items = array();
		$para  = array();

		foreach ( $lines as $line ) {
			$trim    = trim( $line );
			$heading = (bool) preg_match( '/^(?:=\s*(.+?)\s*=|#{1,6}\s+(.+))$/', $trim, $head );
			$item    = ! $heading && preg_match( '/^[*\-+]\s+(.+)$/', $trim, $bullet );

			if ( $para && ( '' === $trim || $heading || $item ) ) {
				$html .= '<p>' . self::inline_html( implode( ' ', $para ) ) . "</p>\n";
				$para  = array();
			}
			if ( $items && ! $item ) {
				$html .= "<ul>\n<li>" . implode( "</li>\n<li>", $items ) . "</li>\n</ul>\n";
				$items = array();
			}

			if ( $heading ) {
				$html .= '<h4>' . self::inline_html( '' !== $head[1] ? $head[1] : $head[2] ) . "</h4>\n";
			} elseif ( $item ) {
				$items[] = self::inline_html( $bullet[1] );
			} elseif ( '' !== $trim ) {
				$para[] = $trim;
			}
		}

		return $html;
	}

	/**
	 * Escapes one line and turns `code`, **bold** and [links](https://...) into HTML.
	 *
	 * @param string $line Text.
	 * @return string HTML.
	 */
	private static function inline_html( $line ) {
		$line = esc_html( $line );
		$line = (string) preg_replace( '/`([^`]+)`/', '<code>$1</code>', $line );
		$line = (string) preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $line );

		return (string) preg_replace_callback(
			'/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/',
			static function ( $m ) {
				return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '">' . $m[1] . '</a>';
			},
			$line
		);
	}

	/**
	 * "Tested up to: 7.1" covers every 7.1.x release, the way WordPress.org reports it.
	 *
	 * WordPress itself compares full versions, so 7.1.4 would otherwise count as untested.
	 *
	 * @param string $tested Tested-up-to value from readme.txt.
	 * @return string
	 */
	public static function tested( $tested ) {
		$current = (string) get_bloginfo( 'version' );
		if ( '' !== $tested && 0 === strpos( $current, rtrim( $tested, '.' ) . '.' ) ) {
			return $current;
		}

		return $tested;
	}

	/*
	 * WordPress update integration.
	 */

	/**
	 * Tells WordPress about the latest release.
	 *
	 * WordPress compares the version itself and lists the plugin under
	 * "updates" or "no updates". A release this site can't run (its
	 * "requires" or "requires_php" isn't met) is reported without a package:
	 * WordPress shows it as incompatible, and nothing (one-click, bulk,
	 * automatic or WP-CLI update) can install it.
	 *
	 * @param array<string, mixed>|false $update      Update data so far.
	 * @param array<string, string>      $plugin_data Plugin headers.
	 * @param string                     $plugin_file Plugin file.
	 * @return array<string, mixed>|false
	 */
	public static function update_info( $update, $plugin_data, $plugin_file ) {
		if ( self::basename() !== $plugin_file || self::is_checkout() ) {
			return $update;
		}
		$release = self::release();
		if ( ! $release ) {
			return $update;
		}

		return array(
			'slug'         => self::slug(),
			'version'      => $release['version'],
			'url'          => self::repo_url(),
			'package'      => self::is_compatible( $release ) ? $release['package'] : '',
			'requires'     => $release['requires'],
			'tested'       => self::tested( $release['tested'] ),
			'requires_php' => $release['requires_php'],
			'icons'        => array(),
		);
	}

	/**
	 * Fills the "View details" popup.
	 *
	 * @param false|object|array<string, mixed> $result Result so far.
	 * @param string                            $action API action.
	 * @param object                            $args   Arguments.
	 * @return false|object|array<string, mixed>
	 */
	public static function plugin_information( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || self::slug() !== $args->slug ) {
			return $result;
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$local    = get_plugin_data( LIGTSMTP_FILE, false, false );
		$release  = self::release();
		$sections = $release ? $release['sections'] : self::local_readme_sections();

		// The readme changelog already holds this release's entry; the release notes are only a fallback.
		$changelog = '';
		if ( ! empty( $sections['changelog'] ) ) {
			$changelog = self::to_html( $sections['changelog'] );
		} elseif ( $release && '' !== trim( $release['notes'] ) ) {
			$changelog = '<h4>' . esc_html( $release['tag'] ) . '</h4>' . self::to_html( $release['notes'] );
		}

		$html_sections = array_filter(
			array(
				'description'  => isset( $sections['description'] ) ? self::to_html( $sections['description'] ) : esc_html( $local['Description'] ),
				'installation' => isset( $sections['installation'] ) ? self::to_html( $sections['installation'] ) : '',
				'faq'          => isset( $sections['frequently_asked_questions'] ) ? self::to_html( $sections['frequently_asked_questions'] ) : '',
				'changelog'    => $changelog,
			)
		);

		return (object) array(
			'name'          => __( 'LigtSMTP', 'ligtsmtp' ),
			'slug'          => self::slug(),
			'version'       => $release ? $release['version'] : $local['Version'],
			'author'        => esc_html( wp_strip_all_tags( $local['Author'] ) ),
			'homepage'      => self::repo_url(),
			'requires'      => $release ? $release['requires'] : $local['RequiresWP'],
			'tested'        => self::tested( $release ? $release['tested'] : '' ),
			'requires_php'  => $release ? $release['requires_php'] : $local['RequiresPHP'],
			'last_updated'  => $release ? $release['published'] : '',
			'download_link' => $release && self::is_compatible( $release ) ? $release['package'] : '',
			'sections'      => $html_sections,
			'banners'       => array(),
			'external'      => true,
		);
	}

	/**
	 * Sections of the installed readme.txt, for when no release could be read.
	 *
	 * @return array<string, string>
	 */
	private static function local_readme_sections() {
		$file = LIGTSMTP_DIR . 'readme.txt';
		if ( ! is_readable( $file ) ) {
			return array();
		}

		return self::readme_sections( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	}

	/**
	 * Makes sure the unpacked update ends up in the plugin's own folder.
	 *
	 * The release zip's top folder is "ligtsmtp". A copy installed
	 * in another folder keeps that folder.
	 *
	 * @param string|WP_Error      $source        Unpacked source folder.
	 * @param string               $remote_source Temporary parent folder.
	 * @param WP_Upgrader|null     $upgrader      Upgrader.
	 * @param array<string, mixed> $hook_extra    Context.
	 * @return string|WP_Error
	 */
	public static function fix_folder_name( $source, $remote_source, $upgrader = null, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( ! is_string( $source ) || ! isset( $hook_extra['plugin'] ) || self::basename() !== $hook_extra['plugin'] || ! $wp_filesystem ) {
			return $source;
		}

		if ( ! file_exists( trailingslashit( $source ) . self::MAIN_FILE ) ) {
			return new WP_Error( 'ligtsmtp_bad_package', __( 'The update package does not contain LigtSMTP.', 'ligtsmtp' ) );
		}

		$wanted = trailingslashit( $remote_source ) . self::slug();
		if ( untrailingslashit( $source ) === $wanted ) {
			return $source;
		}
		if ( $wp_filesystem->move( $source, $wanted, true ) ) {
			return trailingslashit( $wanted );
		}

		return new WP_Error( 'ligtsmtp_rename_failed', __( 'Could not prepare the LigtSMTP update folder.', 'ligtsmtp' ) );
	}

	/**
	 * Clears the cache once this plugin itself was updated.
	 *
	 * @param WP_Upgrader          $upgrader Upgrader.
	 * @param array<string, mixed> $options  Context.
	 */
	public static function after_upgrade( $upgrader, $options ) {
		if ( 'update' === ( $options['action'] ?? '' ) && 'plugin' === ( $options['type'] ?? '' ) && in_array( self::basename(), (array) ( $options['plugins'] ?? array() ), true ) ) {
			self::flush();
		}
	}

	/*
	 * Admin: "Check for updates" and automatic updates.
	 */

	/**
	 * Nonce-protected "Check for updates" URL.
	 *
	 * @param string $return_to Screen to come back to: 'plugins' or 'settings'.
	 * @return string
	 */
	public static function check_url( $return_to = 'plugins' ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=ligtsmtp_check_updates&return=' . $return_to ), self::NONCE );
	}

	/**
	 * Adds "Check for updates" and "Releases on GitHub" links on the Plugins screen.
	 *
	 * @param string[] $links Plugin row links.
	 * @param string   $file  Plugin file.
	 * @return string[]
	 */
	public static function row_meta( $links, $file ) {
		if ( self::basename() !== $file || ! current_user_can( 'update_plugins' ) ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( self::check_url() ) . '">' . esc_html__( 'Check for updates', 'ligtsmtp' ) . '</a>';
		$links[] = '<a href="' . esc_url( self::repo_url() . '/releases' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Releases on GitHub', 'ligtsmtp' ) . '</a>';

		return $links;
	}

	/**
	 * Checks GitHub for a new release right away.
	 */
	public static function handle_check_now() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ligtsmtp' ), 403 );
		}
		check_admin_referer( self::NONCE );

		self::flush();
		self::release( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		set_transient( 'ligtsmtp_update_check_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );
		$return = isset( $_GET['return'] ) && 'settings' === $_GET['return'] ? self::settings_url() : ( is_multisite() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' ) );
		wp_safe_redirect( $return );
		exit;
	}

	/**
	 * Result of "Check for updates", shown once.
	 */
	public static function check_notice() {
		$key = 'ligtsmtp_update_check_' . get_current_user_id();
		if ( ! get_transient( $key ) ) {
			return;
		}
		delete_transient( $key );

		$state   = self::cached_state();
		$release = $state['release'] ?? null;
		if ( self::is_checkout() ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
				esc_html__( 'LigtSMTP: this copy is a version-control checkout, so updates are not offered. Update it with git.', 'ligtsmtp' )
			);
		} elseif ( ! $release ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p>%s %s</p></div>',
				esc_html__( 'LigtSMTP could not check for updates.', 'ligtsmtp' ),
				esc_html( $state['error'] ?? '' )
			);
		} elseif ( version_compare( $release['version'], LIGTSMTP_VERSION, '>' ) ) {
			printf(
				'<div class="notice notice-info is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
				esc_html(
					sprintf(
						/* translators: 1: new version number, 2: installed version number. */
						__( 'LigtSMTP %1$s is available (you have %2$s).', 'ligtsmtp' ),
						$release['version'],
						LIGTSMTP_VERSION
					)
				),
				esc_url( network_admin_url( 'update-core.php' ) ),
				esc_html__( 'Go to Updates', 'ligtsmtp' )
			);
		} else {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: version number. */
						__( 'LigtSMTP is up to date (version %s).', 'ligtsmtp' ),
						LIGTSMTP_VERSION
					)
				)
			);
		}
	}

	/**
	 * Whether automatic updates are on for this plugin.
	 *
	 * @return bool
	 */
	public static function auto_update_enabled() {
		return in_array( self::basename(), (array) get_site_option( 'auto_update_plugins', array() ), true );
	}

	/**
	 * Nonce-protected URL that turns automatic updates on or off.
	 *
	 * A link rather than a form: the page has a form around it.
	 *
	 * @param bool $enable Whether the link turns them on.
	 * @return string
	 */
	private static function auto_update_url( $enable ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=ligtsmtp_auto_update&enable=' . ( $enable ? '1' : '0' ) ), self::NONCE );
	}

	/**
	 * Turns automatic updates for this plugin on or off.
	 */
	public static function handle_auto_update() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ligtsmtp' ), 403 );
		}
		check_admin_referer( self::NONCE );

		$enabled = array_diff( (array) get_site_option( 'auto_update_plugins', array() ), array( self::basename() ) );
		if ( ! empty( $_GET['enable'] ) ) {
			$enabled[] = self::basename();
		}
		update_site_option( 'auto_update_plugins', array_values( array_unique( $enabled ) ) );

		wp_safe_redirect( self::settings_url() );
		exit;
	}

	/**
	 * The section on Tools and updates. Everything it offers is a link, never a
	 * form of its own. Never asks GitHub: it shows what the last check found.
	 */
	public static function render_section() {
		if ( ! current_user_can( 'update_plugins' ) || ! class_exists( 'TotallyWP_Admin_UI' ) ) {
			return;
		}

		$state   = self::display_state();
		$release = $state['release'] ?? null;
		$newer   = $release && version_compare( $release['version'], LIGTSMTP_VERSION, '>' );
		$detail  = '';

		// The tone is the icon before the status: good, warn, bad, wait or none.
		if ( self::is_checkout() ) {
			$tone   = '';
			$status = __( 'Version-control checkout', 'ligtsmtp' );
			$detail = __( 'Updates are not offered for a git checkout. Update it with git.', 'ligtsmtp' );
		} elseif ( $release && $newer && ! self::is_compatible( $release ) ) {
			$tone = 'warn';
			/* translators: %s: version number. */
			$status = sprintf( __( 'Version %s cannot be installed', 'ligtsmtp' ), $release['version'] );
			/* translators: 1: WordPress version, 2: PHP version. */
			$detail = sprintf( __( 'This release needs WordPress %1$s and PHP %2$s or newer, so it will not be installed here.', 'ligtsmtp' ), $release['requires'], $release['requires_php'] );
		} elseif ( $release && $newer ) {
			$tone = 'warn';
			/* translators: %s: version number. */
			$status = sprintf( __( 'Update available: %s', 'ligtsmtp' ), $release['version'] );
		} elseif ( $release ) {
			$tone   = 'good';
			$status = __( 'Up to date', 'ligtsmtp' );
		} elseif ( ! empty( $state['error'] ) ) {
			$tone   = 'bad';
			$status = __( 'Could not check for updates', 'ligtsmtp' );
			$detail = (string) $state['error'];
		} else {
			$tone   = 'wait';
			$status = __( 'Not checked yet', 'ligtsmtp' );
		}

		// Under the status: what is wrong, then the versions and the last check.
		$lines = '' !== $detail ? array( $detail ) : array();
		/* translators: %s: version number. */
		$lines[] = sprintf( __( 'Installed version: %s', 'ligtsmtp' ), LIGTSMTP_VERSION );
		if ( $release ) {
			/* translators: %s: version number. */
			$lines[] = sprintf( __( 'Latest release: %s', 'ligtsmtp' ), $release['version'] );
		}
		if ( ! empty( $state['checked'] ) ) {
			/* translators: %s: time span, e.g. "5 mins". */
			$lines[] = sprintf( __( 'Last checked: %s ago', 'ligtsmtp' ), human_time_diff( (int) $state['checked'] ) );
		}

		$buttons = '';
		if ( $release && $newer && self::is_compatible( $release ) && ! self::is_checkout() ) {
			$buttons .= TotallyWP_Admin_UI::get(
				'button',
				__( 'Go to Updates', 'ligtsmtp' ),
				array(
					'variant' => 'primary',
					'url'     => network_admin_url( 'update-core.php' ),
				)
			);
		}
		$buttons .= TotallyWP_Admin_UI::get(
			'button',
			__( 'Check for updates now', 'ligtsmtp' ),
			array(
				'icon' => 'refresh',
				'url'  => self::check_url( 'settings' ),
			)
		);

		TotallyWP_Admin_UI::section_start(
			__( 'Plugin updates', 'ligtsmtp' ),
			sprintf(
				/* translators: %s: link to the GitHub repository. */
				esc_html__( 'Updates come from %s. WordPress checks twice a day and lists new versions under Dashboard > Updates.', 'ligtsmtp' ),
				'<a href="' . esc_url( self::repo_url() . '/releases' ) . '" target="_blank" rel="noopener">github.com/' . esc_html( self::REPO ) . '</a>'
			),
			'ligtsmtp-updates'
		);
		TotallyWP_Admin_UI::panel_start();
		TotallyWP_Admin_UI::item(
			array(
				'title' => $status,
				'text'  => implode( '<br>', array_map( 'esc_html', $lines ) ),
				'tone'  => $tone,
				'end'   => $buttons,
			)
		);

		if ( wp_is_auto_update_enabled_for_type( 'plugin' ) ) {
			$on = self::auto_update_enabled();
			TotallyWP_Admin_UI::item(
				array(
					'title' => $on ? __( 'Automatic updates: on', 'ligtsmtp' ) : __( 'Automatic updates: off', 'ligtsmtp' ),
					'text'  => $on
						? esc_html__( 'New releases install automatically in the background.', 'ligtsmtp' )
						: esc_html__( 'You install new releases yourself from Dashboard > Updates.', 'ligtsmtp' ),
					'tone'  => $on ? 'good' : '',
					'end'   => TotallyWP_Admin_UI::get(
						'button',
						$on ? __( 'Turn off', 'ligtsmtp' ) : __( 'Turn on', 'ligtsmtp' ),
						array( 'url' => self::auto_update_url( ! $on ) )
					),
				)
			);
		}

		TotallyWP_Admin_UI::panel_end();
		TotallyWP_Admin_UI::section_end();
	}
}
