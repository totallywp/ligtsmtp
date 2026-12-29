/*!
 * TotallyWP Admin UI 1.2.1
 * Behaviour for the elements in admin-ui.css. No dependencies.
 * GPL-2.0-or-later
 *
 * Everything works from data attributes. For markup added later, call
 * TWPAdmin.init( element ). See docs/javascript.html for the whole list.
 */
( function () {
	'use strict';

	if ( window.TWPAdmin ) {
		return;
	}

	var strings = Object.assign(
		{
			clean: 'No unsaved changes',
			dirtyOne: '1 unsaved change',
			/* %d: a number of two or more. */
			dirtyMany: '%d unsaved changes',
			copied: 'Copied',
			copyFailed: 'Could not copy. Select the text and copy it yourself.',
			show: 'Show',
			hide: 'Hide',
			cancel: 'Cancel',
			confirm: 'Continue',
			confirmTitle: 'Are you sure?',
			close: 'Close',
			/* %1$s: name, %2$d: position, %3$d: number of items. */
			moved: '%1$s moved to position %2$d of %3$d.',
			/* %1$d: number switched on, %2$d: number of switches. */
			count: '%1$d of %2$d on'
		},
		window.TWPAdminStrings || {}
	);

	var ready = new WeakSet();
	var uid = 0;

	function each( root, selector, fn ) {
		if ( root.matches && root.matches( selector ) ) {
			fn( root );
		}
		root.querySelectorAll( selector ).forEach( fn );
	}

	function once( element ) {
		if ( ready.has( element ) ) {
			return false;
		}
		ready.add( element );
		return true;
	}

	function emit( element, name, detail ) {
		return element.dispatchEvent( new CustomEvent( 'twpa:' + name, { bubbles: true, cancelable: true, detail: detail || {} } ) );
	}

	function format( text ) {
		var values = Array.prototype.slice.call( arguments, 1 );
		return text.replace( /%(?:(\d)\$)?[sd]/g, function ( match, place ) {
			return values[ place ? place - 1 : 0 ];
		} );
	}

	function make( tag, className, text ) {
		var element = document.createElement( tag );
		if ( className ) {
			element.className = className;
		}
		if ( undefined !== text ) {
			element.textContent = text;
		}
		return element;
	}

	function byId( id ) {
		return document.getElementById( String( id ).replace( /^#/, '' ) );
	}

	/* Announcements for screen readers ------------------------------------ */

	var live;

	function announce( text ) {
		if ( ! live ) {
			var box = make( 'div', 'twpa' );
			live = make( 'div', 'twpa-hidden-text' );
			live.setAttribute( 'role', 'status' );
			box.appendChild( live );
			document.body.appendChild( box );
		}
		live.textContent = '';
		window.setTimeout( function () {
			live.textContent = text;
		}, 50 );
	}

	/* Toasts --------------------------------------------------------------- */

	var toasts;

	/**
	 * Shows a short message in the corner.
	 *
	 * @param {string} text
	 * @param {Object} options tone ('bad'), timeout in ms (0 stays), action { label, run }.
	 * @return {Function} Closes it.
	 */
	function toast( text, options ) {
		options = options || {};
		if ( ! toasts ) {
			toasts = make( 'div', 'twpa twpa-toasts' );
			toasts.setAttribute( 'role', 'status' );
			document.body.appendChild( toasts );
		}

		var item = make( 'div', 'twpa-toast' + ( 'bad' === options.tone ? ' twpa-toast--bad' : '' ) );
		// An error stays until it is closed, so nobody misses it.
		var timeout = undefined !== options.timeout ? options.timeout : 'bad' === options.tone ? 0 : 5000;
		var timer;

		function close() {
			window.clearTimeout( timer );
			item.remove();
		}
		function start() {
			window.clearTimeout( timer );
			if ( timeout ) {
				timer = window.setTimeout( close, timeout );
			}
		}

		item.appendChild( make( 'span', '', text ) );
		if ( options.action ) {
			var action = make( 'button', '', options.action.label );
			action.type = 'button';
			action.addEventListener( 'click', function () {
				close();
				options.action.run();
			} );
			item.appendChild( action );
		}
		if ( ! timeout ) {
			var button = make( 'button', '', strings.close );
			button.type = 'button';
			button.addEventListener( 'click', close );
			item.appendChild( button );
		}
		item.addEventListener( 'mouseenter', function () {
			window.clearTimeout( timer );
		} );
		item.addEventListener( 'mouseleave', start );
		item.addEventListener( 'focusin', function () {
			window.clearTimeout( timer );
		} );
		item.addEventListener( 'focusout', start );

		toasts.appendChild( item );
		start();

		return close;
	}

	/* Dialogs -------------------------------------------------------------- */

	function openDialog( dialog ) {
		if ( dialog && ! dialog.open ) {
			dialog.showModal();
			emit( dialog, 'open' );
		}
	}

	/**
	 * Asks before something happens.
	 *
	 * @param {Object} options title, text, button, cancel, danger (default true).
	 * @return {Promise<boolean>}
	 */
	function confirm( options ) {
		options = options || {};

		return new Promise( function ( resolve ) {
			var id = 'twpa-confirm-' + ( ++uid );
			var box = make( 'div', 'twpa' );
			var dialog = make( 'dialog', 'twpa-dialog' );
			var head = make( 'div', 'twpa-dialog__head' );
			var title = make( 'h2', '', options.title || strings.confirmTitle );
			var body = make( 'div', 'twpa-dialog__body' );
			var foot = make( 'div', 'twpa-dialog__foot' );
			var yes = make( 'button', 'twpa-button ' + ( false === options.danger ? 'twpa-button--primary' : 'twpa-button--danger-solid' ), options.button || strings.confirm );
			var no = make( 'button', 'twpa-button', options.cancel || strings.cancel );
			var answer = false;

			title.id = id;
			yes.type = no.type = 'button';
			dialog.setAttribute( 'role', 'alertdialog' );
			dialog.setAttribute( 'aria-labelledby', id );
			head.appendChild( title );
			dialog.appendChild( head );
			if ( options.text ) {
				body.id = id + '-text';
				body.appendChild( make( 'p', '', options.text ) );
				dialog.setAttribute( 'aria-describedby', body.id );
				dialog.appendChild( body );
			}
			foot.appendChild( yes );
			foot.appendChild( no );
			dialog.appendChild( foot );
			box.appendChild( dialog );
			document.body.appendChild( box );

			yes.addEventListener( 'click', function () {
				answer = true;
				dialog.close();
			} );
			no.addEventListener( 'click', function () {
				dialog.close();
			} );
			dialog.addEventListener( 'close', function () {
				box.remove();
				resolve( answer );
			} );
			dialog.showModal();
			no.focus();
		} );
	}

	/* Forms: what is not saved yet ----------------------------------------- */

	function controls( form ) {
		return Array.prototype.filter.call( form.elements, function ( element ) {
			return element.name && ! element.disabled && ! element.closest( '[data-twpa-ignore]' ) && ! /^(submit|button|image|reset|file)$/.test( element.type ) && ! ( 'hidden' === element.type && ! element.closest( '[data-twpa-sortable]' ) );
		} );
	}

	function valueOf( element, initial ) {
		if ( 'checkbox' === element.type || 'radio' === element.type ) {
			return ( initial ? element.defaultChecked : element.checked ) ? [ element.value ] : [];
		}
		if ( 'SELECT' === element.tagName ) {
			var options = Array.prototype.slice.call( element.options );
			var chosen = options.filter( function ( option ) {
				return initial ? option.defaultSelected : option.selected;
			} );
			// Without a selected attribute the browser picks the first option.
			if ( initial && ! chosen.length && ! element.multiple && options.length ) {
				chosen = [ options[ 0 ] ];
			}
			return chosen.map( function ( option ) {
				return option.value;
			} );
		}
		return [ initial ? element.defaultValue : element.value ];
	}

	function snapshot( form, initial ) {
		var values = {};
		controls( form ).forEach( function ( element ) {
			values[ element.name ] = ( values[ element.name ] || [] ).concat( valueOf( element, initial ) );
		} );
		Object.keys( values ).forEach( function ( name ) {
			values[ name ] = JSON.stringify( values[ name ] );
		} );
		return values;
	}

	function setupForm( form ) {
		if ( ! once( form ) ) {
			return;
		}

		var start = snapshot( form, true );
		var lists = Array.prototype.map.call( form.querySelectorAll( '[data-twpa-sortable], [data-twpa-rows]' ), function ( list ) {
			return { list: list, items: Array.prototype.slice.call( list.children ) };
		} );
		var status = form.querySelector( '[data-twpa-status]' );
		var discard = form.querySelector( '[data-twpa-discard]' );
		var saved = status ? status.textContent.trim() : '';
		var leaving = false;
		var count = 0;

		function refresh() {
			var now = snapshot( form, false );
			var names = Object.keys( Object.assign( {}, start, now ) );
			var before = count;

			count = names.filter( function ( name ) {
				return start[ name ] !== now[ name ];
			} ).length;
			form.toggleAttribute( 'data-dirty', count > 0 );
			if ( status ) {
				var one = status.dataset.one || strings.dirtyOne;
				var many = status.dataset.many || strings.dirtyMany;
				var text = count ? format( 1 === count ? one : many, count ) : saved || strings.clean;
				if ( status.textContent !== text ) {
					status.textContent = text;
				}
			}
			if ( discard ) {
				discard.hidden = 0 === count;
			}
			if ( before !== count ) {
				emit( form, 'dirty', { count: count } );
			}
		}

		form.addEventListener( 'input', refresh );
		form.addEventListener( 'change', refresh );
		form.addEventListener( 'twpa:sorted', refresh );
		form.addEventListener( 'submit', function ( event ) {
			leaving = true;
			// Another handler may stop it, to save without a reload.
			window.setTimeout( function () {
				leaving = ! event.defaultPrevented;
			}, 0 );
		} );
		form.addEventListener( 'reset', function () {
			lists.forEach( function ( entry ) {
				Array.prototype.slice.call( entry.list.children ).forEach( function ( item ) {
					if ( -1 === entry.items.indexOf( item ) ) {
						item.remove();
					}
				} );
				entry.items.forEach( function ( item ) {
					entry.list.appendChild( item );
				} );
				refreshMoves( entry.list );
			} );
			window.setTimeout( function () {
				syncReveals( form );
				syncOutputs( form );
				syncCounts( form );
				refresh();
			}, 0 );
		} );
		if ( discard ) {
			discard.addEventListener( 'click', function () {
				form.reset();
				var first = form.querySelector( '[type="submit"]' );
				if ( first ) {
					first.focus();
				}
			} );
		}
		if ( ! form.hasAttribute( 'data-twpa-no-warning' ) ) {
			window.addEventListener( 'beforeunload', function ( event ) {
				if ( count && ! leaving && document.contains( form ) ) {
					event.preventDefault();
					event.returnValue = '';
				}
			} );
		}

		// Saved without a reload: TWPAdmin.saved( form, text ).
		form.addEventListener( 'twpa:saved', function ( event ) {
			controls( form ).forEach( function ( element ) {
				if ( 'checkbox' === element.type || 'radio' === element.type ) {
					element.defaultChecked = element.checked;
				} else if ( 'SELECT' === element.tagName ) {
					Array.prototype.forEach.call( element.options, function ( option ) {
						option.defaultSelected = option.selected;
					} );
				} else {
					element.defaultValue = element.value;
				}
			} );
			lists.forEach( function ( entry ) {
				entry.items = Array.prototype.slice.call( entry.list.children );
			} );
			start = snapshot( form, false );
			leaving = false;
			saved = event.detail.text || saved;
			refresh();
		} );

		refresh();
	}

	/* What a switch, a choice or a dropdown opens --------------------------- */

	function syncReveals( root ) {
		each( root, '[data-twpa-reveals]', function ( control ) {
			var target = byId( control.dataset.twpaReveals );
			if ( ! target ) {
				return;
			}
			var wanted = control.dataset.twpaRevealsValue;
			var open;
			if ( 'checkbox' === control.type ) {
				open = control.checked;
			} else if ( 'FIELDSET' === control.tagName || 'radiogroup' === control.getAttribute( 'role' ) ) {
				// A group of radio buttons.
				var chosen = control.querySelector( 'input:checked' );
				open = !! chosen && -1 !== wanted.split( ',' ).indexOf( chosen.value );
			} else {
				open = undefined !== wanted ? -1 !== wanted.split( ',' ).indexOf( control.value ) : '' !== control.value;
			}
			control.setAttribute( 'aria-controls', target.id );
			if ( target.hasAttribute( 'data-closed' ) === open ) {
				target.toggleAttribute( 'data-closed', ! open );
				emit( target, 'reveal', { open: open } );
			}
		} );
	}

	/* Lines whose settings open under them ----------------------------------- */

	var FOLDS = 'twpaFolds';

	/** What was open when a form was sent, in this window: id of the settings => open. */
	function foldMemory( change ) {
		// The same id can be on a page of another plugin.
		var page = window.location.pathname + '?' + ( new URLSearchParams( window.location.search ).get( 'page' ) || '' ) + '#';
		try {
			var memory = JSON.parse( window.sessionStorage.getItem( FOLDS ) ) || {};
			if ( change ) {
				change( memory, page );
				window.sessionStorage.setItem( FOLDS, JSON.stringify( memory ) );
			}
		} catch ( error ) {
			// The browser keeps nothing: the page starts as the server says.
		}
	}

	function openFold( fold, open ) {
		var toggle = fold.querySelector( '.twpa-fold__toggle' );
		var settings = byId( toggle.getAttribute( 'aria-controls' ) );
		if ( settings.hidden !== open ) {
			return;
		}
		settings.hidden = ! open;
		toggle.setAttribute( 'aria-expanded', String( open ) );
		emit( fold, 'fold', { open: open } );
	}

	function setupFold( fold ) {
		if ( ! once( fold ) ) {
			return;
		}
		var toggle = fold.querySelector( '.twpa-fold__toggle' );
		var settings = byId( toggle.getAttribute( 'aria-controls' ) );
		var control = fold.querySelector( '.twpa-fold__head .twpa-switch' );
		var open = settings.hasAttribute( 'data-open' );

		// Once: the next time the server says again what needs to be open.
		foldMemory( function ( memory, page ) {
			if ( page + settings.id in memory ) {
				open = memory[ page + settings.id ];
				delete memory[ page + settings.id ];
			}
		} );
		openFold( fold, open || !! settings.querySelector( '[aria-invalid="true"]' ) );

		toggle.addEventListener( 'click', function () {
			openFold( fold, settings.hidden );
		} );
		// Who switches something on has to fill it in.
		control.addEventListener( 'change', function () {
			if ( control.checked ) {
				openFold( fold, true );
			}
		} );
		// The browser can't show what is wrong with a field that is out of sight.
		settings.addEventListener( 'invalid', function () {
			openFold( fold, true );
		}, true );
	}

	document.addEventListener( 'submit', function ( event ) {
		var folds = event.target.querySelectorAll( '[data-twpa-fold]' );
		if ( folds.length ) {
			foldMemory( function ( memory, page ) {
				folds.forEach( function ( fold ) {
					var toggle = fold.querySelector( '.twpa-fold__toggle' );
					if ( fold.querySelector( '.twpa-fold__head .twpa-switch' ).checked ) {
						memory[ page + toggle.getAttribute( 'aria-controls' ) ] = 'true' === toggle.getAttribute( 'aria-expanded' );
					}
				} );
			} );
		}
	} );

	/* Small updates --------------------------------------------------------- */

	function syncOutputs( root ) {
		each( root, 'output[data-twpa-for]', function ( output ) {
			var input = byId( output.dataset.twpaFor );
			if ( input ) {
				output.textContent = ( output.dataset.format || '%s' ).replace( '%s', input.value );
			}
		} );
	}

	function syncCounts( root ) {
		each( root, '[data-twpa-count]', function ( element ) {
			var box = element.closest( '.twpa-panel' );
			var all = box ? box.querySelectorAll( '.twpa-switch' ) : [];
			if ( all.length ) {
				element.textContent = format( element.dataset.format || strings.count, box.querySelectorAll( '.twpa-switch:checked' ).length, all.length );
			}
		} );
	}

	function syncCheckAll( table ) {
		var head = table.querySelector( '[data-twpa-check-all]' );
		if ( ! head ) {
			return;
		}
		var rows = table.querySelectorAll( 'tbody .twpa-check:not(:disabled)' );
		var on = table.querySelectorAll( 'tbody .twpa-check:checked' ).length;
		head.checked = rows.length > 0 && on === rows.length;
		head.indeterminate = on > 0 && on < rows.length;
	}

	/* Feature menu ---------------------------------------------------------- */

	function setupMenu( menu ) {
		if ( ! once( menu ) ) {
			return;
		}

		var toggle = menu.querySelector( '.twpa-menu__toggle' );
		var pane = menu.querySelector( '.twpa-menu__pane' );
		var search = menu.querySelector( '[data-twpa-menu-search]' );
		var none = menu.querySelector( '.twpa-menu__none' );
		var current = menu.querySelector( '[aria-current]' );

		if ( toggle && pane ) {
			toggle.addEventListener( 'click', function () {
				var open = pane.classList.toggle( 'is-open' );
				toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
			menu.addEventListener( 'keydown', function ( event ) {
				if ( 'Escape' === event.key && pane.classList.contains( 'is-open' ) && ! ( search && search.value ) ) {
					pane.classList.remove( 'is-open' );
					toggle.setAttribute( 'aria-expanded', 'false' );
					toggle.focus();
				}
			} );
		}

		// A long menu scrolls by itself: keep the page shown in view.
		if ( current && pane && pane.scrollHeight > pane.clientHeight ) {
			var place = current.getBoundingClientRect().top - pane.getBoundingClientRect().top;
			if ( place + current.offsetHeight > pane.clientHeight - 24 ) {
				pane.scrollTop = place - pane.clientHeight / 2;
			}
		}

		if ( ! search ) {
			return;
		}

		function plain( text ) {
			return text.toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).trim();
		}
		function filter() {
			var term = plain( search.value );
			var hits = 0;

			menu.querySelectorAll( 'li' ).forEach( function ( item ) {
				var off = item.hasAttribute( 'data-twpa-off' );
				var link = item.querySelector( 'a' );
				var text = plain( ( link ? link.textContent : '' ) + ' ' + ( item.dataset.keywords || '' ) );
				var show = term ? -1 !== text.indexOf( term ) : ! off;
				item.hidden = ! show;
				hits += show ? 1 : 0;
			} );
			menu.querySelectorAll( '[data-twpa-menu-group]' ).forEach( function ( group ) {
				group.hidden = ! group.querySelector( 'li:not([hidden])' );
			} );
			if ( none ) {
				none.hidden = hits > 0;
			}
		}

		search.addEventListener( 'input', filter );
		search.addEventListener( 'keydown', function ( event ) {
			var first = menu.querySelector( 'li:not([hidden]) a' );
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				if ( search.value.trim() && first ) {
					first.click();
				}
			} else if ( 'ArrowDown' === event.key && first ) {
				event.preventDefault();
				first.focus();
			} else if ( 'Escape' === event.key && search.value ) {
				event.preventDefault();
				search.value = '';
				filter();
			}
		} );
		filter();
	}

	/* Tabs on the page (tabs that are links need no script) ------------------ */

	function selectTab( tab, focus ) {
		var list = tab.closest( '[role="tablist"]' );
		list.querySelectorAll( '[role="tab"]' ).forEach( function ( other ) {
			var on = other === tab;
			var panel = byId( other.getAttribute( 'aria-controls' ) );
			other.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			other.tabIndex = on ? 0 : -1;
			if ( panel ) {
				panel.hidden = ! on;
			}
		} );
		if ( focus ) {
			tab.focus();
		}
		emit( tab, 'tab' );
	}

	function setupTabs( list ) {
		if ( ! once( list ) ) {
			return;
		}
		var chosen = list.querySelector( '[aria-selected="true"]' ) || list.querySelector( '[role="tab"]' );
		if ( chosen ) {
			selectTab( chosen, false );
		}
		list.addEventListener( 'click', function ( event ) {
			var tab = event.target.closest( '[role="tab"]' );
			if ( tab ) {
				selectTab( tab, false );
			}
		} );
		list.addEventListener( 'keydown', function ( event ) {
			var tabs = Array.prototype.slice.call( list.querySelectorAll( '[role="tab"]' ) );
			var at = tabs.indexOf( document.activeElement );
			var step = 'rtl' === getComputedStyle( list ).direction ? -1 : 1;
			var to = { ArrowRight: at + step, ArrowLeft: at - step, Home: 0, End: tabs.length - 1 }[ event.key ];
			if ( -1 !== at && undefined !== to ) {
				event.preventDefault();
				selectTab( tabs[ ( to + tabs.length ) % tabs.length ], true );
			}
		} );
	}

	/* Sorting ---------------------------------------------------------------- */

	/** fields[7][label] in the first row becomes fields[0][label], for data-twpa-numbered. */
	function numberRows( list ) {
		// Radio buttons of two rows may never have the same name, or one of them loses its choice. So by way of names that nothing has.
		[ /\[\d+\]/, /\[twpa-\d+\]/ ].forEach( function ( pattern, pass ) {
			Array.prototype.forEach.call( list.children, function ( row, i ) {
				row.querySelectorAll( '[name]' ).forEach( function ( field ) {
					field.name = field.name.replace( pattern, pass ? '[' + i + ']' : '[twpa-' + i + ']' );
				} );
			} );
		} );
	}

	function refreshMoves( list ) {
		var items = list.children;
		if ( list.hasAttribute( 'data-twpa-numbered' ) ) {
			numberRows( list );
		}
		Array.prototype.forEach.call( items, function ( item, i ) {
			var up = item.querySelector( '[data-twpa-move="up"]' );
			var down = item.querySelector( '[data-twpa-move="down"]' );
			if ( up ) {
				up.disabled = 0 === i;
			}
			if ( down ) {
				down.disabled = items.length - 1 === i;
			}
		} );
	}

	function sorted( list, item ) {
		var items = Array.prototype.slice.call( list.children );
		var label = item.querySelector( '.twpa-sortable__label' );
		var field = item.querySelector( '.twpa-input' );
		refreshMoves( list );
		announce( format( strings.moved, ( label ? label.textContent : field ? field.value : '' ).trim(), items.indexOf( item ) + 1, items.length ) );
		emit( list, 'sorted', { item: item } );
	}

	function setupSortable( list ) {
		if ( ! once( list ) ) {
			return;
		}
		refreshMoves( list );

		list.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '[data-twpa-move]' );
			if ( ! button ) {
				return;
			}
			var item = button.closest( 'li' );
			var up = 'up' === button.dataset.twpaMove;
			var other = up ? item.previousElementSibling : item.nextElementSibling;
			if ( ! other ) {
				return;
			}
			slide( [ item, other ], function () {
				list.insertBefore( item, up ? other : other.nextElementSibling );
			} );
			sorted( list, item );
			// At the end of the list its button is off: go to the other one.
			if ( button.disabled ) {
				button = item.querySelector( '[data-twpa-move="' + ( up ? 'down' : 'up' ) + '"]' );
			}
			button.focus();
		} );

		list.addEventListener( 'pointerdown', function ( event ) {
			var handle = event.target.closest( '.twpa-sortable__handle' );
			// With a mouse the name can be dragged too; a finger on it scrolls the page.
			if ( ! handle && 'mouse' === event.pointerType ) {
				handle = event.target.closest( '.twpa-sortable__label' );
			}
			var item = handle && handle.closest( 'li' );
			if ( ! item || event.button || ! event.isPrimary || list.classList.contains( 'is-sorting' ) ) {
				return;
			}
			event.preventDefault();
			dragItem( list, item, event );
		} );
	}

	/**
	 * Lets a row follow the pointer. The other rows slide aside to show where it
	 * lands; the list itself changes only when it is let go.
	 */
	function dragItem( list, item, event ) {
		var items = Array.prototype.slice.call( list.children );
		var from = items.indexOf( item );
		var to = from;
		var pointer = event.pointerId;
		var y = event.clientY;
		var origin = list.getBoundingClientRect().top;
		// Where every row is, measured from the top of the list.
		var boxes = items.map( function ( row ) {
			var box = row.getBoundingClientRect();
			return { top: box.top - origin, height: box.height };
		} );
		var own = boxes[ from ];
		var grip = y - origin - own.top;
		var last = boxes[ boxes.length - 1 ];
		var end = last.top + last.height - own.height;
		var gap = boxes.length > 1 ? boxes[ 1 ].top - boxes[ 0 ].top - boxes[ 0 ].height : 0;
		var frame;

		function place() {
			var top = Math.max( 0, Math.min( end, y - list.getBoundingClientRect().top - grip ) );

			to = from;
			boxes.forEach( function ( box, i ) {
				var half = box.top + box.height / 2;
				// Its edge, not its middle, passes a neighbor: that feels in time.
				if ( i < from && top < half ) {
					to = Math.min( to, i );
				} else if ( i > from && top + own.height > half ) {
					to = Math.max( to, i );
				}
			} );
			item.style.transform = 'translateY(' + ( top - own.top ) + 'px)';
			items.forEach( function ( row, i ) {
				if ( row !== item ) {
					var shift = i > from && i <= to ? -1 : i < from && i >= to ? 1 : 0;
					row.style.transform = shift ? 'translateY(' + shift * ( own.height + gap ) + 'px)' : '';
				}
			} );
			list.style.setProperty( '--twpa-slot-top', ( to > from ? boxes[ to ].top + boxes[ to ].height - own.height : boxes[ to ].top ) + 'px' );
		}
		// Near the edge of the screen the page moves along.
		function scroll() {
			// Below is the save bar, above the toolbar of WordPress.
			var low = window.innerHeight - 100;
			var speed = y < 70 ? y - 70 : y > low ? y - low : 0;
			if ( speed ) {
				var before = window.scrollY;
				window.scrollBy( 0, Math.max( -14, Math.min( 14, speed / 4 ) ) );
				if ( before !== window.scrollY ) {
					place();
				}
			}
			frame = window.requestAnimationFrame( scroll );
		}
		function move( e ) {
			if ( e.pointerId === pointer ) {
				y = e.clientY;
				place();
			}
		}
		function key( e ) {
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				e.stopPropagation();
				finish( false );
			}
		}
		function up( e ) {
			if ( e.pointerId === pointer ) {
				finish( 'pointerup' === e.type );
			}
		}
		function finish( keep ) {
			window.cancelAnimationFrame( frame );
			document.removeEventListener( 'pointermove', move );
			document.removeEventListener( 'pointerup', up );
			document.removeEventListener( 'pointercancel', up );
			document.removeEventListener( 'keydown', key, true );
			window.removeEventListener( 'scroll', place, true );
			document.documentElement.classList.remove( 'twpa-is-dragging' );

			slide( items, function () {
				list.classList.remove( 'is-sorting' );
				list.style.removeProperty( '--twpa-slot-top' );
				list.style.removeProperty( '--twpa-slot-height' );
				item.classList.remove( 'is-dragging' );
				items.forEach( function ( row ) {
					row.style.transform = '';
				} );
				if ( keep && to !== from ) {
					list.insertBefore( item, to > from ? items[ to ].nextElementSibling : items[ to ] );
				}
			} );
			if ( keep && to !== from ) {
				sorted( list, item );
			}
		}

		item.classList.add( 'is-dragging' );
		list.classList.add( 'is-sorting' );
		list.style.setProperty( '--twpa-slot-height', own.height + 'px' );
		document.documentElement.classList.add( 'twpa-is-dragging' );
		document.addEventListener( 'pointermove', move );
		document.addEventListener( 'pointerup', up );
		document.addEventListener( 'pointercancel', up );
		document.addEventListener( 'keydown', key, true );
		window.addEventListener( 'scroll', place, true );
		place();
		frame = window.requestAnimationFrame( scroll );
	}

	/**
	 * Changes the order of rows and lets each slide from where it was.
	 */
	function slide( items, change ) {
		var tops = items.map( function ( row ) {
			return row.getBoundingClientRect().top;
		} );
		change();
		if ( ! items[ 0 ].animate || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			return;
		}
		items.forEach( function ( row, i ) {
			var by = tops[ i ] - row.getBoundingClientRect().top;
			if ( Math.abs( by ) > 0.5 ) {
				row.animate( [ { transform: 'translateY(' + by + 'px)' }, { transform: 'none' } ], { duration: 180, easing: 'cubic-bezier(0.2, 0, 0, 1)' } );
			}
		} );
	}

	/* Repeating rows ---------------------------------------------------------- */

	function setupRepeater( box ) {
		if ( ! once( box ) ) {
			return;
		}
		var list = box.querySelector( '[data-twpa-rows]' );
		var template = box.querySelector( 'template' );
		var next = list.children.length;
		refreshMoves( list );

		box.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '[data-twpa-add]' ) ) {
				// __i__ in names and ids becomes a number that is not used yet.
				var holder = document.createElement( 'template' );
				holder.innerHTML = template.innerHTML.replace( /__i__/g, String( next++ ) );
				var row = holder.content.firstElementChild;
				list.appendChild( row );
				init( row );
				refreshMoves( list );
				var field = row.querySelector( 'input:not([type="hidden"]), select, textarea' );
				if ( field ) {
					field.focus();
				}
				emit( list, 'sorted', { item: row } );
				return;
			}
			var remove = event.target.closest( '[data-twpa-remove]' );
			if ( remove ) {
				var item = remove.closest( '[data-twpa-rows] > *' );
				var near = item.nextElementSibling || item.previousElementSibling;
				var focus = near ? near.querySelector( '[data-twpa-remove]' ) : box.querySelector( '[data-twpa-add]' );
				item.remove();
				refreshMoves( list );
				focus.focus();
				emit( list, 'sorted', {} );
			}
		} );
	}

	/* Dropdowns ---------------------------------------------------------------- */

	// Placed on the screen itself: inside a table that scrolls it would be cut off.
	function placeDropdown( button, menu ) {
		var at = button.getBoundingClientRect();
		var width = menu.offsetWidth;
		var height = menu.offsetHeight;
		var left = 'rtl' === getComputedStyle( menu ).direction ? at.right - width : at.left;
		var below = at.bottom + 4;

		if ( left + width > window.innerWidth - 8 ) {
			left = at.right - width;
		}
		menu.style.position = 'fixed';
		menu.style.inset = 'auto';
		menu.style.left = Math.max( 8, Math.min( left, window.innerWidth - width - 8 ) ) + 'px';
		menu.style.top = ( below + height > window.innerHeight - 8 && at.top - height - 4 > 8 ? at.top - height - 4 : below ) + 'px';
	}

	function closeDropdown( button, focus ) {
		var menu = byId( button.getAttribute( 'aria-controls' ) );
		button.setAttribute( 'aria-expanded', 'false' );
		if ( menu ) {
			menu.hidden = true;
		}
		if ( focus ) {
			button.focus( { preventScroll: true } );
		}
	}

	function closeDropdowns( except ) {
		document.querySelectorAll( '[data-twpa-dropdown][aria-expanded="true"]' ).forEach( function ( button ) {
			if ( button !== except ) {
				closeDropdown( button, false );
			}
		} );
	}

	/* Tooltips ------------------------------------------------------------------- */

	var tip;

	function hideTip() {
		if ( tip ) {
			tip.owner.removeAttribute( 'aria-describedby' );
			tip.box.remove();
			tip = null;
		}
	}

	function showTip( owner ) {
		if ( tip && tip.owner === owner ) {
			return;
		}
		hideTip();
		var box = make( 'div', 'twpa twpa-tip', owner.dataset.twpaTip );
		box.id = 'twpa-tip';
		box.setAttribute( 'role', 'tooltip' );
		( owner.closest( 'dialog' ) || document.body ).appendChild( box );
		owner.setAttribute( 'aria-describedby', box.id );
		var at = owner.getBoundingClientRect();
		var size = box.getBoundingClientRect();
		var top = at.top - size.height - 8;
		box.style.top = ( top < 40 ? at.bottom + 8 : top ) + 'px';
		box.style.left = Math.max( 8, Math.min( window.innerWidth - size.width - 8, at.left + at.width / 2 - size.width / 2 ) ) + 'px';
		tip = { owner: owner, box: box };
	}

	/* Copying ---------------------------------------------------------------------- */

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		// A site without https has no clipboard API.
		return new Promise( function ( resolve, reject ) {
			var area = make( 'textarea' );
			area.value = text;
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			var done = document.execCommand( 'copy' );
			area.remove();
			if ( done ) {
				resolve();
			} else {
				reject();
			}
		} );
	}

	/**
	 * Shows that a button is working.
	 *
	 * @param {HTMLElement} button
	 * @param {boolean}     on
	 * @param {string}      text Label while it works.
	 */
	function busy( button, on, text ) {
		if ( on && ! button.classList.contains( 'is-busy' ) ) {
			button.twpaLabel = Array.prototype.slice.call( button.childNodes );
			button.classList.add( 'is-busy' );
			button.setAttribute( 'aria-disabled', 'true' );
			var spinner = make( 'span', 'twpa-spinner' );
			spinner.setAttribute( 'aria-hidden', 'true' );
			button.replaceChildren( spinner, document.createTextNode( text || button.textContent.trim() ) );
		} else if ( ! on && button.twpaLabel ) {
			button.replaceChildren.apply( button, button.twpaLabel );
			button.twpaLabel = null;
			button.classList.remove( 'is-busy' );
			button.removeAttribute( 'aria-disabled' );
		}
	}

	/* One listener each for the whole page ------------------------------------------- */

	document.addEventListener( 'click', function ( event ) {
		var target = event.target.closest ? event.target : null;
		if ( ! target ) {
			return;
		}
		var button;

		if ( target.closest( '.twpa-button.is-busy' ) ) {
			event.preventDefault();
			event.stopPropagation();
			return;
		}

		button = target.closest( '[data-twpa-confirm]' );
		if ( button && ! button.twpaSure ) {
			event.preventDefault();
			event.stopPropagation();
			confirm( {
				title: button.dataset.twpaConfirm,
				text: button.dataset.twpaConfirmText,
				button: button.dataset.twpaConfirmButton || button.textContent.trim(),
				danger: 'false' !== button.dataset.twpaConfirmDanger
			} ).then( function ( yes ) {
				if ( yes ) {
					button.twpaSure = true;
					button.click();
					button.twpaSure = false;
				}
			} );
			return;
		}

		button = target.closest( '[data-twpa-dropdown]' );
		closeDropdowns( button );
		if ( button ) {
			var menu = byId( button.getAttribute( 'aria-controls' ) );
			var open = 'true' !== button.getAttribute( 'aria-expanded' );
			button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			menu.hidden = ! open;
			if ( open ) {
				placeDropdown( button, menu );
			}
			return;
		}

		button = target.closest( '[data-twpa-open]' );
		if ( button ) {
			openDialog( byId( button.dataset.twpaOpen ) );
			return;
		}
		button = target.closest( '[data-twpa-close]' );
		if ( button ) {
			button.closest( 'dialog' ).close( button.value || '' );
			return;
		}
		// The dimmed page around a dialog.
		if ( target.matches( 'dialog.twpa-dialog[open]' ) && 'alertdialog' !== target.getAttribute( 'role' ) ) {
			var box = target.getBoundingClientRect();
			if ( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom ) {
				target.close();
			}
			return;
		}

		button = target.closest( '[data-twpa-copy]' );
		if ( button ) {
			var source = button.dataset.twpaCopy;
			var from = '#' === source.charAt( 0 ) ? byId( source ) : null;
			copyText( from ? ( undefined !== from.value ? from.value : from.textContent ) : source ).then(
				function () {
					toast( strings.copied );
				},
				function () {
					toast( strings.copyFailed, { tone: 'bad' } );
				}
			);
			return;
		}

		button = target.closest( '[data-twpa-peek]' );
		if ( button ) {
			var field = byId( button.dataset.twpaPeek );
			var shown = 'text' === field.type;
			field.type = shown ? 'password' : 'text';
			button.setAttribute( 'aria-pressed', shown ? 'false' : 'true' );
			button.textContent = shown ? strings.show : strings.hide;
			return;
		}

		button = target.closest( '[data-twpa-dismiss]' );
		if ( button ) {
			var notice = button.closest( '.twpa-notice' );
			if ( emit( notice, 'dismiss' ) ) {
				notice.remove();
			}
		}
	}, true );

	document.addEventListener( 'change', function ( event ) {
		var target = event.target;
		var scope = target.closest && target.closest( '.twpa' );
		if ( ! scope ) {
			return;
		}
		var table = target.closest( '.twpa-table' );
		if ( target.matches( '[data-twpa-check-all]' ) ) {
			table.querySelectorAll( 'tbody .twpa-check:not(:disabled)' ).forEach( function ( box ) {
				box.checked = target.checked;
			} );
		}
		if ( table ) {
			syncCheckAll( table );
		}
		var root = target.closest( '.twpa-page' ) || scope;
		syncReveals( root );
		syncCounts( root );
	} );

	document.addEventListener( 'input', function ( event ) {
		if ( event.target.matches && event.target.matches( '.twpa-range' ) ) {
			syncOutputs( event.target.closest( '.twpa' ) );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key ) {
			hideTip();
		}
		var button = document.querySelector( '[data-twpa-dropdown][aria-expanded="true"]' );
		if ( ! button ) {
			return;
		}
		var menu = byId( button.getAttribute( 'aria-controls' ) );
		if ( 'Escape' === event.key ) {
			closeDropdown( button, true );
		} else if ( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
			var items = Array.prototype.slice.call( menu.querySelectorAll( 'a, button' ) );
			var at = items.indexOf( document.activeElement );
			if ( -1 !== at || document.activeElement === button ) {
				event.preventDefault();
				var to = 'ArrowDown' === event.key ? at + 1 : ( -1 === at ? 0 : at ) - 1;
				items[ ( to + items.length ) % items.length ].focus();
			}
		} else if ( 'Tab' === event.key ) {
			window.setTimeout( function () {
				if ( ! menu.contains( document.activeElement ) && document.activeElement !== button ) {
					closeDropdown( button, false );
				}
			}, 0 );
		}
	} );

	[ 'mouseover', 'focusin' ].forEach( function ( type ) {
		document.addEventListener( type, function ( event ) {
			var owner = event.target.closest && event.target.closest( '[data-twpa-tip]' );
			if ( owner ) {
				showTip( owner );
			} else if ( tip && ! tip.owner.contains( document.activeElement ) ) {
				hideTip();
			}
		} );
	} );
	document.addEventListener( 'focusout', hideTip );
	window.addEventListener( 'scroll', hideTip, true );

	// The menu does not move along with its button, so it closes.
	function leaveDropdown() {
		var button = document.querySelector( '[data-twpa-dropdown][aria-expanded="true"]' );
		if ( button ) {
			closeDropdown( button, byId( button.getAttribute( 'aria-controls' ) ).contains( document.activeElement ) );
		}
	}
	window.addEventListener( 'scroll', leaveDropdown, true );
	window.addEventListener( 'resize', leaveDropdown );

	/* A step of a setup that works, or waits, by itself ------------------------ */

	function setupLive( box ) {
		if ( ! once( box ) ) {
			return;
		}
		var form = box.closest( 'form' );
		var tools = form.querySelector( '[data-twpa-live-tools]' );
		var pause = tools && tools.querySelector( '[data-twpa-pause]' );
		var paused = false;
		var busyNow = false;
		var misses = 0;

		function later( wait ) {
			window.setTimeout( tick, wait );
		}
		function wrong( text ) {
			paused = true;
			toast( text, { tone: 'bad' } );
		}
		function tick() {
			if ( paused || busyNow || ! box.isConnected ) {
				return;
			}
			busyNow = true;
			var body = new FormData();
			body.append( 'action', box.dataset.action );
			body.append( 'nonce', box.dataset.nonce );
			body.append( 'step', box.dataset.step );
			window.fetch( box.dataset.twpaLive, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( response ) {
				return response.json();
			} ).then( function ( answer ) {
				busyNow = false;
				misses = 0;
				if ( ! answer || ! answer.success ) {
					wrong( answer && answer.data ? String( answer.data ) : box.dataset.offline );
					return;
				}
				// Only when it changed, so that a link in it keeps the focus.
				if ( box.innerHTML.trim() !== answer.data.html.trim() ) {
					box.innerHTML = answer.data.html;
					init( box );
				}
				if ( answer.data.ready ) {
					ready();
				} else {
					later( Number( box.dataset.every ) );
				}
			} ).catch( function () {
				busyNow = false;
				misses++;
				// One missed answer is normal; the work goes on where it was.
				if ( misses < 4 ) {
					later( 2000 * misses );
				} else {
					wrong( box.dataset.offline );
				}
			} );
		}
		function ready() {
			var next = form.querySelector( '[data-twpa-next]' );
			var held = tools && tools.contains( document.activeElement );
			next.disabled = false;
			if ( tools ) {
				tools.remove();
			}
			if ( held ) {
				next.focus();
			}
			if ( box.dataset.ready ) {
				announce( box.dataset.ready );
			}
			emit( box, 'ready' );
		}

		if ( pause ) {
			var words = [ pause.textContent, pause.dataset.twpaPause ];
			pause.addEventListener( 'click', function () {
				paused = ! paused;
				misses = 0;
				pause.textContent = words[ paused ? 1 : 0 ];
				tick();
			} );
		}
		later( 300 );
	}

	/**
	 * Sets up everything inside an element. Safe to call again.
	 *
	 * @param {ParentNode} root
	 */
	function init( root ) {
		root = root || document;
		each( root, '[data-twpa-sortable]', setupSortable );
		each( root, '[data-twpa-repeater]', setupRepeater );
		each( root, '[data-twpa-fold]', setupFold );
		each( root, '[data-twpa-menu]', setupMenu );
		each( root, '[role="tablist"][data-twpa-tabs]', setupTabs );
		each( root, '.twpa-table', syncCheckAll );
		// What scrolls sideways must be reachable with the keyboard.
		each( root, '.twpa-code, .twpa-table-wrap', function ( box ) {
			if ( ! box.hasAttribute( 'tabindex' ) && ( box.matches( 'pre' ) || box.scrollWidth > box.clientWidth ) ) {
				box.tabIndex = 0;
			}
		} );
		syncReveals( root );
		syncOutputs( root );
		syncCounts( root );
		each( root, 'form[data-twpa-form]', setupForm );
		each( root, '[data-twpa-live]', setupLive );
	}

	window.TWPAdmin = {
		version: '1.2.1',
		init: init,
		toast: toast,
		confirm: confirm,
		open: function ( id ) {
			openDialog( 'string' === typeof id ? byId( id ) : id );
		},
		busy: busy,
		copy: copyText,
		announce: announce,
		saved: function ( form, text ) {
			emit( form, 'saved', { text: text } );
		}
	};

	function start() {
		// WordPress puts this class on the body; pages outside it need it too.
		document.documentElement.classList.add( 'js' );
		init( document );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
