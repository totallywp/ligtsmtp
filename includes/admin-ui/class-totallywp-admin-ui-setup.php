<?php
/**
 * The first start of a plugin: a few steps that set it up.
 *
 * A plugin describes its steps; this shows them, checks and keeps the answers,
 * goes on where somebody left, runs long work in parts, and offers the setup
 * once on the Plugins screen. It never opens by itself.
 *
 * @package TotallyWP_Admin_UI
 */

use TotallyWP_Admin_UI as UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One setup. Make it with register(), on init.
 */
final class TotallyWP_Admin_UI_Setup {

	/**
	 * The setups of this request: id => setup.
	 *
	 * @var array<string, TotallyWP_Admin_UI_Setup>
	 */
	private static $all = array();

	/**
	 * Id: letters, digits and underscores. The option is this with _setup.
	 *
	 * @var string
	 */
	private $id;

	/**
	 * Arguments of register().
	 *
	 * @var array<string, mixed>
	 */
	private $args;

	/**
	 * What is kept: status, done (ids of steps) and answers.
	 *
	 * @var array<string, mixed>|null
	 */
	private $state = null;

	/**
	 * What was wrong with the last try: step, errors and input.
	 *
	 * @var array<string, mixed>|null
	 */
	private $last = null;

	/* Making one ----------------------------------------------------------- */

	/**
	 * Registers a setup. Call it on init, also for AJAX and admin-post.php.
	 *
	 * @param string               $id   Id, starting with the prefix of your plugin.
	 * @param array<string, mixed> $args {
	 *     @type string   $title        Heading of the page, "Set up My Plugin".
	 *     @type string   $url          Address of the page where you call render().
	 *     @type string   $leave        Address of "Leave setup".
	 *     @type string   $capability   Who may do it. Default manage_options.
	 *     @type callable $steps        Gives the steps: id => step. See below.
	 *     @type callable $requirements Gives what has to be there: a list of arguments for item(). With the
	 *                                  tone bad in it, the steps wait. An item may have do and label: a button
	 *                                  that runs one of the actions.
	 *     @type array    $requirements_title Title and text of that screen.
	 *     @type array    $actions      Name => callable( $setup, $raw ), for buttons made with do_button().
	 *                                  Return a WP_Error to say what is wrong.
	 *     @type callable $finish       Runs after the last step: do here what setup is for.
	 *     @type callable $done         Prints the last screen.
	 *     @type array    $notice       title, text and button of the notice on the Plugins screen.
	 *     @type array    $words        Your translated words, see words().
	 * }
	 *
	 * A step has label, and optional: hint (under the label), title, text, and
	 *  - when      false leaves the step out,
	 *  - panels    a list of panels: title, text and fields, id => arguments of UI::field() with default,
	 *              children (shown while it is on), children_on, and limits for a number. A field of the
	 *              type password is given to save, and never kept or printed,
	 *  - before, after  callable( $setup ), prints more,
	 *  - save      callable( $values, $setup, $raw ): gives the answers to keep, or a WP_Error with the ids
	 *              of fields as codes. Without it the checked values are kept,
	 *  - stay      callable( $setup ): true shows the same step again after saving, with more to ask,
	 *  - ready     callable( $setup ): false keeps the button to go on off,
	 *  - next, skip  text of the buttons; skip_leaves true: skipping it leaves the setup,
	 *  - live      callable( $setup ), prints the part that changes while it works,
	 *  - tick      callable( $setup ): does a part of the work, or looks whether it is done, and gives true
	 *              when it is. With every (milliseconds between two), running (callable: false waits),
	 *              pause (texts of the button: pause, go on), tick_label (the button without JavaScript)
	 *              and ticked (read out when it is done).
	 * @return TotallyWP_Admin_UI_Setup
	 */
	public static function register( $id, $args ) {
		$setup       = new self();
		$setup->id   = $id;
		$setup->args = array_merge(
			array(
				'title'              => '',
				'url'                => '',
				'leave'              => admin_url(),
				'capability'         => 'manage_options',
				'steps'              => '__return_empty_array',
				'requirements'       => '__return_empty_array',
				'requirements_title' => array( '', '' ),
				'actions'            => array(),
				'finish'             => null,
				'done'               => '__return_null',
				'notice'             => array(),
				'words'              => array(),
			),
			$args
		);

		self::$all[ $id ] = $setup;
		add_action( 'admin_post_' . $id . '_setup', array( $setup, 'handle' ) );
		add_action( 'wp_ajax_' . $id . '_setup', array( $setup, 'handle_tick' ) );
		add_action( 'admin_notices', array( $setup, 'notice' ) );

		return $setup;
	}

	/**
	 * A setup that was registered.
	 *
	 * @param string $id Id.
	 * @return TotallyWP_Admin_UI_Setup|null
	 */
	public static function get( $id ) {
		return isset( self::$all[ $id ] ) ? self::$all[ $id ] : null;
	}

