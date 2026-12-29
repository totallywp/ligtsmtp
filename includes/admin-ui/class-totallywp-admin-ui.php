<?php
/**
 * The elements of TotallyWP Admin UI as PHP functions.
 *
 * Every function prints. Labels are escaped here, so pass plain text; an
 * argument that takes HTML says so and is cleaned with wp_kses(). Nothing here
 * has words of its own: pass your translated ones, with your own text domain.
 *
 * @package TotallyWP_Admin_UI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the elements and loads their stylesheet and script.
 */
final class TotallyWP_Admin_UI {

	const VERSION = '1.2.1';
	const HANDLE  = 'totallywp-admin-ui';

	/* Loading ------------------------------------------------------------ */

	/**
	 * Loads the stylesheet and the script. Call it in admin_enqueue_scripts,
	 * on your own screen only.
	 *
	 * @param array<string, mixed> $args {
	 *     Optional.
	 *
	 *     @type array $strings   Words the script shows, translated: clean, dirtyOne, dirtyMany (%d), copied,
	 *                            copyFailed, show, hide, cancel, confirm, confirmTitle, close, moved, count.
	 *     @type bool  $full_page Whether the page reaches the edges of the screen. Default true.
	 * }
	 */
	public static function enqueue( $args = array() ) {
		$args = array_merge(
			array(
				'strings'   => array(),
				'full_page' => true,
			),
			$args
		);

		$url = self::url();
		// wp-base-styles holds the color schemes from WordPress 7.0.
		$needs = wp_style_is( 'wp-base-styles', 'registered' ) ? array( 'wp-base-styles' ) : array();
		wp_enqueue_style( self::HANDLE, $url . '/assets/css/admin-ui.css', $needs, self::VERSION );
		wp_enqueue_script( self::HANDLE, $url . '/assets/js/admin-ui.js', array(), self::VERSION, true );

		if ( $args['strings'] ) {
			wp_add_inline_script( self::HANDLE, 'window.TWPAdminStrings = ' . wp_json_encode( $args['strings'] ) . ';', 'before' );
		}
		if ( $args['full_page'] ) {
			add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		}
	}

	/**
	 * Adds the class that removes the space around the page.
	 *
	 * @param string $classes Classes of the body.
	 * @return string
	 */
	public static function body_class( $classes ) {
		return $classes . ' twpa-admin-page ';
	}

	/**
	 * Address of this folder, in a plugin or in a theme.
	 *
	 * @return string
	 */
	public static function url() {
		$dir = wp_normalize_path( __DIR__ );

		foreach ( array(
			get_stylesheet_directory() => get_stylesheet_directory_uri(),
			get_template_directory()   => get_template_directory_uri(),
		) as $theme => $url ) {
			$theme = wp_normalize_path( $theme );
			if ( 0 === strpos( $dir, $theme . '/' ) ) {
				return $url . substr( $dir, strlen( $theme ) );
			}
		}

		return untrailingslashit( plugins_url( '', __FILE__ ) );
	}

	/**
	 * What a function prints, as a string:
	 * TotallyWP_Admin_UI::get( 'badge', 'Pro', 'pro' ).
	 *
	 * @param string $element Name of a function of this class.
	 * @param mixed  ...$args Its arguments.
	 * @return string
	 */
	public static function get( $element, ...$args ) {
		ob_start();
		call_user_func_array( array( __CLASS__, $element ), $args );

		return (string) ob_get_clean();
	}

	/* Building blocks ---------------------------------------------------- */

	/**
	 * Attributes as HTML: true prints the name only; null, false and '' for
	 * class print nothing.
	 *
	 * @param array<string, mixed> $attributes Name => value.
	 * @return string Escaped.
	 */
	public static function attributes( $attributes ) {
		$html = '';
		foreach ( $attributes as $name => $value ) {
			if ( null === $value || false === $value || ( 'class' === $name && '' === trim( (string) $value ) ) ) {
				continue;
			}
			$html .= ' ' . esc_attr( $name );
			if ( true !== $value ) {
				$value = 'class' === $name ? trim( (string) $value ) : (string) $value;
				$html .= '="' . ( in_array( $name, array( 'href', 'action' ), true ) ? esc_url( $value ) : esc_attr( $value ) ) . '"';
			}
		}

		return $html;
	}

	/**
	 * Cleans HTML in a text: links, emphasis, code and line breaks stay.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function text( $html ) {
		return wp_kses(
			(string) $html,
			array(
				'a'      => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
					'class'  => true,
				),
				'strong' => array(),
				'em'     => array(),
				'code'   => array(),
				'br'     => array(),
				'span'   => array(
					'class' => true,
					'id'    => true,
				),
			)
		);
	}

	/**
	 * Paths of the icons, on a grid of 18.
	 *
	 * @return array<string, string>
	 */
	public static function icons() {
		return array(
			'check'    => '<path d="M3.5 9.5l3.5 3.5L14.5 5.5"/>',
			'good'     => '<circle cx="9" cy="9" r="6.75"/><path d="M6 9.2l2.2 2.2L12.2 7"/>',
			'warn'     => '<path d="M9 2.5l7 12.5H2zM9 7.5v3.5M9 12.9v.1"/>',
			'bad'      => '<circle cx="9" cy="9" r="6.75"/><path d="M9 5.5v4.2M9 12.2v.1"/>',
			'info'     => '<circle cx="9" cy="9" r="6.75"/><path d="M9 8.3v4.2M9 5.7v.1"/>',
			'wait'     => '<circle cx="9" cy="9" r="6.75"/><path d="M9 5.2V9l2.4 1.5"/>',
			'close'    => '<path d="M4.5 4.5l9 9M13.5 4.5l-9 9"/>',
			'down'     => '<path d="M4.5 7L9 11.5 13.5 7"/>',
			'up'       => '<path d="M4.5 11L9 6.5 13.5 11"/>',
			'back'     => '<path d="M11 4.5L6.5 9l4.5 4.5"/>',
			'next'     => '<path d="M7 4.5L11.5 9 7 13.5"/>',
			'plus'     => '<path d="M9 3.5v11M3.5 9h11"/>',
			'search'   => '<circle cx="8" cy="8" r="4.75"/><path d="M11.5 11.5l3.5 3.5"/>',
			'settings' => '<path d="M3 5.5h6.5M13.5 5.5H15M3 12.5h1.5M8.5 12.5H15"/><circle cx="11.5" cy="5.5" r="1.9"/><circle cx="6.5" cy="12.5" r="1.9"/>',
			'trash'    => '<path d="M3 5h12M7 5V3h4v2M4.5 5l.7 10h7.6l.7-10M7.5 8v4.5M10.5 8v4.5"/>',
			'edit'     => '<path d="M3.5 14.5l.7-3.2 7.3-7.3 2.5 2.5-7.3 7.3zM10 5.5l2.5 2.5"/>',
			'copy'     => '<rect x="6.5" y="6.5" width="8.5" height="8.5" rx="1.5"/><path d="M11.5 6.5V4.5A1.5 1.5 0 0 0 10 3H4.5A1.5 1.5 0 0 0 3 4.5V10a1.5 1.5 0 0 0 1.5 1.5h2"/>',
			'external' => '<path d="M10.5 3H15v4.5M15 3L8.5 9.5M12.5 10.5V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6.5a1 1 0 0 1 1-1h3.5"/>',
			'download' => '<path d="M9 3v8.5M5.5 8L9 11.5 12.5 8M3.5 14.5h11"/>',
			'upload'   => '<path d="M9 11.5V3M5.5 6.5L9 3l3.5 3.5M3.5 14.5h11"/>',
			'refresh'  => '<path d="M14.5 7A6 6 0 0 0 4 5.5L3 7M3 3.5V7h3.5M3.5 11A6 6 0 0 0 14 12.5l1-1.5M15 14.5V11h-3.5"/>',
			'lock'     => '<rect x="4" y="8" width="10" height="7" rx="1.5"/><path d="M6 8V6a3 3 0 0 1 6 0v2"/>',
			'key'      => '<circle cx="6" cy="12" r="3"/><path d="M8.2 9.8L15 3M12 6l2 2"/>',
			'mail'     => '<rect x="2.5" y="4" width="13" height="10" rx="1.5"/><path d="M3 5.5l6 4.5 6-4.5"/>',
			'user'     => '<circle cx="9" cy="6" r="2.75"/><path d="M3.5 15c.6-3 2.7-4.5 5.5-4.5s4.9 1.5 5.5 4.5"/>',
			'more'     => '<path d="M4 9h.1M9 9h.1M14 9h.1" stroke-width="2.5"/>',
			'drag'     => '<path d="M6.5 4.5h.1M11.5 4.5h.1M6.5 9h.1M11.5 9h.1M6.5 13.5h.1M11.5 13.5h.1" stroke-width="2.2"/>',
			'help'     => '<circle cx="9" cy="9" r="6.75"/><path d="M7 7.3c0-1.2.9-2 2-2s2 .8 2 1.9c0 1.5-2 1.6-2 3M9 12.5v.1"/>',
		);
	}

