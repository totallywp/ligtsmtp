<?php
/**
 * The module registry: what a module is (docs/developers/modules.md).
 *
 * Every connection and every feature is one ligtsmtp_register_module() call in
 * its own folder, includes/<module>/module.php. Another plugin, such as a
 * LigtSMTP Pro, makes the same call on the action ligtsmtp_register_modules.
 *
 * Also loaded by uninstall.php, without the plugin: this file uses nothing but
 * its own folder and translates nothing.
 *
 * @package LigtSMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * State of the registry. Use the functions below, not this class.
 */
final class LigtSMTP_Registry {

	/**
	 * Module id => registration.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public static $modules = array();

	/**
	 * Whether the modules of this plugin are registered.
	 *
	 * @var bool
	 */
	public static $booted = false;
}

/**
 * Registers the modules of this plugin, once.
 */
function ligtsmtp_modules_boot() {
	if ( LigtSMTP_Registry::$booted ) {
		return;
	}
	LigtSMTP_Registry::$booted = true;

	foreach ( (array) glob( dirname( __DIR__ ) . '/*/module.php' ) as $file ) {
		require_once $file;
	}
}

/**
 * Lets other plugins register modules, then loads every module.
 */
function ligtsmtp_modules_start() {
	ligtsmtp_modules_boot();

	/**
	 * Fires when other plugins can call ligtsmtp_register_module().
	 *
	 * Once, on plugins_loaded priority 1. The modules of this plugin are
	 * registered before it; all modules are loaded right after it.
	 */
	do_action( 'ligtsmtp_register_modules' );

	foreach ( ligtsmtp_modules() as $id => $module ) {
		if ( $module['load'] ) {
			call_user_func( $module['load'], ligtsmtp_module_is_active( $id ) );
		}
	}
}
add_action( 'plugins_loaded', 'ligtsmtp_modules_start', 1 );

/**
 * Tells a developer about a wrong registration. Not translated: it can run
 * before init.
 *
 * @param string $message Text.
 * @return false
 */
function ligtsmtp_wrong_module( $message ) {
	_doing_it_wrong( 'ligtsmtp_register_module', esc_html( $message ), '1.0.0' );

	return false;
}

/**
 * Registers a module.
 *
 * @param string               $id   Lowercase letters, digits and underscores, starting with a letter.
 * @param array<string, mixed> $args {
 *     Everything is optional. docs/developers/modules.md has the details and an example.
 *
 *     @type callable $label       Returns the translated name. Called from init on.
 *     @type callable $description Returns one translated sentence.
 *     @type string   $edition     'pro' shows the mark "Pro".
 *     @type int      $order       Place among the others. Default 100.
 *     @type array    $connection  Makes it a way to send: 'configure' and/or 'send'. Without it the module
 *                                 is a feature with a switch, which is off until somebody switches it on.
 *     @type array    $settings    Key => definition. A key starts with the module id and an underscore.
 *     @type callable $render      Prints the page of a feature. Default its settings.
 *     @type callable $load        Runs on plugins_loaded; receives whether the module is in use.
 *     @type string[] $options     Options the uninstall removes.
 *     @type string[] $tables      Tables, without prefix, the uninstall drops.
 *     @type string[] $cron        Cron hooks, cleared when the plugin is deactivated.
 * }
 * @return bool Whether it is registered.
 */
function ligtsmtp_register_module( $id, $args = array() ) {
	ligtsmtp_modules_boot();

	if ( ! is_string( $id ) || ! preg_match( '/^[a-z][a-z0-9_]*$/', $id ) ) {
		return ligtsmtp_wrong_module( 'A module id has lowercase letters, digits and underscores, and starts with a letter.' );
	}
	// Names of settings and of constants (LIGTSMTP_...) of the plugin itself.
	$reserved = array( 'connection', 'from', 'force', 'delete', 'version', 'file', 'dir', 'url', 'core', 'update', 'pro' );
	if ( in_array( $id, $reserved, true ) || isset( LigtSMTP_Registry::$modules[ $id ] ) ) {
		return ligtsmtp_wrong_module( sprintf( 'The module id "%s" is taken.', $id ) );
	}

	$args = array_merge(
		array(
			'label'       => null,
			'description' => null,
			'edition'     => 'free',
			'order'       => 100,
			'connection'  => null,
			'settings'    => array(),
			'render'      => null,
			'load'        => null,
			'options'     => array(),
			'tables'      => array(),
			'cron'        => array(),
		),
		$args
	);

	if ( null !== $args['connection'] && empty( $args['connection']['configure'] ) && empty( $args['connection']['send'] ) ) {
		return ligtsmtp_wrong_module( sprintf( 'The connection "%s" needs "configure" or "send".', $id ) );
	}

	foreach ( $args['settings'] as $key => $setting ) {
		if ( ! preg_match( '/^' . $id . '_[a-z0-9_]+$/', (string) $key ) || ! isset( $setting['default'] ) || ! is_scalar( $setting['default'] ) ) {
			return ligtsmtp_wrong_module( sprintf( 'The setting "%1$s" of "%2$s" has to start with "%2$s_" and have a default.', $key, $id ) );
		}
		$args['settings'][ $key ] = ligtsmtp_setting_defaults( $setting, $id );
	}

	$args['id'] = $id;

	LigtSMTP_Registry::$modules[ $id ] = $args;

	return true;
}

/**
 * Fills in what a definition of a setting leaves out.
 *
 * @param array<string, mixed> $setting Definition.
 * @param string               $module  Module id, or '' for a setting of the plugin itself.
 * @return array<string, mixed>
 */
function ligtsmtp_setting_defaults( $setting, $module ) {
	return array_merge(
		array(
			'default'  => '',
			'sanitize' => null,
			'secret'   => false,
			'required' => false,
			'parent'   => '',
			'field'    => null,
			'module'   => $module,
		),
		$setting
	);
}

/**
 * Every module, or every module of one kind, in order.
 *
 * @param string $kind connection, feature or '' for both.
 * @return array<string, array<string, mixed>>
 */
function ligtsmtp_modules( $kind = '' ) {
	ligtsmtp_modules_boot();

	$modules = array_filter(
		LigtSMTP_Registry::$modules,
		function ( $module ) use ( $kind ) {
			return '' === $kind || ( 'connection' === $kind ) === ( null !== $module['connection'] );
		}
	);
	uasort(
		$modules,
		function ( $a, $b ) {
			return $a['order'] <=> $b['order'];
		}
	);

	return $modules;
}

/**
 * One module.
 *
 * @param string $id Module id.
 * @return array<string, mixed>|null
 */
function ligtsmtp_module( $id ) {
	$modules = ligtsmtp_modules();

	return $modules[ $id ] ?? null;
}

/**
 * A text of a module: its label or description. From init on.
 *
 * @param string $id   Module id.
 * @param string $text label or description.
 * @return string
 */
function ligtsmtp_module_text( $id, $text = 'label' ) {
	$module = ligtsmtp_module( $id );

	return $module && $module[ $text ] ? (string) call_user_func( $module[ $text ] ) : '';
}

/**
 * Clears the cron hooks of every module.
 */
function ligtsmtp_clear_cron() {
	foreach ( ligtsmtp_modules() as $module ) {
		array_map( 'wp_clear_scheduled_hook', $module['cron'] );
	}
}