	/**
	 * Offers the setup on the Plugins screen. Call it in your activation hook.
	 * It keeps quiet when setup was offered before, when several plugins are
	 * activated at once, for a network, and in WP-CLI.
	 *
	 * @param string $id  Id.
	 * @param bool   $set Whether the site has settings of the plugin already.
	 */
	public static function offer( $id, $set = false ) {
		// phpcs:disable WordPress.Security.NonceVerification -- WordPress checked it; this only looks how many plugins there are.
		$many = isset( $_REQUEST['checked'] ) || isset( $_GET['activate-multi'] );
		// phpcs:enable
		if ( $set || $many || is_network_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) || false !== get_option( $id . '_setup' ) ) {
			return;
		}

		/**
		 * Filters whether a plugin offers its setup after it was activated. A
		 * plugin that sets up the whole site says no.
		 *
		 * @param bool   $offer Default true.
		 * @param string $id    Id of the setup.
		 */
		if ( apply_filters( 'totallywp_admin_ui_offer_setup', true, $id ) ) {
			update_option( $id . '_setup', array( 'status' => 'offered' ), false );
		}
	}

	/* What is kept ---------------------------------------------------------- */

	/**
	 * Reads what is kept.
	 *
	 * @return array<string, mixed>
	 */
	private function state() {
		if ( null === $this->state ) {
			$this->state = array_merge(
				array(
					'status'  => '',
					'done'    => array(),
					'answers' => array(),
				),
				(array) get_option( $this->id . '_setup', array() )
			);
		}

		return $this->state;
	}

	/**
	 * Keeps something.
	 *
	 * @param array<string, mixed> $change status, done or answers.
	 */
	private function keep( $change ) {
		$this->state = array_merge( $this->state(), $change );
		update_option( $this->id . '_setup', $this->state, false );
	}

	/**
	 * How far it is: '' (never seen), offered, started, finished or dismissed.
	 *
	 * @return string
	 */
	public function status() {
		return $this->state()['status'];
	}

	/**
	 * An answer.
	 *
	 * @param string $key     Id of a field, or what save gave.
	 * @param mixed  $missing When there is none.
	 * @return mixed
	 */
	public function answer( $key, $missing = null ) {
		$answers = $this->state()['answers'];

		return array_key_exists( $key, $answers ) ? $answers[ $key ] : $missing;
	}

	/**
	 * Every answer.
	 *
	 * @return array<string, mixed>
	 */
	public function answers() {
		return $this->state()['answers'];
	}

	/**
	 * Keeps answers beside those that are there.
	 *
	 * @param array<string, mixed> $answers Key => value; null forgets it.
	 */
	public function set_answers( $answers ) {
		$this->keep(
			array(
				'answers' => array_filter(
					array_merge( $this->answers(), $answers ),
					function ( $value ) {
						return null !== $value;
					}
				),
			)
		);
	}

	/**
	 * Forgets everything. What setup made stays.
	 */
	public function reset() {
		$this->state = null;
		delete_option( $this->id . '_setup' );
		delete_transient( $this->last_name() );
	}

	/**
	 * Shows the offer again, for "Run setup again" or a test.
	 */
	public function offer_again() {
		$this->reset();
		$this->keep( array( 'status' => 'offered' ) );
	}

	/* Steps ----------------------------------------------------------------- */

	/**
	 * The steps that count for this site.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function steps() {
		$steps = array();
		foreach ( call_user_func( $this->args['steps'], $this ) as $id => $step ) {
			if ( ! isset( $step['when'] ) || $step['when'] ) {
				$steps[ $id ] = $step;
			}
		}

		return $steps;
	}

	/**
	 * The first step that is not done; '' when all are.
	 *
	 * @return string
	 */
	public function next_step() {
		$left = array_diff( array_keys( $this->steps() ), $this->state()['done'] );

		return $left ? (string) reset( $left ) : '';
	}

	/**
	 * Address of the setup, or of a step.
	 *
	 * @param string $step Id of a step, done, or '' for where somebody was.
	 * @return string Not escaped.
	 */
	public function url( $step = '' ) {
		return '' === $step ? $this->args['url'] : add_query_arg( 'step', $step, $this->args['url'] );
	}

	/**
	 * Address that does something and comes back: later (no, thanks), reset,
	 * offer, or the name of one of your actions.
	 *
	 * @param string $name What to do.
	 * @param string $back Where to go after it. Default the setup.
	 * @return string Not escaped.
	 */
	public function action_url( $name, $back = '' ) {
		return add_query_arg(
			array_filter(
				array(
					'action'   => $this->id . '_setup',
					'twpa_do'  => $name,
					'back'     => rawurlencode( $back ),
					'_wpnonce' => wp_create_nonce( $this->id . '_setup' ),
				)
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Prints a button that runs one of the actions, inside a step.
	 *
	 * @param string               $name  Name of the action.
	 * @param string               $label Text.
	 * @param array<string, mixed> $args  Arguments of UI::button().
	 */
	public function do_button( $name, $label, $args = array() ) {
		$args['type']       = 'submit';
		$args['attributes'] = array_merge(
			array(
				'name'  => 'twpa_do',
				'value' => $name,
			),
			isset( $args['attributes'] ) ? $args['attributes'] : array()
		);
		UI::button( $label, $args );
	}

	/**
	 * Whether somebody can go on from a step.
	 *
	 * @param string               $id   Id.
	 * @param array<string, mixed> $step Step.
	 * @return bool
	 */
	private function is_ready( $id, $step ) {
		if ( isset( $step['tick'] ) ) {
			return (bool) $this->answer( '_ticked_' . $id );
		}

		return ! isset( $step['ready'] ) || call_user_func( $step['ready'], $this );
	}

	/**
	 * What has to be there first; empty when nothing stands in the way.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function missing() {
		$items = call_user_func( $this->args['requirements'], $this );

		return in_array( 'bad', array_column( $items, 'tone' ), true ) ? $items : array();
	}

	/**
	 * The words that are not in a step, with yours over the English ones.
	 *
	 * @param string $key Word.
	 * @return string
	 */
	private function word( $key ) {
		$words = array_merge(
			array(
				'steps'         => 'Steps of the setup',
				/* %1$d: number of the step, %2$d: number of steps, %3$s: name of the step. */
				'step'          => 'Step %1$d of %2$d: %3$s',
				'finished'      => 'Setup is finished',
				'kept'          => 'Your answers are kept',
				'leave'         => 'Leave setup',
				'next'          => 'Continue',
				'back'          => 'Back',
				'wrong'         => 'Look at the marked fields. The rest is kept.',
				'not_now'       => 'Not now',
				'go_on'         => 'Go on with setup',
				'not_finished'  => 'Setup is not finished',
				/* %s: name of a step. */
				'next_is'       => 'Next: %s',
				'choose'        => 'Choose one.',
				'empty'         => 'This can’t be empty.',
				/* %1$d: lowest number, %2$d: highest number. */
				'number'        => 'Enter a whole number from %1$d to %2$d.',
				'email'         => 'Enter a full email address, such as name@example.com.',
				'url'           => 'Enter a full address that starts with https://.',
				'offline'       => 'The site did not answer. Nothing is lost: load this page again to go on.',
				'not_allowed'   => 'You are not allowed to do this.',
				'open_too_long' => 'This page was open too long. Load it again.',
			),
			$this->args['words']
		);

		return $words[ $key ];
	}

	/* Doing ------------------------------------------------------------------ */

	/**
	 * Name of the transient with what was wrong, for this person.
	 *
	 * @return string
	 */
	private function last_name() {
		return $this->id . '_setup_' . get_current_user_id();
	}

	/**
	 * Handles a form or a link of the setup.
	 */
	public function handle() {
		if ( ! current_user_can( $this->args['capability'] ) ) {
			wp_die( esc_html( $this->word( 'not_allowed' ) ), 403 );
		}
		check_admin_referer( $this->id . '_setup' );

		$do   = isset( $_REQUEST['twpa_do'] ) && is_string( $_REQUEST['twpa_do'] ) ? sanitize_key( $_REQUEST['twpa_do'] ) : 'next';
		$id   = isset( $_REQUEST['twpa_step'] ) && is_string( $_REQUEST['twpa_step'] ) ? sanitize_key( $_REQUEST['twpa_step'] ) : '';
		$back = isset( $_REQUEST['back'] ) && is_string( $_REQUEST['back'] ) ? esc_url_raw( wp_unslash( $_REQUEST['back'] ) ) : '';
		$raw  = isset( $_POST['twpa'] ) ? (array) wp_unslash( $_POST['twpa'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- check() cleans each value.

		wp_safe_redirect( $this->run( $do, $id, $raw, '' !== $back ? $back : $this->url( $id ) ) );
		exit;
	}

	/**
	 * Does what was asked.
	 *
	 * @param string               $what What.
	 * @param string               $id   Step it was asked on.
	 * @param array<string, mixed> $raw  What was sent, not checked.
	 * @param string               $back Address of the page it came from.
	 * @return string Address to go to.
	 */
	private function run( $what, $id, $raw, $back ) {
		$steps = $this->steps();

		switch ( $what ) {
			case 'later':
				$this->keep( array( 'status' => 'dismissed' ) );
				return $back;
			case 'reset':
				$this->reset();
				return $back;
			case 'offer':
				$this->offer_again();
				return $back;
		}

		if ( isset( $this->args['actions'][ $what ] ) ) {
			$result = call_user_func( $this->args['actions'][ $what ], $this, $raw );
			// What was chosen but not saved yet is shown again too. A link sends nothing to remember.
			if ( is_wp_error( $result ) || ( isset( $steps[ $id ] ) && $raw ) ) {
				$this->remember( $id, is_wp_error( $result ) ? $result : new WP_Error(), $raw );
			}
			return $back;
		}

		if ( ! isset( $steps[ $id ] ) || $this->missing() ) {
			return $this->url();
		}
		$step = $steps[ $id ];

		if ( 'tick' === $what && isset( $step['tick'] ) ) {
			$end = time() + 10;
			do {
				$ready = $this->tick( $id, $step );
			} while ( ! $ready && empty( $step['every'] ) && time() < $end );
			return $this->url( $id );
		}

		if ( 'skip' === $what && isset( $step['skip'] ) ) {
			return empty( $step['skip_leaves'] ) ? $this->go_on( $id ) : $this->args['leave'];
		}

		if ( ! $this->is_ready( $id, $step ) ) {
			return $this->url( $id );
		}

		$answers = $this->check( $step, $raw );
		if ( ! is_wp_error( $answers ) && isset( $step['save'] ) ) {
			$answers = call_user_func( $step['save'], $answers, $this, $raw );
		}
		if ( is_wp_error( $answers ) ) {
			$this->remember( $id, $answers, $raw );
			return $this->url( $id );
		}

		delete_transient( $this->last_name() );
		$this->set_answers( $answers );
		if ( isset( $step['stay'] ) && call_user_func( $step['stay'], $this ) ) {
			$this->keep( array( 'status' => 'started' ) );
			return $this->url( $id );
		}

		return $this->go_on( $id );
	}

	/**
	 * Marks a step as done.
	 *
	 * @param string $id Step.
	 * @return string Address of what comes after it.
	 */
	private function go_on( $id ) {
		$this->keep(
			array(
				'status' => 'finished' === $this->status() ? 'finished' : 'started',
				'done'   => array_values( array_unique( array_merge( $this->state()['done'], array( $id ) ) ) ),
			)
		);

		$ids = array_keys( $this->steps() );
		$at  = (int) array_search( $id, $ids, true );
		if ( isset( $ids[ $at + 1 ] ) ) {
			return $this->url( $ids[ $at + 1 ] );
		}
		// Somebody can come here with an earlier step left open.
		if ( '' !== $this->next_step() ) {
			return $this->url( $this->next_step() );
		}
		if ( $this->args['finish'] ) {
			call_user_func( $this->args['finish'], $this );
		}
		$this->keep( array( 'status' => 'finished' ) );

		return $this->url( 'done' );
	}

	/**
	 * Remembers what was wrong for the page that is shown next.
	 *
	 * @param string               $id    Step.
	 * @param WP_Error             $error Errors; codes are ids of fields.
	 * @param array<string, mixed> $raw   What was sent.
	 */
	private function remember( $id, $error, $raw ) {
		$steps  = $this->steps();
		$errors = array();
		foreach ( $error->get_error_codes() as $code ) {
			$errors[ $code ] = $error->get_error_message( $code );
		}
		$input = array();
		foreach ( isset( $steps[ $id ] ) ? $this->fields( $steps[ $id ] ) : array() as $key => $field ) {
			// A key is never written down, also not for a minute.
			if ( 'password' !== $field['type'] ) {
				$input[ $key ] = $this->clean( $field, isset( $raw[ $key ] ) ? $raw[ $key ] : null );
			}
		}
		set_transient( $this->last_name(), compact( 'id', 'errors', 'input' ), 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * Every field of a step, with those that are opened by another.
	 *
	 * @param array<string, mixed> $step Step.
	 * @return array<string, array<string, mixed>>
	 */
	private function fields( $step ) {
		$all = array();
		$add = function ( $fields, $opener = '', $on = null ) use ( &$add, &$all ) {
			foreach ( $fields as $id => $field ) {
				$all[ $id ] = array_merge(
					array(
						'type'    => 'text',
						'label'   => '',
						'default' => '',
						'options' => array(),
					),
					$field,
					array(
						'_opener' => $opener,
						'_on'     => $on,
					)
				);
				$add( isset( $field['children'] ) ? $field['children'] : array(), $id, isset( $field['children_on'] ) ? $field['children_on'] : null );
			}
		};
		foreach ( isset( $step['panels'] ) ? $step['panels'] : array() as $panel ) {
			$add( isset( $panel['fields'] ) ? $panel['fields'] : array() );
		}

		return $all;
	}

	/**
	 * Cleans one value, without judging it.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $value What was sent, null for nothing.
	 * @return mixed
	 */
	private function clean( $field, $value ) {
		switch ( $field['type'] ) {
			case 'switch':
			case 'checkbox':
				return ! empty( $value );
			case 'checkboxes':
				return array_values( array_intersect( array_map( 'strval', array_keys( $field['options'] ) ), array_map( 'strval', array_filter( (array) $value, 'is_scalar' ) ) ) );
			case 'textarea':
				return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
		}

		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	/**
	 * Checks what a step sends.
	 *
	 * @param array<string, mixed> $step Step.
	 * @param array<string, mixed> $raw  What was sent.
	 * @return array<string, mixed>|WP_Error
	 */
	private function check( $step, $raw ) {
		$values = array();
		$error  = new WP_Error();
		$fields = $this->fields( $step );

		foreach ( $fields as $id => $field ) {
			$value = $this->clean( $field, isset( $raw[ $id ] ) ? $raw[ $id ] : null );
			// What is out of sight can't be wrong.
			$opener = $field['_opener'];
			$shown  = '' === $opener || ( isset( $values[ $opener ] ) && ( null === $field['_on'] ? (bool) $values[ $opener ] : in_array( $values[ $opener ], explode( ',', $field['_on'] ), true ) ) );
			if ( ! $shown ) {
				$values[ $id ] = null;
				continue;
			}

			if ( in_array( $field['type'], array( 'select', 'radio', 'cards', 'segmented' ), true ) && ! isset( $field['options'][ $value ] ) ) {
				$error->add( $id, $this->word( 'choose' ) );
			} elseif ( 'number' === $field['type'] && isset( $field['limits'] ) ) {
				list( $min, $max ) = $field['limits'];
				if ( ! ctype_digit( $value ) || (int) $value < $min || (int) $value > $max ) {
					$error->add( $id, sprintf( $this->word( 'number' ), $min, $max ) );
				}
				$value = (int) $value;
			} elseif ( ! empty( $field['required'] ) && '' === $value ) {
				$error->add( $id, $this->word( 'empty' ) );
			} elseif ( 'email' === $field['type'] && '' !== $value && ! is_email( $value ) ) {
				$error->add( $id, $this->word( 'email' ) );
			} elseif ( 'url' === $field['type'] && '' !== $value ) {
				if ( ! preg_match( '#^https?://[^\s/]+#i', $value ) ) {
					$error->add( $id, $this->word( 'url' ) );
				}
				$value = esc_url_raw( $value );
			}
			$values[ $id ] = $value;
		}

		return $error->has_errors() ? $error : $values;
	}

	/**
	 * Does a part of the work of a step.
	 *
	 * @param string               $id   Id.
	 * @param array<string, mixed> $step Step.
	 * @return bool Whether it is done.
	 */
	private function tick( $id, $step ) {
		if ( ! $this->answer( '_ticked_' . $id ) && ( ! isset( $step['running'] ) || call_user_func( $step['running'], $this ) ) ) {
			if ( 'finished' !== $this->status() ) {
				$this->keep( array( 'status' => 'started' ) );
			}
			if ( call_user_func( $step['tick'], $this ) ) {
				$this->set_answers( array( '_ticked_' . $id => true ) );
			}
		}

		return (bool) $this->answer( '_ticked_' . $id );
	}

	/**
	 * Does a part of the work, asked by the script.
	 */
	public function handle_tick() {
		if ( ! check_ajax_referer( $this->id . '_setup', 'nonce', false ) ) {
			wp_send_json_error( $this->word( 'open_too_long' ) );
		}
		$steps = $this->steps();
		$id    = isset( $_POST['step'] ) && is_string( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : '';
		if ( ! current_user_can( $this->args['capability'] ) || ! isset( $steps[ $id ]['tick'], $steps[ $id ]['live'] ) || $this->missing() ) {
			wp_send_json_error( $this->word( 'not_allowed' ) );
		}

		$ready = $this->tick( $id, $steps[ $id ] );
		ob_start();
		call_user_func( $steps[ $id ]['live'], $this );
		wp_send_json_success(
			array(
				'ready' => $ready,
				'html'  => ob_get_clean(),
			)
		);
	}

	/* Showing ---------------------------------------------------------------- */

	/**
	 * Prints the offer on the Plugins screen. It is a notice of WordPress, so
	 * it needs no stylesheet there.
	 */
	public function notice() {
		$screen = get_current_screen();
		if ( ! $this->args['notice'] || ! $screen || 'plugins' !== $screen->id || 'offered' !== $this->status() || ! current_user_can( $this->args['capability'] ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong><br />%2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a class="button" href="%5$s">%6$s</a></p></div>',
			esc_html( $this->args['notice']['title'] ),
			esc_html( $this->args['notice']['text'] ),
			esc_url( $this->url() ),
			esc_html( $this->args['notice']['button'] ),
			esc_url( $this->action_url( 'later', admin_url( 'plugins.php' ) ) ),
			esc_html( $this->word( 'not_now' ) )
		);
	}

	/**
	 * Prints a panel for your own screen while the setup is offered or was
	 * left halfway. Otherwise nothing.
	 *
	 * @param string $text What does not work yet.
	 * @param string $back Address of the screen, for "Not now".
	 */
	public function panel( $text, $back = '' ) {
		if ( ! in_array( $this->status(), array( 'offered', 'started' ), true ) ) {
			return;
		}
		$steps = $this->steps();
		$next  = $this->next_step();
		$begun = 'started' === $this->status();

		UI::panel_start( $begun || ! $this->args['notice'] ? $this->word( 'not_finished' ) : $this->args['notice']['title'] );
		echo '<div class="twpa-panel__body"><p>' . UI::text( $text ) . ( $begun && '' !== $next ? ' ' . esc_html( sprintf( $this->word( 'next_is' ), $steps[ $next ]['label'] ) ) : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		if ( count( $steps ) > 1 ) {
			UI::steps( $steps, $next, $this->state()['done'] );
		}
		echo '<div class="twpa-row">';
		UI::button(
			$begun || ! $this->args['notice'] ? $this->word( 'go_on' ) : $this->args['notice']['button'],
			array(
				'variant' => 'primary',
				'url'     => $this->url(),
			)
		);
		UI::button(
			$this->word( 'not_now' ),
			array(
				'variant' => 'tertiary',
				'url'     => $this->action_url( 'later', '' !== $back ? $back : $this->args['leave'] ),
			)
		);
		echo '</div></div>';
		UI::panel_end();
	}

	/**
	 * Prints the page. Load the files with UI::enqueue() as on your other screens.
	 */
	public function render() {
		if ( ! current_user_can( $this->args['capability'] ) ) {
			return;
		}

		$steps = $this->steps();
		$ids   = array_keys( $steps );
		$ask   = isset( $_GET['step'] ) && is_string( $_GET['step'] ) ? sanitize_key( $_GET['step'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the step.
		$ended = 'finished' === $this->status();
		$next  = $this->next_step();
		$until = $ended || '' === $next ? count( $ids ) - 1 : (int) array_search( $next, $ids, true );
		$at    = array_search( $ask, $ids, true );
		// Nobody can skip ahead with the address.
		$at      = false === $at || $at > $until ? $until : $at;
		$done    = $ended && ( 'done' === $ask || '' === $ask );
		$missing = $done ? array() : $this->missing();

		UI::page_start(
			array(
				'title' => $this->args['title'],
				'meta'  => $done || $missing || count( $ids ) < 2 ? '' : $this->word( 'kept' ),
				'links' => $done ? array() : array( $this->word( 'leave' ) => $this->args['leave'] ),
			)
		);
		echo '<div class="twpa-layout">';
		if ( count( $ids ) > 1 && ! $missing ) {
			$this->step_menu( $steps, $done ? '' : $ids[ $at ] );
		}
		echo '<div class="twpa-content">';
		if ( $missing ) {
			$this->render_missing( $missing );
		} elseif ( $done ) {
			$this->form_start( 'done' );
			echo '<div class="twpa-body twpa-body--narrow"><hr class="wp-header-end" />';
			$this->last_notice( 'done' );
			call_user_func( $this->args['done'], $this );
			echo '</div></form>';
		} else {
			$this->render_step( $ids, $at, $steps[ $ids[ $at ] ] );
		}
		echo '</div></div>';
		UI::page_end();
	}

	/**
	 * Prints the steps where the feature menu is later.
	 *
	 * @param array<string, array<string, mixed>> $steps   Steps.
	 * @param string                              $current Step shown, '' at the end.
	 */
	private function step_menu( $steps, $current ) {
		$ids = array_keys( $steps );
		$at  = '' === $current ? count( $ids ) : (int) array_search( $current, $ids, true ) + 1;
		foreach ( $steps as $id => $step ) {
			if ( in_array( $id, $this->state()['done'], true ) && '' !== $current ) {
				$steps[ $id ]['url'] = $this->url( $id );
			}
		}

		echo '<nav class="twpa-stepmenu" aria-label="' . esc_attr( $this->word( 'steps' ) ) . '">';
		UI::steps( $steps, $current, $this->state()['done'], true );
		$text = '' === $current ? $this->word( 'finished' ) : sprintf( $this->word( 'step' ), $at, count( $ids ), $steps[ $current ]['label'] );
		printf(
			'<div class="twpa-stepmenu__phone"><strong>%1$s</strong><progress class="twpa-progress__bar" value="%2$d" max="%3$d" aria-label="%4$s"></progress></div>',
			esc_html( $text ),
			(int) $at,
			count( $ids ),
			esc_attr( $this->word( 'steps' ) )
		);
		echo '</nav>';
	}

	/**
	 * Starts the form of a screen.
	 *
	 * @param string $id Step.
	 */
	private function form_start( $id ) {
		echo '<form method="post" class="twpa-setup" novalidate action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		printf( '<input type="hidden" name="action" value="%1$s_setup" /><input type="hidden" name="twpa_step" value="%2$s" />', esc_attr( $this->id ), esc_attr( $id ) );
		wp_nonce_field( $this->id . '_setup' );
	}

	/**
	 * What was wrong with a step the last time.
	 *
	 * @param string $id Step.
	 * @return array<string, mixed> errors and input.
	 */
	private function last( $id ) {
		if ( null === $this->last ) {
			$this->last = (array) get_transient( $this->last_name() );
			delete_transient( $this->last_name() );
		}

		return isset( $this->last['id'] ) && $id === $this->last['id'] ? $this->last : array(
			'errors' => array(),
			'input'  => array(),
		);
	}

	/**
	 * Says that something is wrong. An error that belongs to no field is
	 * printed here itself.
	 *
	 * @param string                              $id     Step.
	 * @param array<string, array<string, mixed>> $fields Fields of the step.
	 */
	private function last_notice( $id, $fields = array() ) {
		$errors = $this->last( $id )['errors'];
		foreach ( array_diff_key( $errors, $fields ) as $text ) {
			UI::notice( $text, 'bad', array( 'attributes' => array( 'role' => 'alert' ) ) );
		}
		if ( count( array_intersect_key( $errors, $fields ) ) > 1 ) {
			UI::notice( $this->word( 'wrong' ), 'bad', array( 'attributes' => array( 'role' => 'alert' ) ) );
		}
	}

	/**
	 * Prints what has to be fixed before setup can start.
	 *
	 * @param array<int, array<string, mixed>> $items From the argument requirements.
	 */
	private function render_missing( $items ) {
		$this->form_start( '' );
		echo '<div class="twpa-body twpa-body--narrow"><hr class="wp-header-end" />';
		UI::title( $this->args['requirements_title'][0], array( 'text' => $this->args['requirements_title'][1] ) );
		$this->last_notice( '' );
		UI::panel_start();
		foreach ( $items as $item ) {
			if ( isset( $item['do'] ) ) {
				ob_start();
				$this->do_button(
					$item['do'],
					$item['label'],
					array(
						'variant' => 'bad' === $item['tone'] ? 'primary' : 'secondary',
						'small'   => true,
					)
				);
				$item['end'] = ob_get_clean();
			}
			UI::item( $item );
		}
		UI::panel_end();
		echo '</div></form>';
	}

	/**
	 * Prints a step.
	 *
	 * @param array<int, string>   $ids  Ids of the steps.
	 * @param int                  $at   Which one.
	 * @param array<string, mixed> $step Step.
	 */
	private function render_step( $ids, $at, $step ) {
		$id    = $ids[ $at ];
		$ready = $this->is_ready( $id, $step );
		$next  = isset( $step['next'] ) ? $step['next'] : $this->word( 'next' );

		$this->form_start( $id );
		if ( $ready ) {
			// The first button of a form is what Enter presses, so that must be this one.
			echo '<button type="submit" name="twpa_do" value="next" class="twpa-hidden-text" tabindex="-1" aria-hidden="true">' . esc_html( $next ) . '</button>';
		}
		echo '<div class="twpa-body' . ( empty( $step['wide'] ) ? ' twpa-body--narrow' : '' ) . '"><hr class="wp-header-end" />';
		UI::title( isset( $step['title'] ) ? $step['title'] : $step['label'], array( 'text' => isset( $step['text'] ) ? $step['text'] : '' ) );
		$this->last_notice( $id, $this->fields( $step ) );
		if ( isset( $step['before'] ) ) {
			call_user_func( $step['before'], $this );
		}
		if ( isset( $step['live'] ) ) {
			$this->render_live( $id, $step, $ready );
		}
		foreach ( isset( $step['panels'] ) ? $step['panels'] : array() as $panel ) {
			$this->render_panel( $id, $panel );
		}
		if ( isset( $step['after'] ) ) {
			call_user_func( $step['after'], $this );
		}
		echo '</div><div class="twpa-savebar">';
		UI::button(
			$next,
			array(
				'variant'    => 'primary',
				'type'       => 'submit',
				'disabled'   => ! $ready,
				'attributes' => array(
					'name'           => 'twpa_do',
					'value'          => 'next',
					'data-twpa-next' => true,
				),
			)
		);
		if ( $at > 0 ) {
			UI::button(
				$this->word( 'back' ),
				array(
					'variant' => 'tertiary',
					'url'     => $this->url( $ids[ $at - 1 ] ),
				)
			);
		}
		// A test that worked can't be skipped any more.
		if ( isset( $step['skip'] ) && ! ( $ready && ( isset( $step['tick'] ) || isset( $step['ready'] ) ) ) ) {
			$this->do_button(
				'skip',
				$step['skip'],
				array(
					'variant'    => 'tertiary',
					'attributes' => array( 'class' => 'twpa-savebar__end' ),
				)
			);
		}
		echo '</div></form>';
	}

	/**
	 * Prints the part of a step that changes while it works.
	 *
	 * @param string               $id    Step.
	 * @param array<string, mixed> $step  Step.
	 * @param bool                 $ready Whether it is done.
	 */
	private function render_live( $id, $step, $ready ) {
		$runs       = ! $ready && isset( $step['tick'] ) && ( ! isset( $step['running'] ) || call_user_func( $step['running'], $this ) );
		$attributes = array( 'class' => 'twpa-stack' );
		if ( $runs ) {
			$attributes = array(
				'class'          => 'twpa-stack',
				'data-twpa-live' => admin_url( 'admin-ajax.php' ),
				'data-action'    => $this->id . '_setup',
				'data-nonce'     => wp_create_nonce( $this->id . '_setup' ),
				'data-step'      => $id,
				'data-every'     => isset( $step['every'] ) ? $step['every'] : 0,
				'data-offline'   => $this->word( 'offline' ),
				'data-ready'     => isset( $step['ticked'] ) ? $step['ticked'] : null,
			);
		}
		echo '<div' . UI::attributes( $attributes ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
		call_user_func( $step['live'], $this );
		echo '</div>';
		if ( ! $runs ) {
			return;
		}
		if ( isset( $step['pause'] ) ) {
			echo '<div class="twpa-row twpa-needs-js" data-twpa-live-tools>';
			UI::button(
				$step['pause'][0],
				array(
					'attributes' => array(
						'data-twpa-pause' => $step['pause'][1],
					),
				)
			);
			echo '</div>';
		}
		if ( isset( $step['tick_label'] ) ) {
			echo '<noscript>';
			$this->do_button( 'tick', $step['tick_label'] );
			echo '</noscript>';
		}
	}

	/**
	 * Prints a panel with fields.
	 *
	 * @param string               $id    Step.
	 * @param array<string, mixed> $panel title, text, meta, fields.
	 */
	private function render_panel( $id, $panel ) {
		UI::panel_start( isset( $panel['title'] ) ? $panel['title'] : '', array( 'meta' => isset( $panel['meta'] ) ? $panel['meta'] : '' ) );
		if ( isset( $panel['text'] ) ) {
			echo '<div class="twpa-panel__body"><p>' . UI::text( $panel['text'] ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		}
		if ( isset( $panel['before'] ) ) {
			call_user_func( $panel['before'], $this );
		}
		foreach ( isset( $panel['fields'] ) ? $panel['fields'] : array() as $key => $field ) {
			$this->render_field( $id, $key, $field );
		}
		if ( isset( $panel['after'] ) ) {
			call_user_func( $panel['after'], $this );
		}
		UI::panel_end();
	}

	/**
	 * Prints a field, and what it opens.
	 *
	 * @param string               $id    Step.
	 * @param string               $key   Id of the field.
	 * @param array<string, mixed> $field Field.
	 */
	private function render_field( $id, $key, $field ) {
		$last  = $this->last( $id );
		$value = array_key_exists( $key, $last['input'] ) ? $last['input'][ $key ] : $this->answer( $key, isset( $field['default'] ) ? $field['default'] : '' );
		$type  = isset( $field['type'] ) ? $field['type'] : 'text';
		if ( 'select' === $type && ! isset( $field['options'][ $value ] ) ) {
			$value = isset( $field['default'] ) ? $field['default'] : key( $field['options'] );
		}
		$args = array_merge(
			$field,
			array(
				'id'    => 'twpa-' . str_replace( '_', '-', $key ),
				'name'  => 'twpa[' . $key . ']',
				'value' => 'password' === $type ? '' : $value,
				'error' => isset( $last['errors'][ $key ] ) ? $last['errors'][ $key ] : '',
			)
		);
		if ( empty( $field['children'] ) ) {
			UI::field( $args );
			return;
		}

		$on                 = isset( $field['children_on'] ) ? $field['children_on'] : null;
		$args['reveals']    = $args['id'] . '-more';
		$args['reveals_on'] = $on;
		UI::field( $args );
		UI::reveal_start( $args['reveals'], null === $on ? (bool) $value : in_array( $value, explode( ',', $on ), true ) );
		foreach ( $field['children'] as $child => $child_field ) {
			$this->render_field( $id, $child, $child_field );
		}
		UI::reveal_end();
	}
}