	/**
	 * Prints an icon.
	 *
	 * @param string $name  Name from icons().
	 * @param string $label What it means, when nothing beside it says so.
	 */
	public static function icon( $name, $label = '' ) {
		$icons = self::icons();
		if ( ! isset( $icons[ $name ] ) ) {
			return;
		}
		printf(
			'<svg class="twpa-icon" viewBox="0 0 18 18" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"%1$s>%2$s</svg>',
			'' !== $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : ' aria-hidden="true" focusable="false"',
			$icons[ $name ] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup from icons().
		);
	}

	/**
	 * Prints a badge.
	 *
	 * @param string $label Text.
	 * @param string $tone  good, warn, bad, info, pro or ''.
	 */
	public static function badge( $label, $tone = '' ) {
		printf( '<span class="twpa-badge%1$s">%2$s</span>', '' !== $tone ? ' twpa-badge--' . esc_attr( $tone ) : '', esc_html( $label ) );
	}

	/**
	 * Prints a status: an icon and a word.
	 *
	 * @param string $label Text.
	 * @param string $tone  good, warn, bad or wait.
	 */
	public static function status( $label, $tone = 'good' ) {
		printf( '<span class="twpa-status twpa-status--%s">', esc_attr( $tone ) );
		self::icon( 'good' === $tone ? 'check' : $tone );
		echo esc_html( $label ) . '</span>';
	}

	/**
	 * Prints a button, or a link that looks like one.
	 *
	 * @param string               $label Text.
	 * @param array<string, mixed> $args {
	 *     Optional.
	 *
	 *     @type string $variant    primary, secondary, tertiary, danger or danger-solid. Default secondary.
	 *     @type string $type       button or submit. Default button.
	 *     @type string $url        Makes it a link.
	 *     @type string $icon       Name of an icon before the text.
	 *     @type bool   $icon_only  Shows the icon alone; the text is its name.
	 *     @type bool   $small      32px instead of 40px.
	 *     @type bool   $disabled   Default false.
	 *     @type array  $attributes More attributes, such as name or data-twpa-confirm.
	 * }
	 */
	public static function button( $label, $args = array() ) {
		$args = array_merge(
			array(
				'variant'    => 'secondary',
				'type'       => 'button',
				'url'        => '',
				'icon'       => '',
				'icon_only'  => false,
				'small'      => false,
				'disabled'   => false,
				'attributes' => array(),
			),
			$args
		);

		$link       = '' !== $args['url'];
		$class      = 'twpa-button' . ( 'tertiary' !== $args['variant'] ? ' twpa-button--' . $args['variant'] : '' ) . ( $args['small'] ? ' twpa-button--small' : '' ) . ( $args['icon_only'] ? ' twpa-button--icon' : '' );
		$attributes = array_merge(
			$link ? array( 'href' => $args['url'] ) : array(
				'type'     => $args['type'],
				'disabled' => (bool) $args['disabled'],
			),
			$args['icon_only'] ? array( 'aria-label' => $label ) : array(),
			$args['attributes']
		);

		$attributes['class'] = $class . ( isset( $args['attributes']['class'] ) ? ' ' . $args['attributes']['class'] : '' );

		echo '<' . ( $link ? 'a' : 'button' ) . self::attributes( $attributes ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
		if ( '' !== $args['icon'] ) {
			self::icon( $args['icon'] );
		}
		if ( ! $args['icon_only'] ) {
			echo esc_html( $label );
		}
		echo $link ? '</a>' : '</button>';
	}

	/**
	 * Prints a notice inside the page. It is not one of WordPress's own
	 * (.notice), so WordPress does not move it.
	 *
	 * @param string               $text Text; may have links, strong, em and code.
	 * @param string               $tone info, good, warn or bad.
	 * @param array<string, mixed> $args title (text), dismiss (label of the close button), id, attributes.
	 */
	public static function notice( $text, $tone = 'info', $args = array() ) {
		$args = array_merge(
			array(
				'title'      => '',
				'dismiss'    => '',
				'id'         => null,
				'attributes' => array(),
			),
			$args
		);

		echo '<div' . self::attributes( array_merge( array( 'class' => 'twpa-notice twpa-notice--' . $tone, 'id' => $args['id'] ), $args['attributes'] ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
		self::icon( $tone );
		echo '<div class="twpa-notice__text">';
		if ( '' !== $args['title'] ) {
			echo '<strong>' . esc_html( $args['title'] ) . '</strong>';
		}
		echo self::text( $text ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		if ( '' !== $args['dismiss'] ) {
			printf( '<button type="button" class="twpa-notice__close" data-twpa-dismiss aria-label="%s">', esc_attr( $args['dismiss'] ) );
			self::icon( 'close' );
			echo '</button>';
		}
		echo '</div>';
	}

	/* The page ------------------------------------------------------------ */

	/**
	 * Starts the page: the header with the plugin's name, links and tabs.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $title      Name of the plugin.
	 *     @type string $meta       Beside it, such as "Version 1.0.0".
	 *     @type string $text       A sentence under it.
	 *     @type array  $links      Label => address.
	 *     @type array  $tabs       Tabs that are pages: a list of label, url and current.
	 *     @type string $tabs_label Name of the tabs for screen readers.
	 *     @type bool   $compact    Less room around everything, and a field beside its label in place of
	 *                              under it. For pages with many settings. Default false.
	 * }
	 */
	public static function page_start( $args ) {
		$args = array_merge(
			array(
				'title'      => '',
				'meta'       => '',
				'text'       => '',
				'links'      => array(),
				'tabs'       => array(),
				'tabs_label' => '',
				'compact'    => false,
			),
			$args
		);
		?>
		<div class="twpa twpa-page<?php echo $args['compact'] ? ' twpa-compact' : ''; ?>">
			<header class="twpa-header<?php echo $args['tabs'] ? ' has-tabs' : ''; ?>">
				<div class="twpa-header__row">
					<h1><?php echo esc_html( $args['title'] ); ?></h1>
					<?php if ( '' !== $args['meta'] ) : ?>
						<span class="twpa-quiet"><?php echo esc_html( $args['meta'] ); ?></span>
					<?php endif; ?>
					<?php if ( $args['links'] ) : ?>
						<ul class="twpa-header__links">
							<?php foreach ( $args['links'] as $label => $url ) : ?>
								<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
				<?php if ( '' !== $args['text'] ) : ?>
					<p class="twpa-header__text"><?php echo esc_html( $args['text'] ); ?></p>
				<?php endif; ?>
				<?php self::tabs( $args['tabs'], $args['tabs_label'] ); ?>
			</header>
		<?php
	}

	/**
	 * Ends the page.
	 */
	public static function page_end() {
		echo '</div>';
	}

	/**
	 * Prints tabs that are links: each is a page of its own.
	 *
	 * @param array<int, array<string, mixed>> $tabs  Each: label, url, current.
	 * @param string                           $label Name for screen readers.
	 */
	public static function tabs( $tabs, $label = '' ) {
		if ( ! $tabs ) {
			return;
		}
		echo '<nav class="twpa-tabs"' . self::attributes( array( 'aria-label' => '' !== $label ? $label : null ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
		foreach ( $tabs as $tab ) {
			printf( '<a href="%1$s"%2$s>%3$s</a>', esc_url( $tab['url'] ), empty( $tab['current'] ) ? '' : ' aria-current="page"', esc_html( $tab['label'] ) );
		}
		echo '</nav>';
	}

	/**
	 * Starts the two columns: the feature menu and the content beside it.
	 * End with layout_end().
	 *
	 * @param array<string, mixed> $menu For menu(); empty for content alone.
	 */
	public static function layout_start( $menu = array() ) {
		echo '<div class="twpa-layout">';
		if ( $menu ) {
			self::menu( $menu );
		}
		echo '<div class="twpa-content">';
	}

	/**
	 * Ends the two columns.
	 */
	public static function layout_end() {
		echo '</div></div>';
	}

	/**
	 * Prints the feature menu.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $label  Name of the menu for screen readers.
	 *     @type string $button Text of the button on a phone; %s is the page shown.
	 *     @type string $search Placeholder of the search field, or '' for none.
	 *     @type string $none   Text when the search finds nothing.
	 *     @type array  $groups A list of groups: label ('' for none), end (true sets it apart at the
	 *                          bottom) and items. An item: label, url, current, badge, badge_tone,
	 *                          meta, keywords (also found by the search) and off (shown only by the search).
	 * }
	 */
	public static function menu( $args ) {
		$args    = array_merge(
			array(
				'label'  => '',
				'button' => '%s',
				'search' => '',
				'none'   => '',
				'groups' => array(),
			),
			$args
		);
		$id      = wp_unique_id( 'twpa-menu-' );
		$current = '';
		foreach ( $args['groups'] as $group ) {
			foreach ( $group['items'] as $item ) {
				$current = empty( $item['current'] ) ? $current : $item['label'];
			}
		}
		?>
		<nav class="twpa-menu" data-twpa-menu aria-label="<?php echo esc_attr( $args['label'] ); ?>">
			<button type="button" class="twpa-menu__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>">
				<span><?php echo wp_kses( sprintf( esc_html( $args['button'] ), '<strong>' . esc_html( $current ) . '</strong>' ), array( 'strong' => array() ) ); ?></span>
				<?php self::icon( 'down' ); ?>
			</button>
			<div class="twpa-menu__pane" id="<?php echo esc_attr( $id ); ?>">
				<?php if ( '' !== $args['search'] ) : ?>
					<div class="twpa-menu__search">
						<input type="search" class="twpa-input" data-twpa-menu-search placeholder="<?php echo esc_attr( $args['search'] ); ?>" aria-label="<?php echo esc_attr( $args['search'] ); ?>" autocomplete="off" />
					</div>
				<?php endif; ?>
				<?php foreach ( $args['groups'] as $i => $group ) : ?>
					<?php $named = isset( $group['label'] ) && '' !== $group['label']; ?>
					<div data-twpa-menu-group<?php echo empty( $group['end'] ) ? '' : ' class="twpa-menu__end"'; ?>>
						<?php if ( $named ) : ?>
							<p class="twpa-menu__group" id="<?php echo esc_attr( $id . '-' . $i ); ?>"><?php echo esc_html( $group['label'] ); ?></p>
						<?php endif; ?>
						<ul<?php echo $named ? ' aria-labelledby="' . esc_attr( $id . '-' . $i ) . '"' : ''; ?>>
							<?php foreach ( $group['items'] as $item ) : ?>
								<li<?php echo self::attributes( array( 'data-keywords' => isset( $item['keywords'] ) ? $item['keywords'] : null, 'data-twpa-off' => ! empty( $item['off'] ), 'hidden' => ! empty( $item['off'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes. ?>>
									<a href="<?php echo esc_url( $item['url'] ); ?>"<?php echo empty( $item['current'] ) ? '' : ' aria-current="page"'; ?>>
										<span><?php echo esc_html( $item['label'] ); ?></span>
										<?php if ( ! empty( $item['meta'] ) ) : ?>
											<span class="twpa-menu__meta"><?php echo esc_html( $item['meta'] ); ?></span>
										<?php endif; ?>
										<?php
										if ( ! empty( $item['badge'] ) ) {
											self::badge( $item['badge'], isset( $item['badge_tone'] ) ? $item['badge_tone'] : 'pro' );
										}
										?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
				<?php if ( '' !== $args['none'] ) : ?>
					<p class="twpa-menu__none" role="status" hidden><?php echo esc_html( $args['none'] ); ?></p>
				<?php endif; ?>
			</div>
		</nav>
		<?php
	}

	/**
	 * Starts the part with the padding. WordPress puts its notices at the top
	 * of it.
	 */
	public static function body_start() {
		echo '<div class="twpa-body"><hr class="wp-header-end" />';
	}

	/**
	 * Ends the part with the padding.
	 */
	public static function body_end() {
		echo '</div>';
	}

	/**
	 * Prints the title of what the menu or a tab shows.
	 *
	 * @param string               $title Text.
	 * @param array<string, mixed> $args  text (a sentence), badge, badge_tone, link (label => address).
	 */
	public static function title( $title, $args = array() ) {
		$args = array_merge(
			array(
				'text'       => '',
				'badge'      => '',
				'badge_tone' => 'pro',
				'link'       => array(),
			),
			$args
		);

		echo '<div class="twpa-title"><h2>' . esc_html( $title ) . '</h2>';
		if ( '' !== $args['badge'] ) {
			self::badge( $args['badge'], $args['badge_tone'] );
		}
		foreach ( $args['link'] as $label => $url ) {
			printf( '<a class="twpa-title__end" href="%1$s">%2$s</a>', esc_url( $url ), esc_html( $label ) );
		}
		if ( '' !== $args['text'] ) {
			echo '<p>' . self::text( $args['text'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		}
		echo '</div>';
	}

	/**
	 * Starts a form that shows what is not saved yet. Print your nonce or
	 * settings_fields() right after it, and savebar() at the end.
	 *
	 * @param array<string, mixed> $attributes Attributes. Default a post to options.php.
	 */
	public static function form_start( $attributes = array() ) {
		$attributes = array_merge(
			array(
				'action'         => 'options.php',
				'method'         => 'post',
				'class'          => '',
				'data-twpa-form' => true,
			),
			$attributes
		);

		echo '<form' . self::attributes( $attributes ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
	}

	/**
	 * Ends the form.
	 */
	public static function form_end() {
		echo '</form>';
	}

	/**
	 * Prints the bar with the save button.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $save    Text of the button.
	 *     @type string $discard Text of the button that puts everything back, or '' for none.
	 *     @type string $status  Text while everything is saved.
	 *     @type string $one     Text for one change, when it is not "1 unsaved change".
	 *     @type string $many    The same for more, with %d.
	 * }
	 */
	public static function savebar( $args ) {
		$args = array_merge(
			array(
				'save'    => '',
				'discard' => '',
				'status'  => '',
				'one'     => null,
				'many'    => null,
			),
			$args
		);

		echo '<div class="twpa-savebar">';
		self::button(
			$args['save'],
			array(
				'variant' => 'primary',
				'type'    => 'submit',
			)
		);
		if ( '' !== $args['discard'] ) {
			self::button(
				$args['discard'],
				array(
					'variant'    => 'tertiary',
					'attributes' => array(
						'data-twpa-discard' => true,
						'hidden'            => true,
					),
				)
			);
		}
		echo '<span' . self::attributes( array( 'class' => 'twpa-savebar__status', 'role' => 'status', 'data-twpa-status' => true, 'data-one' => $args['one'], 'data-many' => $args['many'] ) ) . '>' . esc_html( $args['status'] ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
	}

	/* Sections, panels ----------------------------------------------------- */

	/**
	 * Starts a section: its name and a sentence above its panels.
	 *
	 * @param string $title Text.
	 * @param string $text  A sentence, may have links.
	 * @param string $id    Id, for a link to it.
	 */
	public static function section_start( $title, $text = '', $id = '' ) {
		$name = '' !== $id ? $id . '-title' : wp_unique_id( 'twpa-section-' );
		echo '<section' . self::attributes( array( 'class' => 'twpa-section', 'id' => '' !== $id ? $id : null, 'aria-labelledby' => $name ) ) . '><div class="twpa-section__intro">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
		echo '<h3 id="' . esc_attr( $name ) . '">' . esc_html( $title ) . '</h3>';
		if ( '' !== $text ) {
			echo '<p>' . self::text( $text ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		}
		echo '</div><div class="twpa-section__main">';
	}

	/**
	 * Ends a section.
	 */
	public static function section_end() {
		echo '</div></section>';
	}

	/**
	 * Starts a panel.
	 *
	 * @param string               $title Text of its heading, or ''.
	 * @param array<string, mixed> $args  meta (text at the end of the heading), count (true: "3 of 8 on",
	 *                                    kept up to date), narrow, danger, id.
	 */
	public static function panel_start( $title = '', $args = array() ) {
		$args = array_merge(
			array(
				'meta'   => '',
				'count'  => false,
				'narrow' => false,
				'danger' => false,
				'id'     => null,
			),
			$args
		);

		echo '<div' . self::attributes( array( 'class' => 'twpa-panel' . ( $args['narrow'] ? ' twpa-panel--narrow' : '' ) . ( $args['danger'] ? ' twpa-panel--danger' : '' ), 'id' => $args['id'] ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
		if ( '' !== $title ) {
			echo '<div class="twpa-panel__head"><h3>' . esc_html( $title ) . '</h3>';
			if ( $args['count'] || '' !== $args['meta'] ) {
				echo '<span class="twpa-quiet"' . ( $args['count'] ? ' data-twpa-count' : '' ) . '>' . esc_html( $args['meta'] ) . '</span>';
			}
			echo '</div>';
		}
	}

	/**
	 * Ends a panel.
	 */
	public static function panel_end() {
		echo '</div>';
	}

	/**
	 * Starts what a switch or a choice opens (field()'s `reveals`).
	 *
	 * @param string $id   The id given to `reveals`.
	 * @param bool   $open Whether it starts open.
	 */
	public static function reveal_start( $id, $open ) {
		printf( '<div class="twpa-reveal" id="%1$s"%2$s>', esc_attr( $id ), $open ? '' : ' data-closed' );
	}

	/**
	 * Ends it.
	 */
	public static function reveal_end() {
		echo '</div>';
	}

	/**
	 * Starts a line with a switch whose settings open under it, for a page with
	 * several of the same: services, emails, integrations. Print the settings
	 * after it and end with fold_end().
	 *
	 * The settings are out of sight while the switch is off. While it is on,
	 * the button in the line opens and closes them. They open by themselves
	 * when it is switched on and when a field in them has an error, and what
	 * was open stays open when the form is sent.
	 *
	 * @param array<string, mixed> $field The switch; see field().
	 * @param array<string, mixed> $args {
	 *     @type string $id         Id of the settings. Default made from the id or the name of the switch.
	 *     @type string $button     Text of the button that opens them, such as "Settings".
	 *     @type string $name       Name of that button and of the settings for screen readers. Begin it with
	 *                              the text of the button: "Settings of Mailchimp".
	 *     @type string $status     How it goes, in a word or two. Shown while the switch is on.
	 *     @type string $tone       good, warn, bad or wait. Default good.
	 *     @type bool   $open       Whether the settings start open. Default false.
	 *     @type array  $attributes More attributes of the whole line, such as class.
	 * }
	 */
	public static function fold_start( $field, $args = array() ) {
		$field = array_merge(
			array(
				'id'    => '',
				'name'  => '',
				'value' => false,
			),
			$field
		);
		if ( '' === $field['id'] ) {
			$field['id'] = self::field_id( $field['name'] );
		}
		$args     = array_merge(
			array(
				'id'         => $field['id'] . '-fold',
				'button'     => '',
				'name'       => '',
				'status'     => '',
				'tone'       => 'good',
				'open'       => false,
				'attributes' => array(),
			),
			$args
		);
		$settings = $args['id'] . '-settings';
		$name     = '' !== $args['name'] ? $args['name'] : $args['button'];

		$field['type']    = 'switch';
		$field['reveals'] = $args['id'];

		$args['attributes']['class'] = 'twpa-fold' . ( isset( $args['attributes']['class'] ) ? ' ' . $args['attributes']['class'] : '' );

		echo '<div' . self::attributes( array_merge( array( 'data-twpa-fold' => true ), $args['attributes'] ) ) . '><div class="twpa-fold__head">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
		self::field( $field );
		if ( '' !== $args['status'] ) {
			echo '<span class="twpa-fold__status">';
			self::status( $args['status'], $args['tone'] );
			echo '</span>';
		}
		self::button(
			$args['button'],
			array(
				'variant'    => 'tertiary',
				'small'      => true,
				'attributes' => array(
					'class'         => 'twpa-fold__toggle',
					'aria-expanded' => 'true',
					'aria-controls' => $settings,
					'aria-label'    => $name,
				),
			)
		);
		echo '</div>';
		self::reveal_start( $args['id'], (bool) $field['value'] );
		echo '<div' . self::attributes( array( 'class' => 'twpa-fold__settings', 'id' => $settings, 'role' => 'group', 'aria-label' => $name, 'data-open' => (bool) $args['open'] ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
	}

	/**
	 * Ends the settings and the line.
	 */
	public static function fold_end() {
		echo '</div>';
		self::reveal_end();
		echo '</div>';
	}

	/**
	 * Prints the row of a feature: its name, a sentence, a link and a switch.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $id         Id of the switch.
	 *     @type string $name       Name of the switch in the form.
	 *     @type string $label      Name of the feature.
	 *     @type string $text       A sentence.
	 *     @type bool   $checked    Whether it is on.
	 *     @type string $badge      Such as "Pro".
	 *     @type string $badge_tone Default pro.
	 *     @type string $url        Address of its settings, or ''.
	 *     @type string $link       Text of that link.
	 *     @type string $note       A warning under it, may have links.
	 *     @type bool   $disabled   Whether it can't be changed.
	 * }
	 */
	public static function feature( $args ) {
		$args = array_merge(
			array(
				'id'         => '',
				'name'       => '',
				'label'      => '',
				'text'       => '',
				'checked'    => false,
				'badge'      => '',
				'badge_tone' => 'pro',
				'url'        => '',
				'link'       => '',
				'note'       => '',
				'disabled'   => false,
			),
			$args
		);
		?>
		<div class="twpa-feature">
			<span class="twpa-feature__name">
				<label for="<?php echo esc_attr( $args['id'] ); ?>"><?php echo esc_html( $args['label'] ); ?></label>
				<?php
				if ( '' !== $args['badge'] ) {
					self::badge( $args['badge'], $args['badge_tone'] );
				}
				?>
			</span>
			<?php if ( '' !== $args['url'] ) : ?>
				<a href="<?php echo esc_url( $args['url'] ); ?>" aria-label="<?php echo esc_attr( $args['link'] . ': ' . $args['label'] ); ?>"><?php echo esc_html( $args['link'] ); ?></a>
			<?php endif; ?>
			<input<?php echo self::attributes( array( 'type' => 'checkbox', 'class' => 'twpa-switch', 'id' => $args['id'], 'name' => $args['name'], 'value' => '1', 'aria-describedby' => $args['id'] . '-text', 'checked' => (bool) $args['checked'], 'disabled' => (bool) $args['disabled'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes. ?> />
			<p class="twpa-feature__text" id="<?php echo esc_attr( $args['id'] . '-text' ); ?>"><?php echo esc_html( $args['text'] ); ?></p>
			<?php
			if ( '' !== $args['note'] ) {
				self::notice( $args['note'], 'warn' );
			}
			?>
		</div>
		<?php
	}

	/* Fields ---------------------------------------------------------------- */

	/**
	 * Prints a setting: label, control, help and error, tied together for
	 * screen readers.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $type        text, email, url, tel, number, password, search, date, time, color,
	 *                               textarea, select, range, switch, checkbox, checkboxes, radio, cards or
	 *                               segmented. Default text.
	 *     @type string $id          Id. Default made from the name.
	 *     @type string $name        Name in the form. For checkboxes without [] at the end.
	 *     @type string $label       Label.
	 *     @type mixed  $value       Value now; true or false for switch and checkbox, a list for checkboxes.
	 *     @type string $help        Under it, may have links and code.
	 *     @type string $error       What is wrong and how to fix it.
	 *     @type array  $options     For select, radio, cards, segmented and checkboxes: value => label, or
	 *                               value => array( label, help ).
	 *     @type string $size        small, full or ''.
	 *     @type string $before      Fixed text before the control, such as https://.
	 *     @type string $after       Fixed text after it, such as days.
	 *     @type string $format      For range: how to show the value, such as %s%%.
	 *     @type string $peek        For password: text of the button that shows it.
	 *     @type string $reveals     Id of what it opens; see reveal_start().
	 *     @type string $reveals_on  The values that open it, with commas. Not for a switch.
	 *     @type string $off_value   Switch and checkbox: also send this while it is off. Default nothing is sent.
	 *     @type bool   $columns     Checkboxes and radio in columns.
	 *     @type bool   $disabled    Default false.
	 *     @type bool   $required    Default false.
	 *     @type array  $attributes  More attributes of the control: min, max, step, rows, placeholder ...
	 * }
	 */
	public static function field( $args ) {
		$args = array_merge(
			array(
				'type'       => 'text',
				'id'         => '',
				'name'       => '',
				'label'      => '',
				'value'      => '',
				'help'       => '',
				'error'      => '',
				'options'    => array(),
				'size'       => '',
				'before'     => '',
				'after'      => '',
				'format'     => '%s',
				'peek'       => '',
				'reveals'    => '',
				'reveals_on' => null,
				'off_value'  => null,
				'columns'    => false,
				'disabled'   => false,
				'required'   => false,
				'attributes' => array(),
			),
			$args
		);

		if ( '' === $args['id'] ) {
			$args['id'] = self::field_id( $args['name'] );
		}

		switch ( $args['type'] ) {
			case 'switch':
			case 'checkbox':
				self::field_toggle( $args );
				return;
			case 'checkboxes':
			case 'radio':
			case 'cards':
			case 'segmented':
				self::field_choices( $args );
				return;
		}

		echo '<div class="twpa-field">';
		printf( '<label class="twpa-label" for="%1$s">%2$s</label>', esc_attr( $args['id'] ), esc_html( $args['label'] ) );
		self::control( $args );
		self::field_foot( $args );
		echo '</div>';
	}

	/**
	 * The id of a field that was given none.
	 *
	 * @param string $name Name in the form.
	 * @return string
	 */
	private static function field_id( $name ) {
		return trim( 'twpa-' . preg_replace( '/[^a-z0-9]+/i', '-', $name ), '-' );
	}

	/**
	 * Attributes that every control has.
	 *
	 * @param array<string, mixed> $args Arguments of field().
	 * @return array<string, mixed>
	 */
	private static function control_attributes( $args ) {
		$about = trim( ( '' !== $args['help'] ? $args['id'] . '-help ' : '' ) . ( '' !== $args['error'] ? $args['id'] . '-error' : '' ) );

		return array_merge(
			array(
				'id'                      => $args['id'],
				'name'                    => $args['name'],
				'aria-describedby'        => '' !== $about ? $about : null,
				'aria-invalid'            => '' !== $args['error'] ? 'true' : null,
				'disabled'                => (bool) $args['disabled'],
				'required'                => (bool) $args['required'],
				'data-twpa-reveals'       => '' !== $args['reveals'] ? $args['reveals'] : null,
				'data-twpa-reveals-value' => $args['reveals_on'],
			),
			$args['attributes']
		);
	}

	/**
	 * Prints the control alone, for a table or a row of your own. Give it a
	 * label with the attribute aria-label.
	 *
	 * @param array<string, mixed> $args See field(); not for choices.
	 */
	public static function control( $args ) {
		$args       = array_merge(
			array(
				'type'       => 'text',
				'id'         => null,
				'name'       => '',
				'value'      => '',
				'help'       => '',
				'error'      => '',
				'options'    => array(),
				'size'       => '',
				'before'     => '',
				'after'      => '',
				'format'     => '%s',
				'peek'       => '',
				'reveals'    => '',
				'reveals_on' => null,
				'disabled'   => false,
				'required'   => false,
				'attributes' => array(),
			),
			$args
		);
		$attributes = self::control_attributes( $args );
		$class      = 'twpa-input' . ( '' !== $args['size'] ? ' twpa-input--' . $args['size'] : '' ) . ( isset( $args['attributes']['class'] ) ? ' ' . $args['attributes']['class'] : '' );
		$group      = '' !== $args['before'] || '' !== $args['after'] || '' !== $args['peek'];

		if ( 'range' === $args['type'] ) {
			$attributes = array_merge( array( 'type' => 'range' ), $attributes, array( 'class' => 'twpa-range', 'value' => $args['value'] ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			printf(
				'<div class="twpa-control-row"><input%1$s /><output class="twpa-output" for="%2$s" data-twpa-for="%2$s" data-format="%3$s">%4$s</output></div>',
				self::attributes( $attributes ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
				esc_attr( $args['id'] ),
				esc_attr( $args['format'] ),
				esc_html( str_replace( '%s', (string) $args['value'], $args['format'] ) )
			);
			return;
		}

		if ( $group ) {
			echo '<div class="twpa-group' . ( 'small' === $args['size'] ? ' twpa-group--small' : '' ) . '">';
			if ( '' !== $args['before'] ) {
				echo '<span class="twpa-group__add">' . esc_html( $args['before'] ) . '</span>';
			}
		}

		$attributes['class'] = $class;
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
		if ( 'textarea' === $args['type'] ) {
			echo '<textarea' . self::attributes( array_merge( array( 'rows' => 4 ), $attributes ) ) . '>' . esc_textarea( (string) $args['value'] ) . '</textarea>';
		} elseif ( 'select' === $args['type'] ) {
			echo '<select' . self::attributes( $attributes ) . '>';
			foreach ( $args['options'] as $value => $label ) {
				$chosen = is_array( $args['value'] ) ? in_array( (string) $value, array_map( 'strval', $args['value'] ), true ) : (string) $value === (string) $args['value'];
				echo '<option' . self::attributes( array( 'value' => (string) $value, 'selected' => $chosen ) ) . '>' . esc_html( $label ) . '</option>'; // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
			}
			echo '</select>';
		} else {
			echo '<input' . self::attributes( array_merge( array( 'type' => $args['type'] ), $attributes, array( 'value' => (string) $args['value'] ) ) ) . ' />';
		}
		// phpcs:enable

		if ( $group ) {
			if ( '' !== $args['after'] ) {
				echo '<span class="twpa-group__add">' . esc_html( $args['after'] ) . '</span>';
			}
			if ( '' !== $args['peek'] ) {
				self::button(
					$args['peek'],
					array(
						'attributes' => array(
							'data-twpa-peek' => $args['id'],
							'aria-pressed'   => 'false',
						),
					)
				);
			}
			echo '</div>';
		}
	}

	/**
	 * Prints the help and the error of a field.
	 *
	 * @param array<string, mixed> $args Arguments of field().
	 */
	private static function field_foot( $args ) {
		if ( '' !== $args['error'] ) {
			echo '<p class="twpa-error" id="' . esc_attr( $args['id'] . '-error' ) . '">';
			self::icon( 'bad' );
			echo '<span>' . esc_html( $args['error'] ) . '</span></p>';
		}
		if ( '' !== $args['help'] ) {
			echo '<p class="twpa-help" id="' . esc_attr( $args['id'] . '-help' ) . '">' . self::text( $args['help'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		}
	}

	/**
	 * Prints a switch or a checkbox with its text beside it.
	 *
	 * @param array<string, mixed> $args Arguments of field().
	 */
	private static function field_toggle( $args ) {
		$attributes = array_merge(
			array(
				'type'    => 'checkbox',
				'class'   => 'switch' === $args['type'] ? 'twpa-switch' : 'twpa-check',
				'value'   => '1',
				'checked' => (bool) $args['value'],
			),
			self::control_attributes( $args )
		);

		echo '<div class="twpa-field">';
		if ( null !== $args['off_value'] ) {
			printf( '<input type="hidden" name="%1$s" value="%2$s" />', esc_attr( $args['name'] ), esc_attr( $args['off_value'] ) );
		}
		echo '<label class="twpa-choice"><input' . self::attributes( $attributes ) . ' /><span class="twpa-choice__text"><strong>' . esc_html( $args['label'] ) . '</strong>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
		if ( '' !== $args['help'] ) {
			echo '<small id="' . esc_attr( $args['id'] . '-help' ) . '">' . self::text( $args['help'] ) . '</small>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		}
		echo '</span></label>';
		self::field_foot( array_merge( $args, array( 'help' => '' ) ) );
		echo '</div>';
	}

	/**
	 * Prints radio buttons (a list, cards or one bar) or a list of checkboxes.
	 *
	 * @param array<string, mixed> $args Arguments of field().
	 */
	private static function field_choices( $args ) {
		$many    = 'checkboxes' === $args['type'];
		$name    = $args['name'] . ( $many ? '[]' : '' );
		$class   = 'cards' === $args['type'] ? 'twpa-cards' : ( 'segmented' === $args['type'] ? 'twpa-segmented' : 'twpa-choices' . ( $args['columns'] ? ' twpa-choices--columns' : '' ) );
		$about   = trim( ( '' !== $args['help'] ? $args['id'] . '-help ' : '' ) . ( '' !== $args['error'] ? $args['id'] . '-error' : '' ) );
		$reveals = array(
			'data-twpa-reveals'       => '' !== $args['reveals'] ? $args['reveals'] : null,
			'data-twpa-reveals-value' => $args['reveals_on'],
		);

		echo '<fieldset' . self::attributes( array_merge( array( 'class' => 'twpa-field', 'id' => $args['id'], 'aria-describedby' => '' !== $about ? $about : null ), $reveals ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
		echo '<legend class="twpa-label">' . esc_html( $args['label'] ) . '</legend><div class="' . esc_attr( $class ) . '">';

		foreach ( $args['options'] as $value => $option ) {
			$option  = (array) $option;
			$input   = array_merge(
				array(
					'type'     => $many ? 'checkbox' : 'radio',
					'class'    => 'segmented' === $args['type'] ? null : 'twpa-check',
					'name'     => $name,
					'value'    => (string) $value,
					'checked'  => $many ? in_array( (string) $value, array_map( 'strval', (array) $args['value'] ), true ) : (string) $value === (string) $args['value'],
					'disabled' => (bool) $args['disabled'],
					'required' => ! $many && $args['required'],
				),
				$args['attributes']
			);
			$control = '<input' . self::attributes( $input ) . ' />';

			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
			if ( 'segmented' === $args['type'] ) {
				echo '<label>' . $control . '<span>' . esc_html( $option[0] ) . '</span></label>';
				continue;
			}
			echo '<label class="twpa-choice">' . $control . '<span class="twpa-choice__text">';
			// phpcs:enable
			echo 'cards' === $args['type'] ? '<strong>' . esc_html( $option[0] ) . '</strong>' : esc_html( $option[0] );
			if ( isset( $option[1] ) && '' !== $option[1] ) {
				echo '<small>' . esc_html( $option[1] ) . '</small>';
			}
			echo '</span></label>';
		}

		echo '</div>';
		self::field_foot( $args );
		echo '</fieldset>';
	}

	/**
	 * Prints a list that can be put in another order. The order of the hidden
	 * fields is the order that is saved.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $name   Name in the form, without [] at the end.
	 *     @type string $label  Name of the list for screen readers.
	 *     @type array  $items  Value => label, in the order they have now.
	 *     @type string $up     Text for screen readers, "Move %s up".
	 *     @type string $down   "Move %s down".
	 * }
	 */
	public static function sortable( $args ) {
		echo '<ul class="twpa-sortable" data-twpa-sortable aria-label="' . esc_attr( $args['label'] ) . '">';
		foreach ( $args['items'] as $value => $label ) {
			echo '<li>';
			self::sort_handle();
			echo '<span class="twpa-sortable__label">' . esc_html( $label ) . '</span>';
			printf( '<input type="hidden" name="%1$s[]" value="%2$s" />', esc_attr( $args['name'] ), esc_attr( (string) $value ) );
			self::sort_buttons( sprintf( $args['up'], $label ), sprintf( $args['down'], $label ) );
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Prints the dots a row is dragged by.
	 */
	public static function sort_handle() {
		echo '<span class="twpa-sortable__handle" aria-hidden="true">';
		self::icon( 'drag' );
		echo '</span>';
	}

	/**
	 * Prints the buttons that move a row, for the keyboard.
	 *
	 * @param string $up   Name of the first.
	 * @param string $down Name of the second.
	 */
	public static function sort_buttons( $up, $down ) {
		echo '<span class="twpa-sortable__moves">';
		foreach ( array(
			'up'   => $up,
			'down' => $down,
		) as $way => $label ) {
			self::button(
				$label,
				array(
					'variant'    => 'tertiary',
					'icon'       => $way,
					'icon_only'  => true,
					'small'      => true,
					'attributes' => array( 'data-twpa-move' => $way ),
				)
			);
		}
		echo '</span>';
	}

	/**
	 * Starts a table whose rows are fields, to add, take out and put in
	 * another order. For each row print row_start(), a row_field() for every
	 * column and row_end(). End with rows_end().
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $label    Name of the table for screen readers.
	 *     @type array  $columns  The columns: label => how wide, as a share of the whole: 'Name' => 1,
	 *                            'Address' => 2. Or a list of labels, all as wide.
	 *     @type bool   $sortable Whether the order means something. Default true.
	 *     @type bool   $numbered Whether the first number in the names of the fields, as in fields[3][label],
	 *                            follows the order on the screen: the first row is 0. Not for a table
	 *                            inside another one. Default false: a row keeps its number.
	 *     @type string $id       Id of the list.
	 * }
	 */
	public static function rows_start( $args ) {
		$args  = array_merge(
			array(
				'label'    => '',
				'columns'  => array(),
				'sortable' => true,
				'numbered' => false,
				'id'       => null,
			),
			$args
		);
		$names = array();
		$sizes = array();
		foreach ( $args['columns'] as $label => $share ) {
			$names[] = is_int( $label ) ? $share : $label;
			$sizes[] = 'minmax(0,' . ( is_int( $label ) ? 1 : max( 1, (float) $share ) ) . 'fr)';
		}

		echo '<div' . self::attributes( array( 'class' => 'twpa-rows' . ( $args['sortable'] ? '' : ' twpa-rows--fixed' ), 'style' => '--twpa-columns:' . implode( ' ', $sizes ), 'data-twpa-repeater' => true ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
		// Each field has its own label, for screen readers and for a phone.
		echo '<div class="twpa-rows__head" aria-hidden="true">';
		foreach ( $names as $name ) {
			echo '<span>' . esc_html( $name ) . '</span>';
		}
		echo '</div>';
		echo '<ul' . self::attributes( array( 'class' => 'twpa-sortable', 'id' => $args['id'], 'aria-label' => $args['label'], 'data-twpa-rows' => true, 'data-twpa-sortable' => (bool) $args['sortable'], 'data-twpa-numbered' => (bool) $args['numbered'] ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
	}

	/**
	 * Starts a row of the table.
	 *
	 * @param bool $sortable The same as for rows_start().
	 */
	public static function row_start( $sortable = true ) {
		echo '<li>';
		if ( $sortable ) {
			self::sort_handle();
		}
		echo '<div class="twpa-rows__fields">';
	}

	/**
	 * Prints a field of a row.
	 *
	 * @param string               $label Its label; on a wide screen the name of the column takes its place.
	 * @param array<string, mixed> $field See control(). The type checkbox works too, with true or false as its
	 *                                    value. An `error` is printed under it; there is no room for `help`.
	 */
	public static function row_field( $label, $field ) {
		$field = array_merge(
			array(
				'type'  => 'text',
				'id'    => null,
				'value' => '',
				'error' => '',
			),
			$field,
			array( 'help' => '' )
		);
		// The label is around the field, so only an error needs an id. A new row would repeat that of the empty one.
		if ( null === $field['id'] && '' !== $field['error'] ) {
			$field['id'] = wp_unique_id( 'twpa-row-' );
		}

		echo '<div class="twpa-rows__field"><label><span class="twpa-label">' . esc_html( $label ) . '</span>';
		if ( 'checkbox' === $field['type'] ) {
			$attributes = array_merge(
				array(
					'name'       => '',
					'reveals'    => '',
					'reveals_on' => null,
					'disabled'   => false,
					'required'   => false,
					'attributes' => array(),
				),
				$field
			);
			echo '<input' . self::attributes( array_merge( array( 'type' => 'checkbox', 'class' => 'twpa-check', 'value' => '1', 'checked' => (bool) $field['value'] ), self::control_attributes( $attributes ) ) ) . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- attributes() escapes.
		} else {
			self::control( $field );
		}
		echo '</label>';
		self::field_foot( $field );
		echo '</div>';
	}

	/**
	 * Ends a row, with its buttons.
	 *
	 * @param array<string, mixed> $args remove (name of the button that takes the row out), and up and down
	 *                                   (names of the buttons that move it); leave those out for a table
	 *                                   that is not sortable.
	 */
	public static function row_end( $args ) {
		echo '</div>';
		if ( isset( $args['up'], $args['down'] ) ) {
			self::sort_buttons( $args['up'], $args['down'] );
		}
		self::button(
			$args['remove'],
			array(
				'variant'    => 'tertiary',
				'icon'       => 'trash',
				'icon_only'  => true,
				'small'      => true,
				'attributes' => array( 'data-twpa-remove' => true ),
			)
		);
		echo '</li>';
	}

	/**
	 * Ends the table, with the button that adds a row.
	 *
	 * @param string   $add Text of the button.
	 * @param callable $row Prints an empty row, from row_start() to row_end(). `__i__` in its names becomes
	 *                      a number that is not used yet.
	 */
	public static function rows_end( $add, $row ) {
		echo '</ul><div class="twpa-rows__foot">';
		self::button(
			$add,
			array(
				'icon'       => 'plus',
				'small'      => true,
				'attributes' => array( 'data-twpa-add' => true ),
			)
		);
		echo '</div><template>';
		call_user_func( $row );
		echo '</template></div>';
	}

	/**
	 * Prints a row of a panel: something that was checked, found or made, with
	 * a link or a button at the end.
	 *
	 * @param array<string, mixed> $args {
	 *     @type string $title Text.
	 *     @type string $text  A sentence, may have links.
	 *     @type string $tone  good, warn, bad or wait puts an icon before it.
	 *     @type array  $link  Label => address.
	 *     @type string $end   HTML at the end, already escaped, such as get( 'button', ... ).
	 * }
	 */
	public static function item( $args ) {
		$args = array_merge(
			array(
				'title' => '',
				'text'  => '',
				'tone'  => '',
				'link'  => array(),
				'end'   => '',
			),
			$args
		);

		echo '<div class="twpa-item' . ( '' !== $args['tone'] ? ' twpa-item--' . esc_attr( $args['tone'] ) : '' ) . '">';
		if ( '' !== $args['tone'] ) {
			self::icon( 'good' === $args['tone'] ? 'check' : $args['tone'] );
		}
		echo '<div class="twpa-item__text"><strong>' . esc_html( $args['title'] ) . '</strong>';
		if ( '' !== $args['text'] ) {
			echo '<span>' . self::text( $args['text'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text() cleans.
		}
		echo '</div>';
		foreach ( $args['link'] as $label => $url ) {
			printf( '<a href="%1$s" aria-label="%2$s">%3$s</a>', esc_url( $url ), esc_attr( $label . ': ' . $args['title'] ), esc_html( $label ) );
		}
		echo $args['end'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The caller escaped it.
	}

	/**
	 * Prints the steps of a setup.
	 *
	 * @param array<string, array<string, mixed>> $steps   Id => label, hint (a few words under it, at the side) and url.
	 * @param string                              $current Id of the step shown, or ''.
	 * @param array<int, string>                  $done    Ids of the steps that are done.
	 * @param bool                                $side    Under each other, for a column at the side.
	 */
	public static function steps( $steps, $current, $done = array(), $side = false ) {
		echo '<ol class="twpa-steps' . ( $side ? ' twpa-steps--side' : '' ) . '">';
		foreach ( $steps as $id => $step ) {
			$now  = (string) $id === $current;
			$text = '<span class="twpa-steps__text">' . esc_html( $step['label'] ) . ( $side && ! empty( $step['hint'] ) ? '<small>' . esc_html( $step['hint'] ) . '</small>' : '' ) . '</span>';
			echo '<li' . ( in_array( (string) $id, $done, true ) && ! $now ? ' class="is-done"' : '' ) . ( $now ? ' aria-current="step"' : '' ) . '>';
			echo ! $now && ! empty( $step['url'] ) ? '<a href="' . esc_url( $step['url'] ) . '">' . $text . '</a>' : $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			echo '</li>';
		}
		echo '</ol>';
	}

	/* Data and dialogs --------------------------------------------------------- */

	/**
	 * Prints a table.
	 *
	 * @param array<string, string>            $columns Key => heading.
	 * @param array<int, array<string, mixed>> $rows    Key => text, or array( 'html' => already escaped HTML ).
	 * @param array<string, mixed>             $args    caption (for screen readers), numbers (keys of columns with numbers).
	 */
	public static function table( $columns, $rows, $args = array() ) {
		$args  = array_merge(
			array(
				'caption' => '',
				'numbers' => array(),
			),
			$args
		);
		$first = key( $columns );

		echo '<div class="twpa-table-wrap"><table class="twpa-table">';
		if ( '' !== $args['caption'] ) {
			echo '<caption class="twpa-hidden-text">' . esc_html( $args['caption'] ) . '</caption>';
		}
		echo '<thead><tr>';
		foreach ( $columns as $key => $label ) {
			printf( '<th scope="col"%1$s>%2$s</th>', in_array( $key, $args['numbers'], true ) ? ' class="is-number"' : '', esc_html( $label ) );
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr>';
			foreach ( array_keys( $columns ) as $key ) {
				$cell = isset( $row[ $key ] ) ? $row[ $key ] : '';
				$tag  = $key === $first ? 'th' : 'td';
				echo '<' . $tag . ( 'th' === $tag ? ' scope="row"' : '' ) . ( in_array( $key, $args['numbers'], true ) ? ' class="is-number"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed words.
				echo is_array( $cell ) ? $cell['html'] : esc_html( (string) $cell ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The caller escaped it.
				echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed words.
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Prints how far something is.
	 *
	 * @param string $label Text.
	 * @param int    $value Now.
	 * @param int    $max   The end.
	 * @param string $text  At the end of the line, such as "2 of 5". Default the percentage.
	 */
	public static function progress( $label, $value, $max = 100, $text = '' ) {
		$id = wp_unique_id( 'twpa-progress-' );
		printf(
			'<div class="twpa-progress"><div class="twpa-progress__head"><label for="%1$s">%2$s</label><span class="twpa-quiet">%3$s</span></div><progress class="twpa-progress__bar" id="%1$s" value="%4$s" max="%5$s"></progress></div>',
			esc_attr( $id ),
			esc_html( $label ),
			esc_html( '' !== $text ? $text : round( $value / max( 1, $max ) * 100 ) . '%' ),
			esc_attr( (string) $value ),
			esc_attr( (string) $max )
		);
	}

	/**
	 * Prints what to do when there is nothing to show yet.
	 *
	 * @param string $title  Text.
	 * @param string $text   A sentence that says how to start.
	 * @param string $icon   Name of an icon.
	 * @param string $action Label of a button, or ''.
	 * @param string $url    Its address.
	 */
	public static function empty_state( $title, $text, $icon = '', $action = '', $url = '' ) {
		echo '<div class="twpa-empty">';
		if ( '' !== $icon ) {
			self::icon( $icon );
		}
		echo '<h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $text ) . '</p>';
		if ( '' !== $action ) {
			echo '<div class="twpa-button-row">';
			self::button(
				$action,
				array(
					'variant' => 'primary',
					'url'     => $url,
				)
			);
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Starts a dialog. Open it with a button that has data-twpa-open="its id".
	 *
	 * @param string $id    Id.
	 * @param string $title Text.
	 * @param string $close Name of the button that closes it.
	 * @param bool   $wide  720px instead of 480px.
	 */
	public static function dialog_start( $id, $title, $close, $wide = false ) {
		printf( '<dialog class="twpa-dialog%1$s" id="%2$s" aria-labelledby="%2$s-title"><div class="twpa-dialog__head"><h2 id="%2$s-title">%3$s</h2>', $wide ? ' twpa-dialog--wide' : '', esc_attr( $id ), esc_html( $title ) );
		self::button(
			$close,
			array(
				'variant'    => 'tertiary',
				'icon'       => 'close',
				'icon_only'  => true,
				'small'      => true,
				'attributes' => array( 'data-twpa-close' => true ),
			)
		);
		echo '</div>';
	}

	/**
	 * Ends a dialog.
	 */
	public static function dialog_end() {
		echo '</dialog>';
	}

	/**
	 * Prints a menu under a button.
	 *
	 * @param string                           $label Name of the button.
	 * @param array<int, array<string, mixed>> $items Each: label, url or attributes (a button), icon, danger; or 'line'.
	 * @param array<string, mixed>             $args  Arguments of button().
	 */
	public static function dropdown( $label, $items, $args = array() ) {
		$id = wp_unique_id( 'twpa-dropdown-' );

		$args['attributes'] = array_merge(
			array(
				'data-twpa-dropdown' => true,
				'aria-expanded'      => 'false',
				'aria-controls'      => $id,
			),
			isset( $args['attributes'] ) ? $args['attributes'] : array()
		);

		echo '<div class="twpa-dropdown">';
		self::button( $label, $args );
		echo '<ul class="twpa-dropdown__menu" id="' . esc_attr( $id ) . '" hidden>';
		foreach ( $items as $item ) {
			if ( 'line' === $item ) {
				echo '<li class="twpa-dropdown__line" role="separator"></li>';
				continue;
			}
			$link       = ! empty( $item['url'] );
			$attributes = array_merge(
				$link ? array( 'href' => $item['url'] ) : array( 'type' => 'button' ),
				empty( $item['danger'] ) ? array() : array( 'class' => 'is-danger' ),
				isset( $item['attributes'] ) ? $item['attributes'] : array()
			);
			echo '<li><' . ( $link ? 'a' : 'button' ) . self::attributes( $attributes ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes() escapes.
			if ( ! empty( $item['icon'] ) ) {
				self::icon( $item['icon'] );
			}
			echo esc_html( $item['label'] ) . ( $link ? '</a>' : '</button>' ) . '</li>';
		}
		echo '</ul></div>';
	}
}

require_once __DIR__ . '/class-totallywp-admin-ui-setup.php';
